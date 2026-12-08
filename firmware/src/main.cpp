#include <Arduino.h>
#include <MFRC522.h>
#include <SPI.h>
#include <Ticker.h>
#include <HTTPClient.h>
#include <WiFi.h>
#include <Wire.h>
#include <U8x8lib.h>
#include <freertos/FreeRTOS.h>
#include <freertos/queue.h>
#include <freertos/task.h>
#include "network_config.h"
#include "wifi_setup.h"

namespace {
constexpr uint8_t sckPin = 18;
constexpr uint8_t misoPin = 19;
constexpr uint8_t mosiPin = 23;
constexpr uint8_t resetPin = 27;
constexpr uint8_t doorServoPin = 25;
constexpr uint8_t redLedPin = 26;
constexpr uint8_t doorServoChannel = 0;
constexpr uint8_t doorServoResolution = 16;
constexpr uint32_t doorServoFrequency = 50;
constexpr uint32_t doorClosedPulseUs = 1100;
constexpr uint32_t doorOpenPulseUs = 2100;
constexpr uint32_t doorOpenDurationMs = 3000;
constexpr uint8_t displaySdaPin = 32;
constexpr uint8_t displaySclPin = 33;
constexpr uint8_t displayAddress = 0x3C;
constexpr unsigned long messageDuration = 3000;
constexpr unsigned long apiCheckInterval = 15000;

U8X8_SSD1306_128X64_NONAME_HW_I2C display(U8X8_PIN_NONE, displaySclPin, displaySdaPin);
bool displayReady = false;
bool showingMessage = false;
unsigned long messageStartedAt = 0;
String closedGymDisplay;
Ticker doorCloseTimer;
bool doorServoReady = false;

void setDoorPosition(uint32_t pulseUs)
{
    const uint32_t duty = pulseUs * doorServoFrequency * (1ULL << doorServoResolution) / 1000000ULL;
    ledcWrite(doorServoChannel, duty);
}

void closeDoor()
{
    setDoorPosition(doorClosedPulseUs);
}

void openDoor()
{
    if (!doorServoReady) {
        return;
    }

    doorCloseTimer.once_ms(doorOpenDurationMs, closeDoor);
    setDoorPosition(doorOpenPulseUs);
}

void drawCenteredLine(uint8_t row, const String &text)
{
    const String line = text.substring(0, 16);
    display.drawString((16 - line.length()) / 2, row, line.c_str());
}

void showIdleDisplay()
{
    digitalWrite(redLedPin, LOW);
    if (displayReady) {
        display.clearDisplay();
        if (closedGymDisplay.isEmpty()) {
            drawCenteredLine(3, "TAP YOUR CARD");
        } else {
            const int separator = closedGymDisplay.indexOf('|');
            drawCenteredLine(2, "GYM CLOSED");
            drawCenteredLine(4, closedGymDisplay.substring(0, separator));
            drawCenteredLine(5, closedGymDisplay.substring(separator + 1));
        }
    }
    showingMessage = false;
}

void updateGymDisplay(const String &status)
{
    if (status != "OPEN" && status.indexOf('|') < 0) {
        return;
    }

    const String next = status == "OPEN" ? String() : status;
    if (next != closedGymDisplay) {
        closedGymDisplay = next;
        showIdleDisplay();
        Serial.printf("Gym display status: %s\n", status.c_str());
    }
}

void showEntryFeedback(bool rejected)
{
    digitalWrite(redLedPin, rejected ? HIGH : LOW);
    messageStartedAt = millis();
    showingMessage = true;
}

void showScanMessage(const char *message, bool rejected)
{
    showEntryFeedback(rejected);
    if (displayReady) {
        display.clearDisplay();
        drawCenteredLine(3, message);
    }
}

bool showEntryDenial(const String &result)
{
    const char *firstLine;
    const char *secondLine;
    if (result == "card_not_registered") {
        firstLine = "CARD NOT";
        secondLine = "REGISTERED";
    } else if (result == "membership_expired") {
        firstLine = "MEMBERSHIP";
        secondLine = "EXPIRED";
    } else if (result == "no_active_membership") {
        firstLine = "NO ACTIVE";
        secondLine = "MEMBERSHIP";
    } else if (result == "account_deactivated") {
        firstLine = "ACCOUNT";
        secondLine = "DEACTIVATED";
    } else {
        return false;
    }

    showEntryFeedback(true);
    if (!displayReady) {
        return true;
    }

    display.clearDisplay();
    drawCenteredLine(2, firstLine);
    drawCenteredLine(4, secondLine);
    return true;
}

void initializeDisplay()
{
    if (!Wire.begin(displaySdaPin, displaySclPin, 100000)) {
        Serial.println("Display I2C initialization failed.");
        return;
    }

    Wire.beginTransmission(displayAddress);
    if (Wire.endTransmission() != 0) {
        Serial.println("No display I2C device found at 0x3C.");
        return;
    }

    display.setI2CAddress(displayAddress << 1);
    display.setBusClock(100000);
    display.begin();
    display.setFont(u8x8_font_chroma48medium8_r);
    displayReady = true;
    showIdleDisplay();
    Serial.println("OLED initialized at 0x3C. Showing TAP YOUR CARD.");
}

void showWelcome(const String &name)
{
    showEntryFeedback(false);
    if (!displayReady) {
        return;
    }

    display.clearDisplay();
    if (name.isEmpty()) {
        display.draw2x2String(0, 3, "WELCOME!");
    } else {
        const String greeting = "WELCOME " + name + "!";
        if (greeting.length() <= 16) {
            display.drawString((16 - greeting.length()) / 2, 3, greeting.c_str());
        } else {
            const String nameLine = name.substring(0, 15) + "!";
            display.drawString(4, 2, "WELCOME");
            display.drawString((16 - nameLine.length()) / 2, 4, nameLine.c_str());
        }
    }
}

struct Reader {
    const char *label;
    uint8_t selectPin;
    MFRC522 device;
    bool connected = false;
    char lastUid[21] = {};
    unsigned long lastScanAt = 0;

    Reader(const char *readerLabel, uint8_t pin) : label(readerLabel), selectPin(pin) {}
};

Reader readers[] = {
    {"ENTRY", 21},
    {"EXIT", 22},
};

bool wifiWasConnected = false;
bool attendanceApiReady = false;
unsigned long lastApiCheckAt = 0;
unsigned long enrollmentStartedAt = 0;
bool enrollingCard = false;

struct HealthRequest {
    unsigned long generation;
    char endpoint[maxAttendanceEndpointLength + 1];
};

struct HealthResult {
    unsigned long generation;
    int status;
    char gymDisplay[40];
};

QueueHandle_t healthRequests = nullptr;
QueueHandle_t healthResults = nullptr;
unsigned long healthGeneration = 0;
bool healthPending = false;

void pollHealth(void *)
{
    HealthRequest job;
    while (xQueueReceive(healthRequests, &job, portMAX_DELAY) == pdPASS) {
        String gymDisplay;
        HealthResult result = {};
        result.generation = job.generation;
        result.status = checkAttendanceApi(job.endpoint, gymDisplay);
        strlcpy(result.gymDisplay, gymDisplay.c_str(), sizeof(result.gymDisplay));
        xQueueOverwrite(healthResults, &result);
    }
    vTaskDelete(nullptr);
}

void startHealthPolling()
{
    healthRequests = xQueueCreate(1, sizeof(HealthRequest));
    healthResults = xQueueCreate(1, sizeof(HealthResult));
    if (healthRequests && healthResults &&
        xTaskCreate(pollHealth, "rfid-health", 8192, nullptr, 1, nullptr) == pdPASS) {
        return;
    }
    if (healthRequests) vQueueDelete(healthRequests);
    if (healthResults) vQueueDelete(healthResults);
    healthRequests = nullptr;
    healthResults = nullptr;
    Serial.println("Could not start background attendance health checks.");
}

void sendAttendance(const char *reader, const char *uid)
{
    if (WiFi.status() != WL_CONNECTED) {
        showScanMessage("WI-FI OFFLINE", true);
        Serial.println("Attendance unavailable. Reconnect Wi-Fi and tap again.");
        return;
    }

    HTTPClient &request = attendanceRequest();
    request.setConnectTimeout(3000);
    request.setTimeout(3000);
    if (!beginAttendanceRequest(request, attendanceEndpoint())) {
        showScanMessage("TRY AGAIN", true);
        Serial.println("Unable to open the Laravel attendance URL.");
        return;
    }
    showScanMessage("CHECKING CARD", false);

    request.addHeader("Authorization", String("Bearer ") + rfidDeviceToken);
    request.addHeader("Content-Type", "application/json");
    request.addHeader("Accept", "application/json");
    const char *responseHeaders[] = {"X-RFID-Welcome-Name", "X-RFID-Result", gymDisplayHeader};
    request.collectHeaders(responseHeaders, 3);
    const String payload = String("{\"reader\":\"") + reader + "\",\"uid\":\"" + uid + "\"}";
    const unsigned long requestStartedAt = millis();
    const int status = request.POST(payload);
    const unsigned long responseTimeMs = millis() - requestStartedAt;
    ++healthGeneration;
    if (status <= 0 || status == HTTP_CODE_UNAUTHORIZED || status >= 500) {
        attendanceApiReady = false;
        lastApiCheckAt = millis();
    }
    if (status > 0) {
        if (status == HTTP_CODE_OK) {
            openDoor();
        }
        if (strcmp(reader, "ENTRY") == 0) {
            updateGymDisplay(request.header(gymDisplayHeader));
            const String result = request.header(responseHeaders[1]);
            if (result == "account_deactivated") {
                showEntryDenial(result);
            } else if (!closedGymDisplay.isEmpty()) {
                showIdleDisplay();
                showEntryFeedback(status != HTTP_CODE_OK);
            } else if (status == HTTP_CODE_OK) {
                showWelcome(request.header(responseHeaders[0]));
            } else if (!showEntryDenial(result)) {
                showScanMessage("ACCESS DENIED", true);
            }
        } else {
            showScanMessage(status == HTTP_CODE_OK ? "ACCESS GRANTED" : "ACCESS DENIED", status != HTTP_CODE_OK);
        }
        Serial.printf("Attendance HTTP %d in %lu ms: ", status, responseTimeMs);
        Serial.println(request.getString());
    } else {
        showScanMessage("TRY AGAIN", true);
        Serial.printf("No attendance confirmation after %lu ms. Check the Laravel server before tapping again.\n",
                      responseTimeMs);
    }
    request.end();
}

void checkNetwork()
{
    const bool connected = WiFi.status() == WL_CONNECTED;
    if (connected != wifiWasConnected) {
        resetAttendanceConnection();
        ++healthGeneration;
        wifiWasConnected = connected;
        attendanceApiReady = false;
        if (connected) {
            lastApiCheckAt = millis() - apiCheckInterval;
            Serial.print("Wi-Fi connected. ESP32 IP: ");
            Serial.println(WiFi.localIP());
        } else {
            Serial.println("Wi-Fi disconnected. Waiting for reconnection.");
        }
    }

    if (!healthRequests) {
        return;
    }

    HealthResult result;
    if (xQueueReceive(healthResults, &result, 0) == pdPASS) {
        healthPending = false;
        // Ignore a result superseded by a scan or Wi-Fi change.
        if (connected && result.generation == healthGeneration) {
            const bool ready = result.status == HTTP_CODE_OK;
            if (!ready || !attendanceApiReady) {
                Serial.printf("Attendance API health HTTP: %d\n", result.status);
                Serial.println(ready ? "Attendance API ready." : "Attendance API unavailable. Retrying automatically.");
            }
            attendanceApiReady = ready;
            updateGymDisplay(result.gymDisplay);
        }
    }
    if (!connected || healthPending || millis() - lastApiCheckAt < apiCheckInterval) {
        return;
    }

    HealthRequest job = {};
    job.generation = healthGeneration;
    strlcpy(job.endpoint, attendanceEndpoint(), sizeof(job.endpoint));
    healthPending = xQueueSend(healthRequests, &job, 0) == pdPASS;
    if (healthPending) lastApiCheckAt = millis();
}

void printCard(Reader &reader)
{
    auto &device = reader.device;
    if (!reader.connected) {
        return;
    }

    // Energize one reader at a time so their RF fields do not overlap.
    device.PCD_AntennaOn();
    delay(10);
    if (!device.PICC_IsNewCardPresent() || !device.PICC_ReadCardSerial()) {
        device.PCD_AntennaOff();
        return;
    }

    char uid[21] = {};
    for (uint8_t index = 0; index < device.uid.size; ++index) {
        snprintf(uid + 2 * index, 3, "%02X", static_cast<unsigned int>(device.uid.uidByte[index]));
    }
    device.PICC_HaltA();
    device.PCD_AntennaOff();

    const unsigned long scannedAt = millis();
    const bool repeated = strcmp(uid, reader.lastUid) == 0 && scannedAt - reader.lastScanAt < 2500;
    strcpy(reader.lastUid, uid);
    reader.lastScanAt = scannedAt;
    if (repeated && !enrollingCard) {
        return;
    }
    Serial.printf("%s UID: %s\n", reader.label, uid);
    if (!enrollingCard) {
        sendAttendance(reader.label, uid);
    }
}
} // namespace

void setup()
{
    Serial.setRxBufferSize(768);
    Serial.begin(115200);
    pinMode(redLedPin, OUTPUT);
    digitalWrite(redLedPin, LOW);
    doorServoReady = ledcSetup(doorServoChannel, doorServoFrequency, doorServoResolution) != 0;
    if (doorServoReady) {
        closeDoor();
        ledcAttachPin(doorServoPin, doorServoChannel);
        Serial.println("Door servo ready on GPIO25.");
    } else {
        Serial.println("Door servo PWM initialization failed.");
    }
    initializeDisplay();
    SPI.begin(sckPin, misoPin, mosiPin);

    // Deselect both readers before sending commands over the shared SPI bus.
    for (auto &reader : readers) {
        pinMode(reader.selectPin, OUTPUT);
        digitalWrite(reader.selectPin, HIGH);
    }

    // Both readers share the reset line. Release it before configuring either reader.
    pinMode(resetPin, OUTPUT);
    digitalWrite(resetPin, LOW);
    delayMicroseconds(2);
    digitalWrite(resetPin, HIGH);
    delay(50);

    for (auto &reader : readers) {
        reader.device.PCD_Init(reader.selectPin, MFRC522::UNUSED_PIN);
        reader.device.PCD_AntennaOff();
        const uint8_t version = reader.device.PCD_ReadRegister(MFRC522::VersionReg);
        reader.connected = version != 0x00 && version != 0xFF;
        Serial.printf("%s RC522 version: 0x%02X%s\n", reader.label,
                      static_cast<unsigned int>(version),
                      reader.connected ? "" : " (check power and wiring)");
    }

    Serial.println("Tap an RFID card or keyfob.");
    connectSavedWifi();
    startHealthPolling();
    Serial.println("Connecting to Wi-Fi. RFID scanning remains available.");
}

void loop()
{
    if (showingMessage && millis() - messageStartedAt >= messageDuration) {
        showIdleDisplay();
    }

    while (Serial.available()) {
        const int command = Serial.read();
        if (handleWifiSetupByte(command)) {
            continue;
        }
        if (command == 'E') {
            enrollingCard = true;
            enrollmentStartedAt = millis();
            Serial.println("RFID enrollment ready.");
        } else if (command == 'A') {
            enrollingCard = false;
        }
    }
    if (enrollingCard && millis() - enrollmentStartedAt >= 25000) {
        enrollingCard = false;
    }
    if (wifiSetupInProgress()) {
        if (wifiWasConnected) {
            wifiWasConnected = false;
            ++healthGeneration;
        }
        delay(20);
        return;
    }
    if (!enrollingCard) {
        checkNetwork();
    }
    for (auto &reader : readers) {
        printCard(reader);
    }

    delay(20);
}

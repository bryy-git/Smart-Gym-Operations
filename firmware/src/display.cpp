#include <Arduino.h>
#include <Wire.h>
#include <U8g2lib.h>
#include <time.h>
#include "display.h"

constexpr uint8_t redLedPin = 26;
constexpr uint8_t displaySdaPin = 32;
constexpr uint8_t displaySclPin = 33;
constexpr uint8_t displayAddress = 0x3C;
constexpr unsigned long messageDuration = 3000;
U8G2_SSD1306_128X64_NONAME_F_HW_I2C display(U8G2_R0, U8X8_PIN_NONE, displaySclPin, displaySdaPin);
bool displayReady = false;
bool showingMessage = false;
unsigned long messageStartedAt = 0;
String closedGymDisplay;
String lastIdleClockText;
void drawCenteredLine(uint8_t row, const String &text)
{
    display.setFont(u8g2_font_6x10_tf);
    const String line = text.substring(0, 20);
    const int x = (128 - display.getStrWidth(line.c_str())) / 2;
    const int baseline = row == 7 ? 62 : (row + 1) * 8 - 1;
    display.drawStr(x, baseline, line.c_str());
}

void drawCenteredLargeLine(uint8_t row, const String &text)
{
    display.setFont(u8g2_font_helvB14_tf);
    const String line = text.substring(0, 12);
    const int x = (128 - display.getStrWidth(line.c_str())) / 2;
    display.drawStr(x, row * 8 + 15, line.c_str());
}

String currentClockText()
{
    const time_t now = time(nullptr);
    if (now < 1704067200) return "--:-- --";
    struct tm localTime;
    localtime_r(&now, &localTime);
    char timeText[12];
    strftime(timeText, sizeof(timeText), "%I:%M %p", &localTime);
    return String(timeText);
}

void drawIdleHeader(const String &clockText)
{
    display.setFont(u8g2_font_5x7_tr);
    display.drawStr(0, 7, "GLEAH GYM");
    const int clockWidth = display.getStrWidth(clockText.c_str());
    display.drawStr(128 - clockWidth, 7, clockText.c_str());
    display.drawHLine(0, 10, 128);
}

void showIdleDisplay()
{
    digitalWrite(redLedPin, LOW);
    if (displayReady) {
        display.clearBuffer();
        lastIdleClockText = currentClockText();
        drawIdleHeader(lastIdleClockText);
        if (closedGymDisplay.isEmpty()) {
            drawCenteredLine(3, "TAP YOUR CARD");
        } else {
            const int separator = closedGymDisplay.indexOf('|');
            drawCenteredLine(2, "GYM CLOSED");
            drawCenteredLine(4, closedGymDisplay.substring(0, separator));
            drawCenteredLine(5, closedGymDisplay.substring(separator + 1));
        }
        display.sendBuffer();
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
        if (!showingMessage) showIdleDisplay();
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
        display.clearBuffer();
        drawCenteredLine(3, message);
        display.sendBuffer();
    }
}

bool showEntryDenial(const String &result, const char *expiry)
{
    const char *firstLine;
    const char *secondLine;
    if (result == "card_not_registered") {
        firstLine = "NOT";
        secondLine = "REGISTERED";
    } else if (result == "membership_expired") {
        firstLine = "EXPIRED";
        secondLine = "";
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

    display.clearBuffer();
    if (result == "card_not_registered") {
        drawCenteredLargeLine(1, firstLine);
        drawCenteredLine(4, secondLine);
    } else if (result == "membership_expired") {
        drawCenteredLargeLine(2, firstLine);
        if (expiry && expiry[0]) drawCenteredLine(7, String("Exp: ") + expiry);
    } else {
        drawCenteredLine(2, firstLine);
        drawCenteredLine(4, secondLine);
    }
    display.sendBuffer();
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
    display.setFont(u8g2_font_6x10_tf);
    displayReady = true;
    showIdleDisplay();
}

void showWelcome(const String &name, const char *daysLeft)
{
    showEntryFeedback(false);
    if (!displayReady) {
        return;
    }

    display.clearBuffer();
    if (name.isEmpty()) {
        drawCenteredLargeLine(2, "WELCOME!");
    } else {
        drawCenteredLargeLine(1, "WELCOME,");
        drawCenteredLargeLine(3, name.substring(0, 7) + "!");
    }
    if (daysLeft && daysLeft[0]) drawCenteredLine(7, String(daysLeft) + (strcmp(daysLeft, "1") == 0 ? " day left" : " days left"));
    display.sendBuffer();
}

void showExitThankYou()
{
    showEntryFeedback(false);
    if (!displayReady) return;
    display.clearBuffer();
    drawCenteredLargeLine(2, "THANK YOU,");
    drawCenteredLargeLine(4, "COME AGAIN!");
    display.sendBuffer();
}


bool isShowingMessage() { return showingMessage; }
bool isDisplayReady() { return displayReady; }
bool gymIsClosed() { return !closedGymDisplay.isEmpty(); }
void showClosedGymFeedback(bool rejected) { showIdleDisplay(); showEntryFeedback(rejected); }
void updateDisplayClock() { if (!showingMessage && displayReady && currentClockText() != lastIdleClockText) showIdleDisplay(); }
void updateDisplayMessageTimeout(bool scanPending) { if (showingMessage && !scanPending && millis() - messageStartedAt >= messageDuration) showIdleDisplay(); }


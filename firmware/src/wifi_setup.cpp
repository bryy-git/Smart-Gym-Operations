#include <Arduino.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <StreamString.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <time.h>
#include "network_config.h"
#include "wifi_setup.h"

#if __has_include("rfid_root_ca.h")
#include "rfid_root_ca.h"
#endif

namespace {
constexpr unsigned long connectTimeoutMs = 18000;
constexpr unsigned long frameTimeoutMs = 3000;
// Let scans reuse the connection refreshed by the 15-second health poll.
constexpr unsigned long attendanceReuseWindowMs = 25000;
constexpr size_t maxFrameLength = 2 * (32 + 64 + maxAttendanceEndpointLength) + 2;

struct Credentials {
    char ssid[33] = {};
    char password[65] = {};
    char endpoint[maxAttendanceEndpointLength + 1] = {};
};

class AttendanceTlsClient final : public WiFiClientSecure {
public:
    int connect(const char *host, uint16_t port, int32_t timeout) override
    {
        const unsigned long startedAt = millis();
        const int result = WiFiClientSecure::connect(host, port, timeout);
        Serial.printf("RFID DNS/TCP/TLS: %lu ms, Wi-Fi signal: %ld dBm (%s)\n",
                      millis() - startedAt, static_cast<long>(WiFi.RSSI()), result ? "connected" : "failed");
        if (!result) {
            char errorMessage[96];
            if (lastError(errorMessage, sizeof(errorMessage)) != 0) {
                Serial.printf("RFID TLS error: %s\n", errorMessage);
            }
        }
        return result;
    }
};

Credentials current;
Credentials candidate;
String frame;
String pendingSettings;
bool receiving = false;
bool connecting = false;
unsigned long frameStartedAt = 0;
unsigned long connectionStartedAt = 0;
AttendanceTlsClient attendanceTls;
HTTPClient sharedAttendanceRequest;
unsigned long lastAttendanceRequestFinishedAt = 0;

int hexValue(char value)
{
    if (value >= '0' && value <= '9') return value - '0';
    if (value >= 'a' && value <= 'f') return value - 'a' + 10;
    if (value >= 'A' && value <= 'F') return value - 'A' + 10;
    return -1;
}

bool decodeHex(const String &encoded, char *output, size_t capacity)
{
    const size_t length = encoded.length();
    if (length % 2 != 0 || length / 2 >= capacity) return false;

    for (size_t i = 0; i < length; i += 2) {
        const int high = hexValue(encoded[i]);
        const int low = hexValue(encoded[i + 1]);
        if (high < 0 || low < 0 || (high == 0 && low == 0)) return false;
        output[i / 2] = static_cast<char>(high * 16 + low);
    }
    output[length / 2] = '\0';
    return true;
}

bool validLanEndpoint(const String &url)
{
    if (!url.startsWith("http://") || !url.endsWith("/api/rfid/scans") ||
        url.indexOf('?') >= 0 || url.indexOf('#') >= 0 || url.indexOf('@') >= 0) return false;

    for (unsigned int index = 0; index < url.length(); ++index) {
        if (url[index] <= ' ' || url[index] > '~' || url[index] == '\\') return false;
    }

    const String authority = url.substring(7, url.indexOf('/', 7));
    const int colon = authority.indexOf(':');
    if (colon >= 0) {
        const String portText = authority.substring(colon + 1);
        char *portEnd;
        const long port = strtol(portText.c_str(), &portEnd, 10);
        if (*portEnd != '\0' || port < 1 || port > 65535) return false;
    }

    IPAddress address;
    if (!address.fromString(authority.substring(0, colon < 0 ? authority.length() : colon).c_str())) return false;
    return address[0] == 10 || (address[0] == 192 && address[1] == 168) ||
        (address[0] == 172 && address[1] >= 16 && address[1] <= 31);
}

bool usesHttps(const String &url)
{
    return url.startsWith("https://");
}

bool validAttendanceEndpoint(const String &url)
{
    if (usesHttps(serverAttendanceUrl)) {
        return url == serverAttendanceUrl && url.endsWith("/api/rfid/scans");
    }

    return validLanEndpoint(url);
}

bool clockIsReady()
{
    return time(nullptr) >= 1704067200; // January 1, 2024 UTC.
}

bool decodeCredentials(const String &encoded, Credentials &credentials, bool restoreSavedWifi = false)
{
    const int separator = encoded.indexOf(':');
    const int endpointSeparator = separator >= 0 ? encoded.indexOf(':', separator + 1) : -1;
    if (separator <= 0 ||
        !decodeHex(encoded.substring(0, separator), credentials.ssid, sizeof(credentials.ssid)) ||
        !decodeHex(encoded.substring(separator + 1, endpointSeparator < 0 ? encoded.length() : endpointSeparator),
                   credentials.password, sizeof(credentials.password))) {
        return false;
    }

    if (endpointSeparator >= 0) {
        if (!decodeHex(encoded.substring(endpointSeparator + 1), credentials.endpoint, sizeof(credentials.endpoint))) return false;
        if (!validAttendanceEndpoint(credentials.endpoint)) {
            // Keep the saved Wi-Fi when flashing firmware for a different HTTPS deployment.
            if (!restoreSavedWifi || !usesHttps(serverAttendanceUrl) || !validAttendanceEndpoint(serverAttendanceUrl)) return false;
            strlcpy(credentials.endpoint, serverAttendanceUrl, sizeof(credentials.endpoint));
        }
    } else {
        // Older saved configurations contain just the SSID and password.
        if (!validAttendanceEndpoint(serverAttendanceUrl)) return false;
        strlcpy(credentials.endpoint, serverAttendanceUrl, sizeof(credentials.endpoint));
    }

    const size_t length = strlen(credentials.password);
    if (length == 0) return true;
    if (length < 8) return false;
    for (size_t i = 0; i < length; ++i) {
        const char value = credentials.password[i];
        if (value < ' ' || value > '~' || (length == 64 && hexValue(value) < 0)) return false;
    }
    return true;
}

void connectWifi(const Credentials &credentials)
{
    resetAttendanceConnection();
    WiFi.begin(credentials.ssid, credentials.password);
}

void startTrial()
{
    if (connecting) {
        Serial.println("RFID-WIFI BUSY");
    } else if (!decodeCredentials(frame, candidate)) {
        Serial.println("RFID-WIFI INVALID");
    } else {
        pendingSettings = frame;
        connecting = true;
        connectionStartedAt = millis();
        WiFi.setAutoReconnect(false);
        WiFi.disconnect();
        connectWifi(candidate);
    }
    if (!connecting) candidate = Credentials{};
    frame = "";
}
} // namespace

const char *attendanceEndpoint()
{
    return current.endpoint;
}

HTTPClient &attendanceRequest()
{
    return sharedAttendanceRequest;
}

void resetAttendanceConnection()
{
    attendanceTls.stop();
}

bool beginAttendanceRequest(HTTPClient &request, const String &url, bool reuseConnection)
{
    if (url.isEmpty()) {
        Serial.println("RFID attendance URL is missing.");
        return false;
    }
    request.setFollowRedirects(HTTPC_DISABLE_FOLLOW_REDIRECTS);
    const bool secure = usesHttps(url);
    request.setReuse(secure && reuseConnection);
    if (!secure) return request.begin(url);

#if __has_include("rfid_root_ca.h")
    if (!clockIsReady()) {
        Serial.println("RFID HTTPS is waiting for time synchronization.");
        return false;
    }
    if (rfidRootCa[0] == '\0') {
        Serial.println("RFID HTTPS root CA is empty.");
        return false;
    }
    if (!reuseConnection) return request.begin(url, rfidRootCa);
    if (millis() - lastAttendanceRequestFinishedAt >= attendanceReuseWindowMs) resetAttendanceConnection();
    attendanceTls.setCACert(rfidRootCa);
    attendanceTls.setHandshakeTimeout(3);
    return request.begin(attendanceTls, url);
#else
    Serial.println("RFID HTTPS root CA is missing.");
    return false;
#endif
}

void finishAttendanceRequest(HTTPClient &request, int status)
{
    StreamString body;
    if (status <= 0 || request.writeToStream(&body) < 0) resetAttendanceConnection();
    request.end();
    lastAttendanceRequestFinishedAt = millis();
}

static int checkAttendanceApiAt(HTTPClient &request, const char *endpoint, String *gymDisplay, bool reuseConnection)
{
    String healthUrl = endpoint;
    const int lastSlash = healthUrl.lastIndexOf('/');
    if (lastSlash < 0 || !healthUrl.endsWith("/rfid/scans")) {
        Serial.println("RFID attendance URL must end in /rfid/scans.");
        return HTTPC_ERROR_CONNECTION_REFUSED;
    }
    healthUrl.remove(lastSlash + 1);
    healthUrl += "health";

    request.setConnectTimeout(rfidHttpConnectTimeoutMs);
    request.setTimeout(rfidHttpResponseTimeoutMs);
    if (!beginAttendanceRequest(request, healthUrl, reuseConnection)) return HTTPC_ERROR_CONNECTION_REFUSED;
    request.addHeader("Authorization", String("Bearer ") + rfidDeviceToken);
    request.addHeader("Accept", "application/json");
    const char *headers[] = {gymDisplayHeader};
    request.collectHeaders(headers, 1);
    const int result = request.GET();
    if (result == HTTP_CODE_OK && gymDisplay != nullptr) {
        *gymDisplay = request.header(gymDisplayHeader);
    }
    if (reuseConnection) {
        finishAttendanceRequest(request, result);
    } else {
        request.end();
    }
    return result;
}

int checkAttendanceApi(const char *endpoint, String &gymDisplay)
{
    return checkAttendanceApiAt(attendanceRequest(), endpoint, &gymDisplay, true);
}

void connectSavedWifi()
{
    strlcpy(current.ssid, wifiName, sizeof(current.ssid));
    strlcpy(current.password, wifiPassword, sizeof(current.password));
    if (validAttendanceEndpoint(serverAttendanceUrl)) {
        strlcpy(current.endpoint, serverAttendanceUrl, sizeof(current.endpoint));
    }
    Preferences preferences;
    if (preferences.begin("rfid-wifi", true)) {
        Credentials saved;
        if (decodeCredentials(preferences.getString("settings"), saved, true)) current = saved;
        preferences.end();
    }

    WiFi.persistent(false);
    WiFi.mode(WIFI_STA);
    WiFi.setSleep(false);
    WiFi.setAutoReconnect(true);
    connectWifi(current);
    if (usesHttps(serverAttendanceUrl)) configTime(0, 0, "pool.ntp.org", "time.google.com");
}

bool handleWifiSetupByte(int byte)
{
    if (receiving) {
        if (byte == '\n') {
            receiving = false;
            startTrial();
        } else if (frame.length() < maxFrameLength) {
            frame += static_cast<char>(byte);
        } else {
            receiving = false;
            frame = "";
            Serial.println("RFID-WIFI INVALID");
        }
        return true;
    }

    if (byte == '?') {
        Serial.println("RFID-WIFI READY 3");
        return true;
    }
    if (byte != 'W') return false;

    receiving = true;
    frameStartedAt = millis();
    frame = "";
    return true;
}

bool wifiSetupInProgress()
{
    if (receiving && millis() - frameStartedAt >= frameTimeoutMs) {
        receiving = false;
        frame = "";
        Serial.println("RFID-WIFI INVALID");
    }
    if (!connecting) return receiving;

    const bool connected = millis() - connectionStartedAt >= 500 &&
        WiFi.status() == WL_CONNECTED && WiFi.SSID() == candidate.ssid;
    const bool awaitingClock = connected && usesHttps(candidate.endpoint) && !clockIsReady();
    if ((!connected || awaitingClock) && millis() - connectionStartedAt < connectTimeoutMs) return true;

    HTTPClient request;
    const int serverStatus = connected ?
        checkAttendanceApiAt(request, candidate.endpoint, nullptr, false) : HTTPC_ERROR_NOT_CONNECTED;
    bool saved = false;
    if (serverStatus == HTTP_CODE_OK) {
        Preferences preferences;
        if (preferences.begin("rfid-wifi", false)) {
            saved = preferences.putString("settings", pendingSettings) == pendingSettings.length();
            preferences.end();
        }
    }
    if (saved) {
        current = candidate;
        Serial.println("RFID-WIFI SAVED");
    } else {
        WiFi.disconnect();
        connectWifi(current);
        if (!connected) {
            Serial.println("RFID-WIFI FAILED");
        } else if (serverStatus == HTTP_CODE_UNAUTHORIZED) {
            Serial.println("RFID-WIFI AUTH-ERROR");
        } else if (serverStatus != HTTP_CODE_OK) {
            Serial.println("RFID-WIFI SERVER-ERROR");
        } else {
            Serial.println("RFID-WIFI STORAGE-ERROR");
        }
    }
    WiFi.setAutoReconnect(true);
    connecting = false;
    candidate = Credentials{};
    pendingSettings = "";
    return receiving;
}

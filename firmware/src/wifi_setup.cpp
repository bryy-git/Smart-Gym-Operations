#include <Arduino.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <StreamString.h>
#include <WiFi.h>
#include "network_config.h"
#include "wifi_setup.h"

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

Credentials current;
Credentials candidate;
String frame;
String pendingSettings;
bool receiving = false;
bool connecting = false;
unsigned long frameStartedAt = 0;
unsigned long connectionStartedAt = 0;
WiFiClient attendanceClient;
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

bool validAttendanceEndpoint(const String &url)
{
    // The deployed plain-HTTP endpoint must match the configured host exactly.
    return url == serverAttendanceUrl && url.startsWith("http://") && url.endsWith("/api/rfid/scans");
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
            // Keep saved Wi-Fi settings while replacing an outdated endpoint with this deployment.
            if (!restoreSavedWifi || !validAttendanceEndpoint(serverAttendanceUrl)) return false;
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
    attendanceClient.stop();
}

bool beginAttendanceRequest(HTTPClient &request, const String &url, bool reuseConnection)
{
    if (url.isEmpty()) {
        Serial.println("RFID attendance URL is missing.");
        return false;
    }
    request.setFollowRedirects(HTTPC_DISABLE_FOLLOW_REDIRECTS);
    request.setReuse(reuseConnection);
    if (!reuseConnection || millis() - lastAttendanceRequestFinishedAt >= attendanceReuseWindowMs) {
        resetAttendanceConnection();
    }
    return request.begin(attendanceClient, url);
}

void finishAttendanceRequest(HTTPClient &request, int status, String *responseBody)
{
    StreamString body;
    const int bodyResult = status > 0 ? request.writeToStream(&body) : -1;
    if (responseBody != nullptr && bodyResult >= 0) *responseBody = body;
    const String connectionHeader = request.header("Connection");
    const bool serverClosing = connectionHeader.equalsIgnoreCase("close");
    // end() clears HTTPClient's per-request state; with setReuse(true) it keeps
    // the underlying socket open unless the server closed it or the request failed.
    request.end();
    if (status <= 0 || bodyResult < 0 || serverClosing) {
        resetAttendanceConnection();
    }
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
    const char *headers[] = {gymDisplayHeader, "Connection"};
    request.collectHeaders(headers, 2);
    const int result = request.GET();
    if (result == HTTP_CODE_OK && gymDisplay != nullptr) {
        *gymDisplay = request.header(gymDisplayHeader);
    }
    finishAttendanceRequest(request, result);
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
    WiFi.config(INADDR_NONE, INADDR_NONE, INADDR_NONE, IPAddress(8, 8, 8, 8), IPAddress(1, 1, 1, 1));
    connectWifi(current);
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
    if (!connected && millis() - connectionStartedAt < connectTimeoutMs) return true;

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

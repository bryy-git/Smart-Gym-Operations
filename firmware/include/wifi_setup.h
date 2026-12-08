#pragma once

#include <WString.h>

class HTTPClient;

constexpr const char *gymDisplayHeader = "X-RFID-Gym-Display";
constexpr size_t maxAttendanceEndpointLength = 200;

void connectSavedWifi();
bool handleWifiSetupByte(int byte);
bool wifiSetupInProgress();
int checkAttendanceApi(const char *endpoint, String &gymDisplay);
const char *attendanceEndpoint();
HTTPClient &attendanceRequest();
void resetAttendanceConnection();
bool beginAttendanceRequest(HTTPClient &request, const String &url, bool reuseConnection = true);
void finishAttendanceRequest(HTTPClient &request, int status, String *responseBody = nullptr);

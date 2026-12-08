#pragma once

#include <WString.h>

class HTTPClient;

constexpr const char *gymDisplayHeader = "X-RFID-Gym-Display";

void connectSavedWifi();
bool handleWifiSetupByte(int byte);
bool wifiSetupInProgress();
int checkAttendanceApi(String &gymDisplay);
const char *attendanceEndpoint();
HTTPClient &attendanceRequest();
void resetAttendanceConnection();
bool beginAttendanceRequest(HTTPClient &request, const String &url);

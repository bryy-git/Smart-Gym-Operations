#pragma once

#include <WString.h>

constexpr const char *gymDisplayHeader = "X-RFID-Gym-Display";

void connectSavedWifi();
bool handleWifiSetupByte(int byte);
bool wifiSetupInProgress();
int checkAttendanceApi(String &gymDisplay);
const char *attendanceEndpoint();

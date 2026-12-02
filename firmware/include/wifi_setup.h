#pragma once

void connectSavedWifi();
bool handleWifiSetupByte(int byte);
bool wifiSetupInProgress();
int checkAttendanceApi();
const char *attendanceEndpoint();

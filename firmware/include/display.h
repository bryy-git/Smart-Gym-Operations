#pragma once
#include <WString.h>
void initializeDisplay();
void updateGymDisplay(const String &status);
void showScanMessage(const char *message, bool rejected);
bool showEntryDenial(const String &result, const char *expiry);
void showWelcome(const String &name, const char *daysLeft);
void showExitThankYou();
bool isShowingMessage();
bool isDisplayReady();
bool gymIsClosed();
void showClosedGymFeedback(bool rejected);
void updateDisplayClock();
void updateDisplayMessageTimeout(bool scanPending);




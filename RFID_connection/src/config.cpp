#include "config.h"
#include <MFRC522.h>

MFRC522 mfrc522(SS_PIN, RST_PIN);

uint8_t readcard[4];
char path_buffer[64];
bool idRead = false;
bool authSuccess = false;
bool firstLoop = true;
bool sessionRunning = false;
int lastStableState = HIGH;
int lastReading = HIGH;
unsigned long lastDebounceTime = 0;
AuthenticationResult authResult;
ActionResult actResult;
bool timer = false;
bool isCleaner = false;
bool timeWarning = false;
time_t timeChange = 0;
unsigned long lastTimePollMs = 0;

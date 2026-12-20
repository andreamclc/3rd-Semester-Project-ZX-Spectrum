#include "config.h"
#include <MFRC522.h>

MFRC522 mfrc522(SS_PIN, RST_PIN);

uint8_t readcard[4];
char path_buffer[64];
bool firstLoop = true;
bool sessionRunning = false;
int lastStableState = HIGH;
int lastReading = HIGH;
unsigned long lastDebounceTime = 0;
AuthenticationResult authResult;
ActionResult actResult;
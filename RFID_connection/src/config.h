#pragma once

#include <MFRC522.h>
#include <string>

// Context structure to store response data and completion status across callbacks
typedef struct {
    std::string response_data;
    bool complete;
    const char* path;
} http_context_t;

struct AuthenticationResult {
    int userID;
    bool access;
};

struct ActionResult {
    bool success;
    std::string responseError;
};

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUZZER_PIN = 20;   // Buzzer
constexpr uint8_t BUTTON_PIN = 10;   // Button
constexpr unsigned long DEBOUNCE_MS = 50;

// wifi has to be set to 2.4Ghz and WPA-2 security
#define WIFI_SSID "Zyxel_C0B1"
#define WIFI_PASSWORD "XF8CH3JF"

// IP of host PC (not localhost / 127.0.0.1)
// CMD command: ipconfig
// find Wireless LAN adapter Wi-Fi
// copy IPv4
// Pico and laptop should be on the same network
#define SERVER_IP "192.168.1.222"
#define SERVER_PORT 8080

extern MFRC522 mfrc522;

// byte authorisedCards[][4] = {{0x93,0xB0,0xE8,0xF6}};  // approved tags
extern uint8_t readcard[4];  // current read tag
extern char path_buffer[64];
extern bool firstLoop;
extern bool sessionRunning;
extern int lastStableState;
extern int lastReading;
extern unsigned long lastDebounceTime;
extern AuthenticationResult authResult;
extern ActionResult actResult;
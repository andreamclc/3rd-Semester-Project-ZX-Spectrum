#pragma once

#include <MFRC522.h>
#include <string>
#include <future>

// Context structure to store response data and completion status across callbacks
typedef struct {
    std::string response_data;
    bool complete;
    const char* path;
} http_context_t;

struct AuthenticationResult {
    bool success;
    int userID;
    bool access;
    std::string role;
    time_t endsAt;
    bool isCleaner;
    bool timer;
};

struct ActionResult {
    bool success;
    std::string responseError;
};

constexpr int THIS_DESK_ID = 6;

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUZZER_PIN = 20;   // Buzzer
constexpr uint8_t BUTTON_PIN = 10;   // Button
constexpr unsigned long DEBOUNCE_MS = 50;
constexpr unsigned long TIME_POLL_INTERVAL_MS = 30000;

// wifi has to be set to 2.4Ghz and WPA-2 security
#define WIFI_SSID "your wifi"
#define WIFI_PASSWORD "your password"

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
extern bool idRead;
extern bool authSuccess;
extern bool firstLoop;
extern bool sessionRunning;
extern int lastStableState;
extern int lastReading;
extern unsigned long lastDebounceTime;
extern AuthenticationResult authResult;
extern ActionResult actResult;
extern bool timer;
extern bool timeWarning;
extern time_t timeChange;
extern unsigned long lastTimePollMs;

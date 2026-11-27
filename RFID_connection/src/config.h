#pragma once

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUZZER_PIN = 20;   // Buzzer

// wifi has to be set to 2.4Ghz and WPA-2 security
#define WIFI_SSID "1234"
#define WIFI_PASSWORD "abcdefgh"

// IP of host PC (not localhost / 127.0.0.1)
// CMD command: ipconfig
// find Wireless LAN adapter Wi-Fi
// copy IPv4
// Pico and laptop should be on the same network
#define SERVER_IP "10.187.45.175"
#define SERVER_PORT 8080
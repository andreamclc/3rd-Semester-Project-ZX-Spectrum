#pragma once

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUZZER_PIN = 20;   // Buzzer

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
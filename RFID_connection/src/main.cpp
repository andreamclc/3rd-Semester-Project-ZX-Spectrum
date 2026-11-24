#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
#include <MFRC522.h>
#include "HTTP_client.h"
#include <string>
#include <ArduinoJson.h>
#include "pico/cyw43_arch.h"
#include <cstdio>
#include <WiFi.h>

using namespace std;

/*
VCC -> 3V# (Pin 36)
GBD -> GND (Pin 38)
RST (Reset) -> GPIO 9 (Pin 12)
SDA (SS) -> GPIO 17 (Pin 22)
SCK -> GPIO 18 (Pin 24)
MOSI -> GPIO 19 (Pin 25)
MISO -> GPIO 16 (Pin 21)

(these 2 should be chnged according to componets on Pico board)
Green LED - Pin 6
Red LED - Pin 7
*/

/*
Blank Card - 73 E7 E8 FC
Chip - 93 B0 E8 F6

Andrea - 6B 41 20 51
Bianka - 2B 5D 30 51
Claudiu - 9B 1F B1 4C
Gosia - 0B BE 8F 50
Martina - 7B A7 A1 50
Vlad - EB 69 1E 51
*/

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUZZER_PIN = 20;   // Buzzer

MFRC522 mfrc522(SS_PIN, RST_PIN);

// byte authorisedCards[][4] = {{0x93,0xB0,0xE8,0xF6}};  // approved tags
uint8_t readcard[4];  // current read tag

// wifi has to be set to 2.4Ghz and WPA-2 security
#define WIFI_SSID "1234"
#define WIFI_PASSWORD "abcdefgh"

#define SERVER_IP "127.0.0.1"
#define SERVER_PORT 8080


bool initialize_wifi() {
    Serial.println("Connecting to WiFi...");
    
    // Set station mode
    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    // Wait up to 15 seconds for connection
    int attempts = 0;
    while (WiFi.status() != WL_CONNECTED && attempts < 90) {
        delay(1000);
        Serial.print(".");
        attempts++;
    }
    Serial.println();

    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("Failed to connect to Wi-Fi (Timeout or Wrong Credentials).");
        Serial.println(WiFi.status());
        return false;
    }
    
    Serial.println("Connected to Wi-Fi successfully!");
    return true;
}


int getid() {
    // Look for new cards
    if (!mfrc522.PICC_IsNewCardPresent()) {
        return false;
    }

    // Select one of the cards
    if (!mfrc522.PICC_ReadCardSerial()) {
        return false;
    }

    // Print UID in Hex format
    Serial.print(F("\nCard UID:"));
    for (uint8_t i = 0; i < mfrc522.uid.size; i++) {
        Serial.print(mfrc522.uid.uidByte[i] < 0x10 ? " 0" : " ");
        Serial.print(mfrc522.uid.uidByte[i], HEX);
    }
    Serial.println();

    for (int i=0; i<4; i++) {
        readcard[i] = mfrc522.uid.uidByte[i]; //storing the UID of the tag in readcard
        Serial.print(readcard[i], HEX);
    }
    Serial.print(" ");

    return true;
}


string http_request(string request) {
    // Make the HTTP request using  HTTP_client module
    std::string api_response = make_http_get_request(SERVER_IP, SERVER_PORT, request.c_str());

    return api_response;
}


bool ConfirmAccess(string json_string) {
    JsonDocument doc;

    // 3. Deserialize the JSON string
    DeserializationError error = deserializeJson(doc, json_string);

    if (error) {
        Serial.println(F("Failed to parse JSON."));
        return false;
    } else {
        // 4. Extract the 'access' value directly as a boolean
        bool hasAccess = doc["access"];

        return hasAccess;
    }
}


void setup() {
    Serial.begin(115200);
    while (!Serial); // Wait for Serial Monitor to open
    delay(1000);

    SPI.begin();     // Initialize SPI bus (uses default SPI0 pins: SCK=18, MOSI=19, MISO=16)
    mfrc522.PCD_Init(); // Initialize MFRC522 card reader

    pinMode(BUZZER_PIN, OUTPUT);

    initialize_wifi();

    Serial.println(F("Pico W RFID Reader Initialized. Scan a card..."));
}


void loop() {
    bool success = getid();

    if (success) {
        char path_buffer[64];
        // 2. Format the 4-byte readcard array into hex inside the buffer
        std::snprintf(path_buffer, sizeof(path_buffer), "/verify-access/%02X%02X%02X%02X", 
                    readcard[0], readcard[1], readcard[2], readcard[3]);
        // 3. Convert the buffer into a std::string and make your request
        std::string http_response = http_request(path_buffer);
        
        bool access = ConfirmAccess(http_response);

        if (access) {
            Serial.print("CARD AUTHORISED.");
            tone(BUZZER_PIN, 1500, 500);
        } else {
            Serial.print("CARD NOT AUTHORISED.");
            for (int i=0; i<3; i++) {
                tone(BUZZER_PIN, 1500, 100);
                sleep_ms(150);
            }
        }

        // Halt communication
        mfrc522.PICC_HaltA();
        // mfrc522.PCD_StopCrypto1();
    }
}

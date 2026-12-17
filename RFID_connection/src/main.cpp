#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
#include <MFRC522.h>
#include "HTTP_client.h"
#include <string>
#include <ArduinoJson.h>
#include "pico/cyw43_arch.h"
#include "config.h"

using namespace std;

/*
VCC -> 3V# (Pin 36)
GBD -> GND (Pin 38)
RST (Reset) -> GPIO 9 (Pin 12)
SDA (SS) -> GPIO 17 (Pin 22)
SCK -> GPIO 18 (Pin 24)
MOSI -> GPIO 19 (Pin 25)
MISO -> GPIO 16 (Pin 21)

Speaker (beeper) is already on the board. (GP20)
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

MFRC522 mfrc522(SS_PIN, RST_PIN);

// byte authorisedCards[][4] = {{0x93,0xB0,0xE8,0xF6}};  // approved tags
uint8_t readcard[4];  // current read tag
bool firstLoop = true;


int get_id() {
    // Look for new cards
    if (!mfrc522.PICC_IsNewCardPresent()) {
        return false;
    }

    // Select one of the cards
    if (!mfrc522.PICC_ReadCardSerial()) {
        return false;
    }

    // // Print UID in Hex format
    // Serial.print(F("\nCard UID:"));
    // for (uint8_t i = 0; i < mfrc522.uid.size; i++) {
    //     Serial.print(mfrc522.uid.uidByte[i] < 0x10 ? " 0" : " ");
    //     Serial.print(mfrc522.uid.uidByte[i], HEX);
    // }
    // Serial.println();

    for (int i=0; i<4; i++) {
        readcard[i] = mfrc522.uid.uidByte[i]; //storing the UID of the tag in readcard
        // Serial.print(readcard[i], HEX);
    }
    // Serial.print(" ");

    return true;
}


string http_request(string request) {
    // Make the HTTP request using  HTTP_client module
    std::string api_response = make_http_get_request(SERVER_IP, SERVER_PORT, request.c_str());

    return api_response;
}


bool confirm_access(string json_string) {
    int userID = -1;
    bool hasAccess = false;

    size_t bodyStart = json_string.find("\r\n\r\n");
    std::string body = (bodyStart != std::string::npos)
        ? json_string.substr(bodyStart + 4)
        : json_string;

    size_t jsonStart = body.find('{');
    size_t jsonEnd = body.rfind('}');

    if (jsonStart != std::string::npos && jsonEnd != std::string::npos && jsonEnd >= jsonStart) {
        std::string jsonPayload = body.substr(jsonStart, jsonEnd - jsonStart + 1);

        JsonDocument doc;
        DeserializationError error = deserializeJson(doc, jsonPayload);

        if (error) {
            Serial.println(F(error.c_str()));
            Serial.println(F("Failed to parse JSON."));
        } else {
            userID = doc["user_id"];
            hasAccess = doc["access"];
        }
    }
    
    return userID, hasAccess;
}



void setup() {
    Serial.begin(115200);
    while (!Serial); // Wait for Serial Monitor to open
    delay(1000);

    SPI.begin();     // Initialize SPI bus (uses default SPI0 pins: SCK=18, MOSI=19, MISO=16)
    mfrc522.PCD_Init(); // Initialize MFRC522 card reader

    pinMode(BUZZER_PIN, OUTPUT);

    initialize_wifi();
}


void loop() {
    bool success = get_id();

    if (firstLoop) {
        Serial.println(F("\nPico W RFID Reader Initialized. Scan a card..."));
        firstLoop = false;
    }
    if (success) {
        Serial.println("Card scanned. Authorising...");
        char path_buffer[64];
        // 2. Format the 4-byte readcard array into hex inside the buffer
        std::snprintf(path_buffer, sizeof(path_buffer), "/verify-access/%02X%02X%02X%02X", 
                    readcard[0], readcard[1], readcard[2], readcard[3]);
        // 3. Convert the buffer into a std::string and make your request
        std::string http_response = http_request(path_buffer);
        
        int userID;
        bool access;
        userID, access = confirm_access(http_response);

        if (access) {
            Serial.println("CARD AUTHORISED.");
            tone(BUZZER_PIN, 1500, 500);
        } else {
            Serial.println("CARD NOT AUTHORISED.");
            for (int i=0; i<3; i++) {
                tone(BUZZER_PIN, 1500, 100);
                sleep_ms(150);
            }
        }

        // Halt communication
        mfrc522.PICC_HaltA();
        // mfrc522.PCD_StopCrypto1();
        firstLoop = true;
    }
}

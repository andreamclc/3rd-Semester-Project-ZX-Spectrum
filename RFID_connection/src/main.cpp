#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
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


int get_id() {
    // Look for new cards
    if (!mfrc522.PICC_IsNewCardPresent()) {
        return false;
    }

    // Select one of the cards
    if (!mfrc522.PICC_ReadCardSerial()) {
        return false;
    }

    for (int i=0; i<4; i++) {
        readcard[i] = mfrc522.uid.uidByte[i]; //storing the UID of the tag in readcard
    }

    return true;
}


string http_request(string request) {
    // Make the HTTP request using  HTTP_client module
    string api_response = make_http_get_request(SERVER_IP, SERVER_PORT, request.c_str());

    return api_response;
}


bool parse_json_access(string json_string) {
    int userID = -1;
    bool hasAccess = false;

    size_t bodyStart = json_string.find("\r\n\r\n");
    string body = (bodyStart != string::npos)
        ? json_string.substr(bodyStart + 4)
        : json_string;

    size_t jsonStart = body.find('{');
    size_t jsonEnd = body.rfind('}');

    if (jsonStart != string::npos && jsonEnd != string::npos && jsonEnd >= jsonStart) {
        string jsonPayload = body.substr(jsonStart, jsonEnd - jsonStart + 1);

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


string parse_json_height(string json_string) {
    bool moveSuccess = false;
    string moveError;

    size_t bodyStart = json_string.find("\r\n\r\n");
    string body = (bodyStart != string::npos)
        ? json_string.substr(bodyStart + 4)
        : json_string;

    size_t jsonStart = body.find('{');
    size_t jsonEnd = body.rfind('}');

    if (jsonStart != string::npos && jsonEnd != string::npos && jsonEnd >= jsonStart) {
        string jsonPayload = body.substr(jsonStart, jsonEnd - jsonStart + 1);

        JsonDocument doc;
        DeserializationError error = deserializeJson(doc, jsonPayload);

        if (error) {
            Serial.println(F(error.c_str()));
            Serial.println(F("Failed to parse JSON."));
        } else {
            moveSuccess = doc["success"];
            moveError = doc["error"].as<string>();
        }
    }
    
    return moveSuccess, moveError;
}


bool handle_auth() {
    try {
        Serial.println("Card scanned. Authorising...");

        char path_buffer[64];
        // Format the 4-byte readcard array into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/verify-access/%02X%02X%02X%02X", 
                    readcard[0], readcard[1], readcard[2], readcard[3]);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        userID, access = parse_json_access(http_response);

        if (access) {
            Serial.println("CARD AUTHORISED.");
        } else {
            Serial.println("CARD NOT AUTHORISED.");
        }
        
        return true;

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during authorisation: ");
        Serial.print(e.what());
        Serial.println();

        return false;
    }
}


bool handle_check_in() {
    try {
        Serial.println("Checking in...");

        char path_buffer[64];
        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/check-in/%d", userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        checkInSuccess, error = parse_json_access(http_response);

        if (access) {
            Serial.println("CHECKED IN.");
            tone(BUZZER_PIN, 1500, 500);
        } else {
            Serial.println("CHECK IN FAILED. PLEASE TRY AGAIN.");
            for (int i=0; i<3; i++) {
                tone(BUZZER_PIN, 1500, 100);
                sleep_ms(150);
            }
        }
        
        return true;

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during check in: ");
        Serial.print(e.what());
        Serial.println();

        return false;
    }
}


bool handle_check_out() {
    try {
        Serial.println("Checking out...");

        char path_buffer[64];
        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/check-out/%d", userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        checkOutSuccess, error = parse_json_access(http_response);

        if (access) {
            Serial.println("CHECKED OUT.");
            tone(BUZZER_PIN, 1500, 500);
        } else {
            Serial.println("CHECK OUT FAILED. PLEASE TRY AGAIN.");
            for (int i=0; i<3; i++) {
                tone(BUZZER_PIN, 1500, 100);
                sleep_ms(150);
            }
        }
        
        return true;

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during check out: ");
        Serial.print(e.what());
        Serial.println();

        return false;
    }
}


void handle_height() {
    try {
        Serial.println("Button pressed. Changing height...");

        char path_buffer[64];
        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/change-height/%d", userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        moveSuccess, error = parse_json_height(http_response);

        if (moveSuccess) {
            Serial.println("DESK MOVED.");
        } else {
            Serial.println("ERROR MOVING DESK:");
            Serial.println(error.c_str());
        }

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during height change: ");
        Serial.print(e.what());
        Serial.println();
    }
}



void setup() {
    Serial.begin(115200);
    while (!Serial); // Wait for Serial Monitor to open
    delay(1000);

    SPI.begin();     // Initialize SPI bus (uses default SPI0 pins: SCK=18, MOSI=19, MISO=16)
    mfrc522.PCD_Init(); // Initialize MFRC522 card reader

    pinMode(BUZZER_PIN, OUTPUT);
    pinMode(BUTTON_PIN, INPUT_PULLUP);

    initialize_wifi();
}


void loop() {
    bool idRead = get_id();

    if (firstLoop) {
        Serial.println(F("\nPico W RFID Reader Initialized. Scan a card..."));
        firstLoop = false;
    }

    if (idRead) {
        if (!sessionRunning) {
            bool authSuccess = handle_auth();

            if (authSuccess) {
                if (handle_check_in()) {
                    sessionRunning = true;
                }
            }

            // Halt communication
            mfrc522.PICC_HaltA();
            firstLoop = true;

        } else {
            
            if (handle_check_out()) {
                sessionRunning = false;
            }
        }
    }

    int reading = digitalRead(BUTTON_PIN);

    if (reading != lastReading) {
        lastDebounceTime = millis();
    }

    if ((millis() - lastDebounceTime) > DEBOUNCE_MS) {
        if (reading != lastStableState) {
            lastStableState = reading;

            // Trigger once when button transitions to pressed (LOW)
            if (lastStableState == LOW) {
                if (sessionRunning) {
                    handle_height();
                }
            }
        }
    }

    lastReading = reading;
}

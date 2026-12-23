#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
#include "HTTP_client.h"
#include <string>
#include <ArduinoJson.h>
#include "pico/cyw43_arch.h"
#include "config.h"
#include "helpers.h"
#include <ctime>
#include <cstdlib>
#include <WiFi.h>

using namespace std;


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


AuthenticationResult parse_json_access(string json_string) {
    authResult.access = false;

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
            authResult.userID = -1;
            authResult.access = false;
        } else {
            authResult.userID = doc["user_id"];
            authResult.access = doc["access"];
            authResult.role = doc["role"].as<string>();

            authResult.endsAt = doc["ends_at"].as<time_t>();
            std::tm copenhagen_tm{};
            localtime_r(&authResult.endsAt, &copenhagen_tm);
        }
    }

    return authResult;
}


ActionResult parse_json_check_in_out_and_height(string json_string) {
    actResult.success = false;
    actResult.responseError = "no answer";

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
            actResult.success = false;
            actResult.responseError = error.c_str();
        } else {
            actResult.success = doc["success"] | false;
            actResult.responseError = doc["error"].as<string>();
        }
    }

    return actResult;
}


time_t parse_json_time_change(string json_string) {
    timeChange = 0;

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
            timeChange = 0;
            Serial.println("Error checking time change: ");
            Serial.println(error.c_str());
        } else {
            timeChange = doc["ends_at"];
        }
    }

    return timeChange;
}


AuthenticationResult handle_auth() {
    try {
        Serial.println("Card scanned. Authorising...");

        // Format the 4-byte readcard array into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/verify-access/%02X%02X%02X%02X", 
                    readcard[0], readcard[1], readcard[2], readcard[3]);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        authResult = parse_json_access(http_response);        

        if (authResult.access) {
            Serial.println("CARD AUTHORISED.");

            authResult.success = true;

            if (authResult.role == "cleaning") {
                authResult.isCleaner = true;
                authResult.timer = false;

            } else if (authResult.role == "manager" || authResult.role == "admin") {
                authResult.isCleaner = false;
                authResult.timer = false;

            } else if (authResult.role == "client") {
                authResult.isCleaner = false;
                authResult.timer = true;
                
            } else {
                Serial.println("Unsupported role.");
                Serial.println(authResult.role.c_str());

                authResult.success = false;
            }

            return authResult;
            
        } else {
            Serial.println("CARD NOT AUTHORISED.");
            buzz_deny();

            authResult.success = false;
            return authResult;
        }

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during authorisation: ");
        Serial.print(e.what());
        Serial.println();

        authResult.success = false;
        return authResult;
    }
}


bool handle_check_in(AuthenticationResult authResult) {
    try {
        Serial.println("Checking in...");

        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/check-in/%d/%d", THIS_DESK_ID, authResult.userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        actResult = parse_json_check_in_out_and_height(http_response);

        if (actResult.success) {
            Serial.println("CHECKED IN.");
            buzz_confirm();
        } else {
            Serial.println("CHECK IN FAILED. PLEASE TRY AGAIN.");
            Serial.println(actResult.responseError.c_str());
            buzz_deny();
            
            return false;
        }
        
        return true;

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during check in: ");
        Serial.print(e.what());
        Serial.println();

        return false;
    }
}


bool handle_check_out(AuthenticationResult authResult) {
    try {
        Serial.println("Checking out...");

        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/check-out/%d/%d", THIS_DESK_ID, authResult.userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        actResult = parse_json_check_in_out_and_height(http_response);

        if (actResult.success) {
            Serial.println("CHECKED OUT.");
            buzz_confirm();
        } else {
            Serial.println("CHECK OUT FAILED. PLEASE TRY AGAIN.");
            Serial.println(actResult.responseError.c_str());
            buzz_deny();

            return false;
        }
        
        return true;

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during check out: ");
        Serial.print(e.what());
        Serial.println();

        return false;
    }
}


void handle_height(AuthenticationResult authResult) {
    try {
        Serial.println("Button pressed. Changing height...");

        char path_buffer[64];
        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/change-height/%d/%d", THIS_DESK_ID, authResult.userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        actResult = parse_json_check_in_out_and_height(http_response);

        if (actResult.success) {
            Serial.println("DESK MOVED.");
        } else {
            Serial.println("ERROR MOVING DESK.");
            Serial.println(actResult.responseError.c_str());
        }

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during height change: ");
        Serial.print(e.what());
        Serial.println();
    }
}


time_t handle_time_change() {
    try {
        char path_buffer[64];
        // Format the userID int into the request address
        snprintf(path_buffer, sizeof(path_buffer), "/time-change/%d/%d", THIS_DESK_ID, authResult.userID);

        // make request, receive response
        string http_response = http_request(path_buffer);
        
        // parse json response, get specific data I need
        timeChange = parse_json_time_change(http_response);

    } catch (const exception& e) {  // catch unforseen error
        Serial.print("\nAn error had occured during height change: ");
        Serial.print(e.what());
        Serial.println();
    }

    return timeChange;
}


void setup() {
    Serial.begin(115200);
    while (!Serial && millis() < 3000); // works without a computer too
    delay(1000);

    SPI.begin();     // Initialize SPI bus (uses default SPI0 pins: SCK=18, MOSI=19, MISO=16)
    mfrc522.PCD_Init(); // Initialize MFRC522 card reader

    
    pinMode(BUZZER_PIN, OUTPUT);
    pinMode(BUTTON_PIN, INPUT_PULLUP);
    
    initialize_wifi();
    NTP.begin("pool.ntp.org", "time.nist.gov");
    setenv("TZ", "CET-1CEST,M3.5.0,M10.5.0/3", 1); // Europe/Copenhagen POSIX rule
    tzset();
}


void loop() {
    idRead = get_id();

    if (firstLoop) {
        Serial.println(F("\nPico W RFID Reader Initialized. Scan a card..."));
        firstLoop = false;
    }

    if (idRead) {
        if (!sessionRunning) {
            authResult = handle_auth();
            authSuccess = authResult.success;
            timer = authResult.timer;

            if (authSuccess) {
                if (handle_check_in(authResult)) {
                    sessionRunning = true;
                } else {
                    firstLoop = true;
                }

            } else {
                firstLoop = true;
            }

        } else {
            
            if (handle_check_out(authResult)) {
                sessionRunning = false;
                firstLoop = true;
            }
        }

        // Halt communication
        mfrc522.PICC_HaltA();
    }

    if (!authResult.isCleaner) {  // cleaners do not need the button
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
                        handle_height(authResult);
                    }
                }
            }
        }

        lastReading = reading;
    }

    if (sessionRunning) {
        if (timer) {
            unsigned long nowMs = millis();
            if (nowMs - lastTimePollMs >= TIME_POLL_INTERVAL_MS) {
                lastTimePollMs = nowMs;
                timeChange = handle_time_change();

                if (timeChange != 0 && timeChange != authResult.endsAt) {
                    authResult.endsAt = timeChange;
                    timeWarning = false;
                }
            }

            time_t now = std::time(nullptr);
            tm copenhagen_tm{};
            localtime_r(&now, &copenhagen_tm);

            long timeLeft = static_cast<long>(authResult.endsAt - now)-3600;

            if (timeLeft <= 10) {
                time_ran_out();
                
                Serial.println("Time is up. Checking out...");

                if (handle_check_out(authResult)) {
                    sessionRunning = false;
                    firstLoop = true;
                    timeWarning = false;
                    timer = false;
                }

            } else if (!timeWarning && timeLeft <= 300) {
                time_warning();

                timeWarning = true;
            }
        }
    }
}

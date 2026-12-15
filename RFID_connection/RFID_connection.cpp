#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
#include <MFRC522.h>
#include "secrets.h"
#include <HTTPClient.h>

/*
VCC -> 3V3 (Pin 36)
GBD -> GND (Pin 38)
RST (Reset) -> GPIO 9 (Pin 12)
SDA (SS) -> GPIO 17 (Pin 22)
SCK -> GPIO 18 (Pin 24)
MOSI -> GPIO 19 (Pin 25)
MISO -> GPIO 16 (Pin 21)

Button GP10, its red LED GP7
*/

/*
Blank Card - 73 E7 E8 FC
Chip - 93 B0 E8 F6

Andrea - 6B 41 20 51
Bianka - 2B 5D 30 51
Claudiu - 9B 1F B1 4C
Gosia - 0B BE 8F 50
Martina - 7B A7 A1 50
Vlad - 
*/

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t BUTTON_PIN = 10;   
constexpr uint8_t BUTTON_LED = 7;   // 2 flashes means working one means fail 

MFRC522 mfrc522(SS_PIN, RST_PIN);


bool connectWifi() {
    if (WiFi.status()== WL_CONNECTED) {
        Serial.println("Connected to WiFi");
        return true;
    }

    Serial.print("Connecting to WiFi...");
    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    for (int i=0; i < 30 && WiFi.status() != WL_CONNECTED; i++)
    {
        delay(500);
        Serial.print(".");
    }

    bool ok = WiFi.status() == WL_CONNECTED;
    Serial.println(ok ? " connected" : " failed");
    return ok;
}

String readUid() {
    String uid;
    for (byte i = 0; i < mfrc522.uid.size; i++) {
        char hex[3]; 
        snprintf(hex, sizeof(hex), "%02X", mfrc522.uid.uidByte[i]);
        uid += hex;
    }
    return uid;
}

bool sendRequest(const char *url, const String &payload)
{
    if (!connectWifi()) 
        return false;

    HTTPClient http;
    if (!http.begin(url))
        return false;

    http.setTimeout(10000);
    http.addHeader("Authorization", String("Bearer ") + DESK_TOKEN);
    http.addHeader("Accept", "application/json");
    http.addHeader("Content-Type", "application/json");

    int code = http.POST(payload);
    String body = code > 0 ? http.getString() : http.errorToString(code);
    http.end();

    Serial.printf("HTTP %d: %s\n", code, body.c_str());

    return code == 200 && body.indexOf("\"status\":\"success\"") >= 0;
}

bool sendTap(const String &uid) 
{
    return sendRequest(API_URL, "{\"uid\":\"" + uid + "\"}");
}

void showResult(bool ok) 
{

    int flashes = ok ? 2 : 1;
    for (int i = 0; i < flashes; i++) 
    {
        digitalWrite(BUTTON_LED, HIGH);
        delay(300);
        digitalWrite(BUTTON_LED, LOW);
        delay(300);
    }
}

void setup() {
    Serial.begin(115200);
    // wait up to 3 s for the serial monitor, so it also runs without a PC
    while (!Serial && millis() < 3000);

    pinMode(BUTTON_PIN, INPUT_PULLDOWN);   // pressed = HIGH
    pinMode(BUTTON_LED, OUTPUT);

    SPI.begin();
    mfrc522.PCD_Init();
    connectWifi();
    Serial.println("Scan a card...");
}


void loop() {
    // button: switch between sitting and standing
    if (digitalRead(BUTTON_PIN) == HIGH) {
        delay(30);  // debounce
        if (digitalRead(BUTTON_PIN) == HIGH) {
            while (digitalRead(BUTTON_PIN) == HIGH) delay(10);  // one press, one request
            digitalWrite(BUTTON_LED, HIGH);
            showResult(sendRequest(TOGGLE_URL, "{}"));
        }
    }

    // testing without a reader: type a UID in the serial monitor and press Enter
    if (Serial.available()) {
        String typed = Serial.readStringUntil('\n');
        typed.trim();
        if (typed.length() > 0) {
            digitalWrite(BUTTON_LED, HIGH);
            showResult(sendTap(typed));
        }
    }

    // card: send the UID
    if (!mfrc522.PICC_IsNewCardPresent() || !mfrc522.PICC_ReadCardSerial()) return;

    String uid = readUid();
    Serial.println("Card UID: " + uid);

    digitalWrite(BUTTON_LED, HIGH);
    showResult(sendTap(uid));

    mfrc522.PICC_HaltA();
}

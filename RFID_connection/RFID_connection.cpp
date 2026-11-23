#include <stdio.h>
#include "pico/stdlib.h"
#include <Arduino.h>
#include <SPI.h>
#include <MFRC522.h>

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
Vlad - 
*/

constexpr uint8_t RST_PIN = 9;   // GPIO 9
constexpr uint8_t SS_PIN = 17;   // GPIO 17 (SDA)
constexpr uint8_t LED_PIN_AUTHORISED = 6;   // Green LED
constexpr uint8_t LED_PIN_NOT_AUTHORISED = 7;   // Red LED

MFRC522 mfrc522(SS_PIN, RST_PIN);

byte authorisedCards[][4] = {{0x93,0xB0,0xE8,0xF6}};  // approved tags
byte readcard[4];  // current read tag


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
    for (byte i = 0; i < mfrc522.uid.size; i++) {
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


void setup() {
    Serial.begin(115200);
    while (!Serial); // Wait for Serial Monitor to open

    SPI.begin();     // Initialize SPI bus (uses default SPI0 pins: SCK=18, MOSI=19, MISO=16)
    mfrc522.PCD_Init(); // Initialize MFRC522 card reader

    gpio_init(LED_PIN_AUTHORISED);
    gpio_set_dir(LED_PIN_AUTHORISED, GPIO_OUT);
    gpio_put(LED_PIN_AUTHORISED, false);

    gpio_init(LED_PIN_NOT_AUTHORISED);
    gpio_set_dir(LED_PIN_NOT_AUTHORISED, GPIO_OUT);
    gpio_put(LED_PIN_NOT_AUTHORISED, false);

    Serial.println(F("Pico W RFID Reader Initialized. Scan a card..."));
}


void loop() {
    bool success = getid();

    if (success) {
        bool match = false;
        int numCards = sizeof(authorisedCards) / sizeof(authorisedCards[0]);
        for (int i=0; i<numCards; i++) {
            if(!memcmp(readcard, authorisedCards[i], 4)){
                match = true;
                break;
            }
        }

        if (match) {
            Serial.print("CARD AUTHORISED.");
            gpio_put(LED_PIN_AUTHORISED, true);
            sleep_ms(2000);
            gpio_put(LED_PIN_AUTHORISED, false);
        } else {
            Serial.print("CARD NOT AUTHORISED.");
            gpio_put(LED_PIN_NOT_AUTHORISED, true);
            sleep_ms(2000);
            gpio_put(LED_PIN_NOT_AUTHORISED, false);
        }

        // Halt communication
        mfrc522.PICC_HaltA();
        // mfrc522.PCD_StopCrypto1();
    }
}

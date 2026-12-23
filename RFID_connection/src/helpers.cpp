#include "config.h"
#include "pico/stdlib.h"


void buzz_confirm() {
    tone(BUZZER_PIN, 300, 300);
}


void buzz_deny() {
    for (int i=0; i<3; i++) {
        tone(BUZZER_PIN, 300, 100);
        sleep_ms(150);
    }
}


void time_warning() {
    for (int i=0; i<2; i++) {
        tone(BUZZER_PIN, 300, 200);
        sleep_ms(250);
    }
}


void time_ran_out() {
    for (int i=0; i<2; i++) {
        tone(BUZZER_PIN, 300, 100);
        sleep_ms(150);
    }
}
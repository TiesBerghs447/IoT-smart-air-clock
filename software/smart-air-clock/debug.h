#ifndef DEBUG_H
#define DEBUG_H

#include <Arduino.h>

// Seriele debugberichten (seriele monitor via USB).
// 1 = aan (handig bij testen), 0 = uit: de ESP32 doet dan geen
// Serial.begin() en geen prints, wat iets minder werk en stroom kost.
#define SERIAL_DEBUG 1

#if SERIAL_DEBUG
    #define DEBUG_BEGIN(baud)  Serial.begin(baud)
    #define DEBUG_PRINT(...)   Serial.print(__VA_ARGS__)
    #define DEBUG_PRINTLN(...) Serial.println(__VA_ARGS__)
    #define DEBUG_PRINTF(...)  Serial.printf(__VA_ARGS__)
#else
    // Uit: de argumenten worden niet eens uitgerekend.
    #define DEBUG_BEGIN(baud)  do {} while (0)
    #define DEBUG_PRINT(...)   do {} while (0)
    #define DEBUG_PRINTLN(...) do {} while (0)
    #define DEBUG_PRINTF(...)  do {} while (0)
#endif

#endif

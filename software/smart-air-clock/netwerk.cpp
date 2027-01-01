#include <Arduino.h>
#include "debug.h"
#include <WiFi.h>
#include <WiFiManager.h>
#include <ArduinoOTA.h>
#include <esp_task_wdt.h>

#include "netwerk.h"
#include "secrets.h"   // OTA_PASSWORD (niet op GitHub)

// Hoe vaak we opnieuw proberen te verbinden als de wifi weg is
static const unsigned long WIFI_RETRY_INTERVAL_MS = 15000;

bool connectWiFi()
{
    WiFiManager wm;
    wm.setDebugOutput(SERIAL_DEBUG);   // ook de WiFiManager-berichten volgen de schakelaar
    wm.setConnectTimeout(20);          // max 20 s proberen met opgeslagen wifi
    wm.setConfigPortalTimeout(120);    // setup-portaal max 2 min open, daarna lokaal verder

    DEBUG_PRINTLN(
        "Verbinden met WiFi..."
    );

    bool result =
        wm.autoConnect(
            "SmartAirClock"
        );

    // Automatisch opnieuw verbinden als de router even wegvalt
    WiFi.setAutoReconnect(true);

    if(!result)
    {
        // Vroeger: ESP.restart(). Dan werkt de klok/wekker niet zonder wifi.
        // Nu draait het toestel lokaal verder; maintainWiFi() blijft proberen
        // en metingen worden gebufferd tot de verbinding terug is.
        DEBUG_PRINTLN(
            "WiFi mislukt, verder in offline modus"
        );

        WiFi.mode(WIFI_STA);
        WiFi.begin();   // opgeslagen gegevens blijven proberen

        return false;
    }

    DEBUG_PRINTLN(
        "WiFi verbonden"
    );

    DEBUG_PRINT(
        "IP: "
    );

    DEBUG_PRINTLN(
        WiFi.localIP()
    );

    return true;
}

bool wifiConnected()
{
    return
        WiFi.status() ==
        WL_CONNECTED;
}

void maintainWiFi()
{
    static unsigned long lastAttempt = 0;
    static bool wasConnected = true;

    bool connected = wifiConnected();

    if(connected)
    {
        if(!wasConnected)
        {
            DEBUG_PRINTLN("WiFi hersteld");
        }

        wasConnected = true;
        return;
    }

    if(wasConnected)
    {
        DEBUG_PRINTLN("WiFi verbinding verloren");
        wasConnected = false;
        lastAttempt = millis();
        return;
    }

    if(millis() - lastAttempt >= WIFI_RETRY_INTERVAL_MS)
    {
        DEBUG_PRINTLN("WiFi opnieuw verbinden...");
        WiFi.reconnect();
        lastAttempt = millis();
    }
}

// Firmware uploaden via wifi (Arduino IDE: Tools > Port > smart-air-clock).
// Alleen met een OTA_PASSWORD in secrets.h: zonder wachtwoord staat OTA uit,
// anders kan iedereen op het netwerk nieuwe firmware op de klok zetten.
void handleOTA()
{
#ifdef OTA_PASSWORD
    static bool started = false;

    if(!started)
    {
        // Pas starten als er wifi is (ook als die pas later terugkomt).
        if(!wifiConnected())
        {
            return;
        }

        ArduinoOTA.setHostname("smart-air-clock");
        ArduinoOTA.setPassword(OTA_PASSWORD);

        ArduinoOTA.onStart([]() {
            DEBUG_PRINTLN("OTA: upload gestart");
        });

        // De upload blokkeert loop(): watchdog hier resetten, anders
        // herstart de klok halverwege de upload.
        ArduinoOTA.onProgress([](unsigned int done, unsigned int total) {
            if(esp_task_wdt_status(NULL) == ESP_OK)
            {
                esp_task_wdt_reset();
            }
        });

        ArduinoOTA.onEnd([]() {
            DEBUG_PRINTLN("OTA: klaar, herstarten");
        });

        ArduinoOTA.onError([](ota_error_t error) {
            DEBUG_PRINTF("OTA: fout %u\n", error);
        });

        ArduinoOTA.begin();
        started = true;

        DEBUG_PRINTLN("OTA actief (smart-air-clock)");
    }

    ArduinoOTA.handle();
#endif
}

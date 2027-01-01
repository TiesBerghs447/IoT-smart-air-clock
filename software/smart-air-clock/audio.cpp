#include "audio.h"
#include "debug.h"
#include "display.h"

#include <Arduino.h>
#include <DFRobotDFPlayerMini.h>

static HardwareSerial mp3Serial(1);
static DFRobotDFPlayerMini dfPlayer;

static bool audioPlaying = false;
static bool audioReady = false;   // false als de DFPlayer niet antwoordt
static uint16_t currentTrack = 1;

void audioInit()
{
    showBootMessage("[AUDIO] Init start");
    DEBUG_PRINTLN("[AUDIO] Init start");

    mp3Serial.begin(9600, SERIAL_8N1, 18, 17);

    delay(3000); 

    bool ok = dfPlayer.begin(mp3Serial);


    DEBUG_PRINT("[AUDIO] begin() = ");
    DEBUG_PRINTLN(ok);

    if (!ok)
    {
        showBootMessage("[AUDIO] DFPlayer FAIL");
        DEBUG_PRINTLN("[AUDIO] DFPlayer FAIL");
        delay(500);
        return;
    }

    audioReady = true;

    showBootMessage("[AUDIO] DFPlayer OK");
    DEBUG_PRINTLN("[AUDIO] DFPlayer OK");
    delay(500);

    DEBUG_PRINT("Files=");
    DEBUG_PRINTLN(dfPlayer.readFileCounts());

    DEBUG_PRINT("Volume=");
    DEBUG_PRINTLN(dfPlayer.readVolume());

    dfPlayer.volume(20);
}

void audioPlay(uint16_t track)
{
    if(!audioReady)
    {
        DEBUG_PRINTLN("[AUDIO] Geen DFPlayer, kan niet afspelen");
        return;
    }

    currentTrack = track;

    dfPlayer.play(track);

    audioPlaying = true;

    DEBUG_PRINT("[AUDIO] Play track ");
    DEBUG_PRINTLN(track);
}

void audioStop()
{
    if(!audioReady)
    {
        audioPlaying = false;
        return;
    }

    dfPlayer.stop();

    audioPlaying = false;

    DEBUG_PRINTLN("[AUDIO] Stop");
}

void audioPause()
{
    dfPlayer.pause();

    DEBUG_PRINTLN("[AUDIO] Pause");
}

void audioResume()
{
    dfPlayer.start();

    DEBUG_PRINTLN("[AUDIO] Resume");
}

void audioSetVolume(uint8_t volume)
{
    if(!audioReady)
    {
        return;
    }

    if (volume > 30)
    {
        volume = 30;
    }

    dfPlayer.volume(volume);

    DEBUG_PRINT("[AUDIO] Volume ");
    DEBUG_PRINTLN(volume);
}

void audioUpdate()
{
    if (!audioReady || !audioPlaying)
    {
        return;
    }

    if (dfPlayer.available())
    {
        uint8_t type = dfPlayer.readType();
        int value = dfPlayer.read();

        switch (type)
        {
            case DFPlayerPlayFinished:
            {
                DEBUG_PRINT("[AUDIO] Track ");
                DEBUG_PRINT(value);
                DEBUG_PRINTLN(" klaar, opnieuw starten");

                delay(100);

                dfPlayer.play(currentTrack);

                break;
            }

            case DFPlayerError:
            {
                DEBUG_PRINT("[AUDIO] Error ");
                DEBUG_PRINTLN(value);

                break;
            }

            default:
                break;
        }
    }
}
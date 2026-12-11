# Smart Air Clock

Een slimme IoT-klok die de luchtkwaliteit van een slaapkamer monitort en gebruikers helpt een gezondere slaapomgeving te creëren.

---

# Inhoud

- [Probleemstelling](#probleemstelling)
- [Functionaliteiten](#functionaliteiten)
- [Hardware](#hardware)
- [Systeemarchitectuur](#systeemarchitectuur)
- [Aansluitschema](#aansluitschema)
- [Uitleg sensoren](#uitleg-sensoren)
  - [Aanwezigheidssensor (HLK-LD2410)](#aanwezigheidssensor-hlk-ld2410)
  - [Lichtsensor (LDR)](#lichtsensor-ldr)
- [RGB-statusindicatie](#rgb-statusindicatie)
- [Behuizing](#behuizing)
- [Dashboard](#dashboard)
- [Installatie](#installatie)

---

# Probleemstelling

Veel mensen slapen in ruimtes met een slechte luchtkwaliteit zonder dit te beseffen. Een verhoogde CO₂-concentratie, een oncomfortabele temperatuur of een onjuiste luchtvochtigheid kunnen een negatieve invloed hebben op de slaapkwaliteit. Omdat deze factoren niet zichtbaar zijn, wordt er vaak te laat geventileerd of bijgestuurd.

De Smart Air Clock meet continu de omgevingsfactoren in een slaapkamer en informeert de gebruiker via een OLED-display, RGB-led, geluidsmeldingen en een online dashboard.

---

# Doelgroep

- Studenten
- Gezinnen
- Kantoorwerkers
- Iedereen die zijn slaapkwaliteit wil verbeteren
- Gebruikers van slaapkamers, studentenkamers en appartementen

---

# Onderzoeksvraag

Hoe kan een slim IoT-systeem gebruikers op een eenvoudige en overzichtelijke manier informeren over de luchtkwaliteit van hun slaapkamer, zodat zij hun slaapomgeving kunnen optimaliseren en tijdig kunnen ingrijpen wanneer de luchtkwaliteit verslechtert?

---

# Functionaliteiten

## Lokale functies

- Weergave van tijd op OLED-display
- Temperatuurmeting
- Vochtigheidsmeting
- Luchtdrukmeting
- CO₂-meting
- RGB-statusindicator
- Instelbare wekker
- Geluidsmeldingen via luidspreker
- Bediening via drukknoppen
- Aanwezigheidsdetectie met radar: scherm en led gaan uit als niemand in de kamer is
- Lichtmeting: de schermhelderheid past zich aan het omgevingslicht aan

## IoT-functies

- WiFi-connectiviteit
- HTTP-communicatie
- Online databank
- Historische opslag van meetgegevens
- Live webdashboard
- Historische grafieken en trends

---

# Hardware

| Component | Functie |
|------------|----------|
| ESP32-S3 | Edge device |
| AHT20 | Temperatuur- en vochtigheidsmeting |
| BMP280 | Luchtdrukmeting |
| MH-Z19B | CO₂-sensor |
| HLK-LD2410 | Radar voor aanwezigheidsdetectie |
| Lichtsensor (LDR-module, 3 pinnen) | Lichtniveau, regelt ook de schermhelderheid |
| OLED SSD1306 | Weergave van tijd en meetwaarden |
| RGB LED | Visuele statusindicator |
| DFPlayer Mini (YX5200) | Audio afspelen |
| 2W 8Ω Speaker | Geluidsuitvoer |
| Drukknoppen | Instellen klok en wekker |

---

# Software

## ESP32-S3

De ESP32-S3 verzamelt sensorgegevens, verwerkt deze lokaal en verstuurt de gegevens via HTTP naar een online database.

## Backend

De backend draait op Render en bestaat uit:

- PHP
- PostgreSQL
- HTTP API

De backend ontvangt meetgegevens, slaat deze op en maakt ze beschikbaar voor het dashboard.

## Dashboard

Het dashboard wordt ontwikkeld in:

- HTML
- CSS
- JavaScript
- Chart.js

Hiermee kunnen gebruikers actuele en historische gegevens bekijken via een webbrowser.

---

# Systeemarchitectuur

```text
Sensoren
    ↓
ESP32-S3  ──(offline buffer bij uitval)
    ↓ HTTPS + API-sleutel
save_data.php
    ↓
PostgreSQL Database
    ↓
latest.php / history.php
    ↓
HTML Dashboard  ──→  instellingen, alarmen en LED-commando terug naar de ESP32
```

---

# Aansluitschema

Alle GPIO-nummers komen uit de firmware in `software/smart-air-clock/`
(`sensors.cpp`, `display.cpp`, `buttons.cpp`, `rgb.h` en `audio.cpp`). De
GPIO's van de ESP32-S3 werken op 3,3 V: sluit nooit een 5V-signaal
rechtstreeks op een GPIO aan. Verbind alle GND's met elkaar.

## Overzicht van alle pinnen

```text
                         +---------------------------+
                         |         ESP32-S3          |
                         |                           |
  OLED / AHT20 / BMP280  |  GPIO 8  (SDA)  I2C       |
  (gedeelde I2C-bus) <---|  GPIO 9  (SCL)            |
                         |                           |
  MH-Z19B  TX ---------->|  GPIO 16 (RX)   UART0     |
           RX <----------|  GPIO 15 (TX)   9600 Bd   |
                         |                           |
  DFPlayer TX ---------->|  GPIO 18 (RX)   UART1     |
           RX <----------|  GPIO 17 (TX)   9600 Bd   |
                         |                           |
  LD2410   TX ---------->|  GPIO 1  (RX)   UART2     |
  (radar)  RX <----------|  GPIO 2  (TX)   256000 Bd |
                         |                           |
  LDR-module S --------->|  GPIO 7  (ADC)            |
                         |                           |
  Knop POWER ----------->|  GPIO 4  (INPUT_PULLUP)   |
  Knop SET ------------->|  GPIO 5  (INPUT_PULLUP)   |
  Knop UP -------------->|  GPIO 6  (INPUT_PULLUP)   |
                         |                           |
  RGB-led rood <---------|  GPIO 40 (PWM)            |
  RGB-led groen <--------|  GPIO 41 (PWM)            |
  RGB-led blauw <--------|  GPIO 42 (PWM)            |
                         |                           |
                         |  3V3  5V  GND             |
                         +---------------------------+

  DFPlayer SPK1/SPK2 ---> luidspreker 2 W / 8 Ω
```

## Voeding

| Spanning | Onderdelen |
|----------|------------|
| 3,3 V | OLED SSD1306, AHT20, BMP280, LDR-module |
| 5 V | MH-Z19B, DFPlayer Mini, HLK-LD2410 |
| GND | Alle onderdelen, de knoppen en de gemeenschappelijke pin van de RGB-led |

---

## OLED SSD1306, AHT20 en BMP280 (I²C)

De drie modules delen dezelfde I²C-bus: SDA met SDA en SCL met SCL.

```text
  OLED / AHT20 / BMP280      ESP32-S3
  ---------------------      --------
  VCC  ───────────────────── 3V3
  GND  ───────────────────── GND
  SDA  ───────────────────── GPIO 8
  SCL  ───────────────────── GPIO 9
```

| ESP32-S3 | OLED SSD1306 | AHT20 | BMP280 |
|----------|--------------|-------|--------|
| 3V3 | VCC | VCC | VCC |
| GND | GND | GND | GND |
| GPIO 8 | SDA | SDA | SDA |
| GPIO 9 | SCL | SCL | SCL |

| Module | I²C-adres in firmware |
|--------|-----------------------|
| OLED SSD1306 | `0x3C` |
| BMP280 | `0x77` |
| AHT20 | Standaardadres, afgehandeld door de Adafruit AHTX0-bibliotheek |

## CO₂-sensor MH-Z19B (UART0)

```text
  MH-Z19B                    ESP32-S3
  -------                    --------
  VIN  ───────────────────── 5V
  GND  ───────────────────── GND
  TX   ───────────────────── GPIO 16 (RX)
  RX   ───────────────────── GPIO 15 (TX)
```

| MH-Z19B-pin | ESP32-S3 | Opmerking |
|-------------|----------|-----------|
| VIN | 5V | |
| GND | GND | |
| TX | GPIO 16 (RX) | UART0, 9600 baud |
| RX | GPIO 15 (TX) | UART0, 9600 baud |

De MH-Z19B gebruikt UART0. Zet daarom in de Arduino IDE **USB CDC On Boot**
op **Enabled**, zodat de seriële monitor via USB loopt en UART0 vrij is.

> Let op: in `docs/componenten/MH-Z19B-notities.md` staat RX op GPIO 17. De
> huidige firmware gebruikt GPIO 15, omdat GPIO 17 nu voor de DFPlayer dient.
> Volg dit schema.

## Aanwezigheidssensor HLK-LD2410 (UART2)

```text
  HLK-LD2410                 ESP32-S3
  ----------                 --------
  VCC  ───────────────────── 5V
  GND  ───────────────────── GND
  TX   ───────────────────── GPIO 1  (RX)
  RX   ───────────────────── GPIO 2  (TX)
  OUT  (niet aangesloten)
```

| LD2410-pin | ESP32-S3 | Opmerking |
|------------|----------|-----------|
| VCC | 5V | Voeding |
| GND | GND | |
| TX | GPIO 1 (RX) | UART2, 256000 baud |
| RX | GPIO 2 (TX) | UART2, 256000 baud |
| OUT | niet aangesloten | De firmware leest alles via UART |

## Lichtsensor (LDR-module met 3 pinnen)

De vaste weerstand zit al op de module, dus je hebt geen extra weerstand nodig.

```text
  LDR-module                 ESP32-S3
  ----------                 --------
  VCC  ───────────────────── 3V3
  GND  ───────────────────── GND
  S    ───────────────────── GPIO 7 (ADC)
```

| Modulepin | ESP32-S3 | Opmerking |
|-----------|----------|-----------|
| VCC | 3V3 | Niet op 5V: GPIO 7 verdraagt maximaal 3,3 V |
| GND | GND | |
| S (signaal) | GPIO 7 | Analoge uitgang, gelezen met `analogRead` |

## Audio: DFPlayer Mini (YX5200) en luidspreker (UART1)

```text
  DFPlayer Mini              ESP32-S3
  -------------              --------
  VCC  ───────────────────── 5V
  GND  ───────────────────── GND
  TX   ───────────────────── GPIO 18 (RX)
  RX   ───────────────────── GPIO 17 (TX)

  SPK1 ──┐
         ├── luidspreker 2 W / 8 Ω
  SPK2 ──┘
```

| DFPlayer-pin | Verbinding | Opmerking |
|--------------|------------|-----------|
| VCC | 5V | |
| GND | GND | |
| TX | GPIO 18 (RX) | UART1, 9600 baud |
| RX | GPIO 17 (TX) | UART1, 9600 baud |
| SPK1 / SPK2 | Luidspreker | Rechtstreeks op de DFPlayer, niet op een GPIO |

Steek een FAT32-SD-kaart met de MP3-bestanden in de DFPlayer (zie
[SD-kaart voor de DFPlayer](#4-sd-kaart-voor-de-dfplayer)).

## Drukknoppen (POWER, SET, UP)

De firmware zet de knoppen op `INPUT_PULLUP`. Sluit elke knop daarom aan
tussen de GPIO en GND. Een ingedrukte knop leest LOW. Externe weerstanden zijn
niet nodig.

```text
  GPIO 4 ──── [POWER] ──── GND
  GPIO 5 ──── [SET]   ──── GND
  GPIO 6 ──── [UP]    ──── GND
```

| Knop | ESP32-S3-pin | Andere kant | Functie |
|------|--------------|-------------|---------|
| POWER | GPIO 4 | GND | Kort: scherm aan/uit. Lang: power-off-modus (scherm en led uit) |
| SET | GPIO 5 | GND | Instellen en bevestigen |
| UP | GPIO 6 | GND | Waarde verhogen / navigeren |

## RGB-led

De firmware stuurt elk kanaal met PWM (`analogWrite`). Een hoge waarde is
"aan", dus de led is een **gemeenschappelijke kathode** (dit volgt uit de
code, controleer het bij jouw led).

```text
  GPIO 40 ──[220 Ω]── R ┐
  GPIO 41 ──[220 Ω]── G ├── RGB-led
  GPIO 42 ──[220 Ω]── B ┘
  GND ───────────────── gemeenschappelijke kathode
```

| Ledkanaal | ESP32-S3-pin | Aansluiting |
|-----------|--------------|-------------|
| Rood | GPIO 40 | Via een serieweerstand (bv. 220 Ω) |
| Groen | GPIO 41 | Via een serieweerstand (bv. 220 Ω) |
| Blauw | GPIO 42 | Via een serieweerstand (bv. 220 Ω) |
| Gemeenschappelijke kathode | GND | |

---

# Uitleg sensoren

## Aanwezigheidssensor (HLK-LD2410)

### Wat is het?

De HLK-LD2410 is een 24 GHz-radarsensor. Hij zendt radiogolven uit en meet de
weerkaatsing. Zo ziet hij of er iemand in de kamer is, ook in het donker en
door dunne materialen heen (bv. een behuizing). Een gewone PIR-sensor ziet
alleen warmte die beweegt; de radar is gevoeliger en ziet ook kleine
bewegingen zoals ademhalen.

### Aansluiting

| LD2410-pin | ESP32-S3 | Opmerking |
|------------|----------|-----------|
| VCC | 5V | Voeding van de module |
| GND | GND | |
| TX | GPIO 1 (RX) | Radardata naar de ESP32 |
| RX | GPIO 2 (TX) | Commando's naar de radar |
| OUT | niet aangesloten | De firmware leest alles via UART, niet via deze pin |

De signalen op TX/RX zijn 3,3 V, dus geschikt voor de ESP32-S3.

### Hoe de code hem gebruikt

- **Start (`initSensors()` in `sensors.cpp`)**: `radarSerial` (UART2) start
  op 256000 baud met RX = GPIO 1 en TX = GPIO 2. De bibliotheek `ld2410`
  (ncmreynolds) maakt verbinding. Lukt dat, dan meldt de seriële monitor
  `LD2410 OK`; anders `LD2410 NIET GEVONDEN` en werkt de klok verder zonder
  radar.
- **Elke loop (`updatePresence()`)**: `radar.read()` leest de nieuwste
  radardata. `sensorData.presence` wordt `true` als
  `radar.movingTargetDetected()` een bewegend doel ziet.
- **Time-out (`smart-air-clock.ino`)**: bij elke detectie, en ook bij elke
  knopdruk, wordt `lastPresenceTime` bijgewerkt. Ziet de radar 60 seconden
  (`NO_PRESENCE_TIMEOUT_MS`) niemand, dan gaan het OLED-scherm en de RGB-led
  uit om stroom te besparen en de kamer donker te houden. Komt er iemand
  binnen, dan gaan ze vanzelf weer aan.
- **Uitzonderingen**: tijdens een afgaand alarm knippert de led toch rood,
  en in het menu blijft het scherm aan. Is er geen radar gevonden, dan
  beschouwt de klok de kamer altijd als "bezet", zodat het scherm niet
  voorgoed uitgaat.
- **Upload**: de waarde gaat als `presence=1` of `presence=0` mee naar
  `save_data.php` en wordt in de kolom `presence` van de database opgeslagen.
  Het dashboard toont "Aanwezig" of "Afwezig".

> Opmerking: de code kijkt alleen naar *bewegende* doelen. Iemand die heel
> stil ligt te slapen, kan na een tijd als afwezig gelden. Wil je dat niet,
> dan kan `radar.presenceDetected()` gebruikt worden (bewegend óf stilstaand).

## Lichtsensor (LDR)

### Wat is het?

Een LDR (Light Dependent Resistor) is een weerstand waarvan de waarde daalt
als er meer licht op valt. Op de module vormt hij samen met een vaste
weerstand een spanningsdeler. De spanning op de S-pin verandert met het licht,
en de ESP32-S3 meet die spanning met zijn ADC.

### Aansluiting

Zie het schema bij [Aansluitschema](#aansluitschema):
VCC naar 3V3, GND naar GND en S naar GPIO 7. De ADC-waarde hangt af van
hoe de module is gebouwd:

| Situatie | Typische ADC-waarde (afhankelijk van de module) |
|----------|--------------------------------------------------|
| Donker | Dicht bij 0 of dicht bij 4095 |
| Fel licht | Het omgekeerde |

Draai het schermgedrag om als je module de andere kant op werkt (zie hieronder).

GPIO 7 hoort bij ADC1 van de ESP32-S3. ADC1 blijft bruikbaar terwijl wifi
actief is (ADC2 niet).

### Hoe de code hem gebruikt

- **Start**: `pinMode(LIGHT_SENSOR_PIN, INPUT)` met `LIGHT_SENSOR_PIN = 7`.
- **Meten (`readLightLevel()` in `sensors.cpp`)**: de ADC wordt 10 keer na
  elkaar gelezen en het gemiddelde wordt teruggegeven. Dat dempt ruis. Het
  resultaat is een getal van 0 tot 4095 (12-bit ADC), geen lux.
- **Elke 5 seconden** (`SENSOR_INTERVAL_MS`) slaat `updateSensors()` de waarde
  op in `sensorData.light`.
- **Schermhelderheid (`smart-air-clock.ino`)**: elke seconde wordt de
  lichtwaarde omgezet naar een OLED-contrast:
  `map(light, 0, 4095, 20, 255)`. In een donkere kamer is het scherm dus
  gedimd (contrast 20), bij fel licht helder (255). `setDisplayContrast()` in
  `display.cpp` stuurt dit naar de SSD1306.
- **Weergave**: het OLED-scherm toont de waarde als `L:<waarde>`.
- **Upload**: de waarde gaat als `light` mee naar `save_data.php`. De server
  aanvaardt alleen 0 tot 4095. Het dashboard toont ze als "Lichtniveau" en
  de historiekpagina als grafiek.

> Werkt het omgekeerd (scherm fel in het donker)? Dan geeft jouw module een
> hoge waarde bij weinig licht. Draai dan de mapping om in
> `smart-air-clock.ino`: `map(light, 0, 4095, 255, 20)`.

---

# RGB-statusindicatie

| Kleur | Betekenis |
|---------|------------|
| Groen | Goede luchtkwaliteit |
| Geel | Matige luchtkwaliteit |
| Rood | Slechte luchtkwaliteit |

## CO₂-niveaus (standaardwaarden)

| CO₂-concentratie | Kleur | Betekenis |
|------------------|-------|-----------|
| Minder dan 800 ppm | Groen | Goede luchtkwaliteit |
| 800 tot minder dan 1200 ppm | Geel | Matige luchtkwaliteit |
| 1200 ppm of hoger | Rood | Slechte luchtkwaliteit |

De grenswaarden zijn standaard 800 en 1200 ppm en kunnen via de configuratie
worden aangepast.

---

# Behuizing

De behuizing is ontworpen in Fusion 360 en wordt 3D-geprint. De printbestanden
staan in `case/`:

| Bestand | Onderdeel |
|---------|-----------|
| `klok onderkant.stl` | Onderbak met het batterijvak |
| `klok dak.stl` | Deksel (dak) |
| `mount hole pin.stl` | Pinnen voor de standoffs |
| `smart air clock.3mf` | Printproject met alle onderdelen |

## Buitenaanzicht

![Gesloten behuizing met deksel](docs/behuizing/behuizing-gesloten.png)

| Maat | Waarde |
|------|--------|
| Hoofdbak, breedte | 95,3 mm |
| Hoofdbak, hoogte zonder deksel | 50 mm |
| Totale hoogte met deksel | 90 mm |
| Batterijvak, breedte | 29,5 mm |
| Batterijvak, hoogte | 60 mm |
| Wanddikte | 2,4 mm |

- **Links**: de hoofdbak met het deksel erop. Hierin zitten de pcb, de ESP32-S3
  en de sensoren.
- **Rechts**: het lagere batterijvak, apart naast de hoofdbak.
- **Sleuf bovenop het deksel**: voor de lichtsensor (LDR), zodat die het
  omgevingslicht van boven meet.
- **Bovenste sleuf aan de voorkant (in het deksel)**: voor het OLED-scherm.
- **Onderste sleuf aan de voorkant (in de bak)**: voor de aanwezigheidssensor
  (HLK-LD2410).
- **Zijwand**: verticale ventilatiesleuven (2,4 mm breed), zodat de sensoren
  de kamerlucht meten en de warmte van de ESP32 weg kan.
- **Deksel**: wordt met 6 magneten (10 × 3 mm) op de bak gehouden. Er zijn
  geen schroeven nodig om de behuizing te openen.

## Binnenkant

![Open behuizing van boven met standoffs en ventilatiesleuven](docs/behuizing/behuizing-open.png)

- **Standoffs**: de pcb en de batterijmodule rusten op standoffs. Geprinte
  pinnen (`mount hole pin.stl`) gaan door de montagegaten en houden ze op hun
  plaats.
- **Ventilatiesleuven**: in de zijwanden, ver van de warmste onderdelen.
- **Magneetgaten**: de ronde gaten in de blokken langs de bovenrand houden de
  magneten van het deksel vast.
- **Kleine ovale opening (links)**: om de batterij te laden.
- **Grote ovale opening (rechts)**: voor de USB-poort van de ESP32-S3
  (programmeren en seriële monitor) zonder de behuizing te openen.

---

# Dashboard

Het dashboard toont:

- Actuele temperatuur, luchtvochtigheid, luchtdruk en CO₂-waarde, met trendpijl (↑ ↓ →) ten opzichte van 30 minuten eerder
- Lichtniveau en aanwezigheid
- Buitentemperatuur van Hasselt via de externe API Open-Meteo
- Waarschuwing bij een snelle CO₂-stijging (meer dan 300 ppm in 10 minuten)
- Luchtkwaliteitsstatus op basis van de instelbare CO₂-grenzen
- Laatste meetmoment
- Online/offline-status van de ESP32

De historiekpagina toont per sensor een grafiek (Chart.js 4.4.7) met een
periode naar keuze (uur, dag, week, maand of eigen datums). De CO₂-grafiek
toont de alarmgrenzen als stippellijnen.

# Installatie

## 1. Database (PostgreSQL)

Maak een PostgreSQL-database aan (bv. op Render) en voer eenmalig het schema uit:

```bash
psql "<connectiestring>" -f software/php/schema.sql
```

Bestaat de database al, dan kan je het script ook uitvoeren: bestaande tabellen
blijven ongewijzigd, alleen de index op `measurements.timestamp` wordt
toegevoegd (dat maakt het dashboard en de historiek sneller).

## 2. Backend en dashboard (Docker op Render)

1. Maak op Render een **Web Service** van deze repository; Render gebruikt de `Dockerfile`.
2. Stel deze omgevingsvariabelen in:

| Variabele | Inhoud |
|-----------|--------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Gegevens van de PostgreSQL-database |
| `ESP_API_KEY` | Willekeurige sleutel van minstens 32 tekens (bv. `openssl rand -hex 24`) |
| `user`, `passcode` | Login voor de admin |
| `viewer_user`, `viewer_passcode` | Optioneel: login met alleen leesrechten |
| `SETTINGS_FILE` | Optioneel: bv. `/var/data/settings.json` op een Render Persistent Disk |

Lokaal testen kan ook:

```bash
docker build -t smart-air-clock .
docker run -p 8080:80 --env-file .env smart-air-clock
```

Meer details over de API staan in `software/php/ESP32_API.md`.

## 3. Firmware (ESP32-S3)

1. Installeer de Arduino IDE en het board-pakket **esp32** van Espressif.
2. Kies het board **ESP32S3 Dev Module** en zet **USB CDC On Boot** op **Enabled**.
3. Installeer via de Library Manager:
   - WiFiManager (tzapu)
   - ArduinoJson
   - Adafruit AHTX0, Adafruit BMP280, Adafruit SSD1306, Adafruit GFX
   - DFRobotDFPlayerMini
   - ld2410 (ncmreynolds)
   - de MH-Z19-bibliotheek met `MHZ19.h` en `MHZ19_ESP32.h` (dezelfde als in `software/MHZ19_ESP32_UART`)
4. Kopieer `software/smart-air-clock/secrets.example.h` naar `secrets.h` en vul
   `API_BASE_URL` en `API_KEY` in (dezelfde sleutel als `ESP_API_KEY`).
   `secrets.h` staat in `.gitignore` en komt niet op GitHub.
5. Open `software/smart-air-clock/smart-air-clock.ino` en upload.
6. Eerste start: verbind met het wifi-netwerk **SmartAirClock** en kies je
   eigen wifi in het portaal. Zonder wifi werkt de klok lokaal verder en
   worden metingen gebufferd.

## 4. SD-kaart voor de DFPlayer

Kopieer de MP3-bestanden uit `songs/` op een FAT32-SD-kaart. De DFPlayer
nummert tracks in de volgorde waarin ze gekopieerd zijn; de koppeling tussen
alarmgeluid en tracknummer staat in `software/smart-air-clock/alarm.cpp`
(`sounds[]`).

## CI

Een GitHub Action (`.github/workflows/ci.yml`) controleert bij elke push de
syntax van alle PHP- en JavaScript-bestanden.

## Gebruikersrollen

Inloggen gebeurt via Render-omgevingsvariabelen:

| Variabelen | Rol | Rechten |
|------------|-----|---------|
| `user`, `passcode` | admin | Alles bekijken en wijzigen |
| `viewer_user`, `viewer_passcode` (optioneel) | viewer | Alleen bekijken; wijzigen geeft HTTP 403 |

---

# Auteur

**Ties Berghs**

IoT Project 2026

PXL Hogeschool
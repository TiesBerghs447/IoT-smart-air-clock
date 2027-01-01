# Smart Air Clock

Een slimme IoT-klok die de luchtkwaliteit van een slaapkamer monitort en gebruikers helpt een gezondere slaapomgeving te creëren.

---

# Inhoud

- [Probleemstelling](#probleemstelling)
- [Functionaliteiten](#functionaliteiten)
- [Hardware](#hardware)
- [Technologiekeuzes](#technologiekeuzes)
- [Systeemarchitectuur](#systeemarchitectuur)
  - [Blokschema](#blokschema)
- [Aansluitschema](#aansluitschema)
- [Uitleg sensoren](#uitleg-sensoren)
  - [Aanwezigheidssensor (HLK-LD2410)](#aanwezigheidssensor-hlk-ld2410)
  - [Lichtsensor (LDR)](#lichtsensor-ldr)
- [RGB-statusindicatie](#rgb-statusindicatie)
- [Behuizing](#behuizing)
- [Dashboard](#dashboard)
- [Gebruiksaanwijzing](#gebruiksaanwijzing)
- [Installatie](#installatie)
- [Nice-to-haves](#nice-to-haves)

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

# Technologiekeuzes

Per onderdeel: wat er gekozen is en waarom.

| Onderdeel | Keuze | Waarom |
|-----------|-------|--------|
| Edge device | ESP32-S3 | Wifi zit ingebouwd, dus geen extra module. Hij heeft drie hardware-UART's, precies genoeg voor de MH-Z19B, de DFPlayer en de LD2410-radar. ADC1 blijft bruikbaar terwijl wifi actief is (nodig voor de lichtsensor). Goedkoop en te programmeren in de Arduino IDE. |
| CO₂-sensor | MH-Z19B | Meet CO₂ echt via NDIR (infrarood). Goedkope gassensoren (bv. CCS811, SGP30) schatten alleen een "eCO₂" uit andere gassen. CO₂ is de belangrijkste waarde voor de slaapkamer, dus een echte meting is nodig. Bereik tot 5000 ppm. |
| Temperatuur en vochtigheid | AHT20 | Nauwkeurig genoeg voor een kamer (±0,3 °C, ±2 %RV), werkt op 3,3 V en zit op dezelfde I²C-bus als het scherm. |
| Luchtdruk | BMP280 | Ook I²C op dezelfde bus. Vaak samen met de AHT20 op één module, dus geen extra bedrading. |
| Aanwezigheid | HLK-LD2410 (24 GHz-radar) | Ziet ook kleine bewegingen (bv. iemand die in bed ligt) en werkt in het donker en door de behuizing heen. Een PIR-sensor ziet alleen bewegende warmte en heeft een opening in de behuizing nodig. |
| Licht | LDR-module | Eenvoudig en goedkoop. Er is geen exacte lux-waarde nodig: alleen "donker of licht" om de schermhelderheid te regelen. |
| Scherm | OLED SSD1306 (I²C) | Geen achtergrondverlichting, dus zwart blijft echt zwart in een donkere slaapkamer. Het contrast is regelbaar en er zijn maar twee draden nodig (I²C). |
| Geluid | DFPlayer Mini + luidspreker | Speelt MP3's van een SD-kaart en stuurt de luidspreker zelf aan. De ESP32 hoeft alleen een tracknummer te sturen via UART, zodat geluid de rest van de code niet vertraagt. |
| Statusled | RGB-led (PWM) | De luchtkwaliteit is in één oogopslag te zien (groen, geel, rood), ook als het scherm uit staat. |
| Wifi-instellingen | WiFiManager | Wifi-naam en wachtwoord staan niet in de code. De gebruiker kiest zijn netwerk via het portaal **SmartAirClock**. |
| Communicatie | HTTPS (REST) met API-sleutel | De ESP32 stuurt elke 30 s één meting en haalt instellingen op: een eenvoudig vraag-en-antwoordpatroon. HTTPS gebruikt poort 443, die op elk netwerk openstaat, en de webserver doet de versleuteling. Een MQTT-broker zou een extra dienst zijn om te hosten en te beveiligen, zonder voordeel bij één toestel. |
| Backend | PHP 8.2 met Apache, in Docker | Eén container bevat zowel de API als het dashboard. Docker maakt het lokaal en online identiek. |
| Hosting | Render | Gratis webservice met HTTPS, een beheerde PostgreSQL-database en automatisch opnieuw uitrollen bij elke push naar GitHub. Het eerste plan (InfinityFree) blokkeert verzoeken die niet uit een browser komen met een JavaScript-controle, waardoor de ESP32 er niet naar kon posten. |
| Database | PostgreSQL | Wordt door Render beheerd aangeboden. Tijdzones (de database staat op `Europe/Brussels`, metingen worden als lokale tijd bewaard) en tijdvensters (`INTERVAL '30 minutes'`) zijn ingebouwd, wat de trend- en historiekquery's eenvoudig maakt. |
| Grafieken | Chart.js | Lichte bibliotheek zonder bouwstap: één script-tag volstaat. Ondersteunt tijdassen en lijnen voor de alarmgrenzen. |

---

# Systeemarchitectuur

## Blokschema

GitHub tekent dit schema automatisch. Dezelfde tekening staat als afbeelding in
`docs/blokschema.png`; de oudere draw.io-versie staat in `docs/blokdiagramIoT.drawio`.

```mermaid
flowchart LR
    subgraph Sensoren
        AHT[AHT20<br/>temperatuur + vochtigheid]
        BMP[BMP280<br/>luchtdruk]
        CO2[MH-Z19B<br/>CO₂]
        RAD[HLK-LD2410<br/>radar aanwezigheid]
        LDR[LDR-module<br/>licht]
        KNOP[Drukknoppen<br/>POWER / SET / UP]
    end

    subgraph Actuatoren
        OLED[OLED SSD1306<br/>tijd + meetwaarden]
        LED[RGB-led<br/>CO₂-status]
        MP3[DFPlayer Mini] --> SPK[Luidspreker 2 W]
    end

    ESP[ESP32-S3<br/>edge device<br/>+ offline buffer]

    AHT -- I²C --> ESP
    BMP -- I²C --> ESP
    CO2 -- UART0 --> ESP
    RAD -- UART2 --> ESP
    LDR -- ADC --> ESP
    KNOP -- GPIO --> ESP
    ESP -- I²C --> OLED
    ESP -- PWM --> LED
    ESP -- UART1 --> MP3

    subgraph Render [Render - Docker]
        API[PHP API<br/>save_data.php<br/>get_device_config.php<br/>get_commando.php]
        DB[(PostgreSQL)]
        WEB[Dashboard<br/>HTML, JS, Chart.js]
    end

    ESP -- "HTTPS POST metingen<br/>(API-sleutel)" --> API
    API -- "HTTPS: instellingen,<br/>alarmen, led-commando" --> ESP
    API --> DB
    DB --> WEB
    WEB -- "instellingen en<br/>led-commando" --> API
    METEO[Open-Meteo API<br/>buitentemperatuur] --> WEB
    USER([Gebruiker<br/>browser, login]) --> WEB
```

## Gegevensstroom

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

## De afgewerkte klok

![De afgewerkte Smart Air Clock: OLED-scherm, RGB-led, luidspreker, lichtsensor en drie knoppen](docs/pcb/foto-klok.jpg)

## Buitenaanzicht

![Behuizing, vooraanzicht met deksel](docs/behuizing/behuizing-voorkant.png)

![Behuizing, achteraanzicht met de openingen voor batterij en USB](docs/behuizing/behuizing-achterkant.png)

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
- **Sleuf aan de voorkant (in de bak)**: voor de aanwezigheidssensor
  (HLK-LD2410).
- **Sleuf aan de voorkant (in het deksel)**: voor het OLED-scherm.
- **Rechthoekig gat bovenop het deksel**: voor de lichtsensor (LDR).
- **Klein rond gat bovenop het deksel**: voor de RGB-led.
- **Drie ronde gaten bovenop het deksel**: voor de drukknoppen (POWER, SET
  en UP).
- **Groot rond gat bovenop het deksel**: een vakje voor de luidspreker.
- **Zijwand**: verticale ventilatiesleuven (2,4 mm breed), zodat de sensoren
  de kamerlucht meten en de warmte van de ESP32 weg kan.
- **Deksel**: wordt met 6 magneten (10 × 3 mm) op de bak gehouden. Er zijn
  geen schroeven nodig om de behuizing te openen.

## Binnenkant

![Open behuizing van boven met standoffs en ventilatiesleuven](docs/behuizing/behuizing-binnenkant.png)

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

# Gebruiksaanwijzing

## Eerste keer opstarten

1. Steek de klok in (USB-C van de ESP32-S3) of laad de batterij op.
2. Het scherm toont kort opstartmeldingen. Daarna verschijnen de tijd en de meetwaarden.
3. Kent de klok nog geen wifi, dan maakt hij zelf het wifi-netwerk **SmartAirClock**.
   Verbind met je gsm of laptop met dat netwerk. Er opent een portaal (of surf naar
   `192.168.4.1`): kies je eigen wifi en vul het wachtwoord in. De klok onthoudt dit.
   Het portaal blijft 2 minuten open; daarna werkt de klok zonder wifi verder.
4. Zonder wifi werkt de klok lokaal verder (tijd, metingen, wekker). Metingen worden
   bewaard en later automatisch doorgestuurd zodra er weer wifi is.

## Het scherm en de led

- Het scherm toont de tijd, CO₂ (ppm), temperatuur (°C), vochtigheid (%), luchtdruk (hPa) en
  het lichtniveau (`L:`).
- De led toont de luchtkwaliteit: **groen** = goed, **geel** = matig (verluchten is aan te raden),
  **rood** = slecht (verlucht nu). De grenzen stel je in op het dashboard.
- Ziet de radar een minuut lang niemand, dan gaan scherm en led uit. Ze gaan vanzelf terug aan
  als iemand binnenkomt of op een knop drukt.
- De helderheid van het scherm past zich aan het licht in de kamer aan.

## Knoppen

| Knop | Kort drukken | Lang drukken |
|------|--------------|--------------|
| **POWER** | Scherm aan/uit. In een menu: terug. | 2 s: uit-modus (scherm, led en wekker uit). Kort drukken zet hem weer aan. |
| **SET** | In een menu: bevestigen / volgende stap. Bij een afgaand alarm: alarm stoppen. | 1 s: wekkermenu openen. |
| **UP** | In een menu: volgende / waarde verhogen (ingedrukt houden = snel optellen). Bij een afgaand alarm: snooze (5 min). | — |

## Wekker instellen op de klok

Er kunnen maximaal **5 wekkers** ingesteld worden.

1. Houd **SET** 1 seconde ingedrukt: de lijst met wekkers verschijnt.
2. Kies met **UP** een wekker, of **+ NIEUW** om er een toe te voegen. Druk **SET**.
3. Stel het **uur** in met **UP** en druk **SET**.
4. Stel de **minuten** in met **UP** en druk **SET**.
5. Zet de wekker **aan of uit** met **UP** en druk **SET**.
6. Kies het **geluid** met **UP** (WakeUp, Rick, Star, Vogels, Piano) en druk **SET** om op te slaan.
   De wekker wordt meteen naar de website gestuurd.
7. Druk **POWER** om de lijst te sluiten.

**Wekker verwijderen:** open de lijst, kies de wekker met **UP**, houd **POWER** 2 s ingedrukt en
bevestig met **UP** (of annuleer met **POWER**).

**Als de wekker afgaat:** **SET** = stoppen, **UP** = snooze van 5 minuten. Na 10 minuten stopt hij vanzelf.

## CO₂-noodalarm

Stijgt de CO₂ boven **4000 ppm**, dan speelt de klok een alarmgeluid, ook in de uit-modus of als
het geluid uitgeschakeld is. Verlucht de kamer meteen. Druk **SET** om het geluid te stoppen. Het
alarm wordt opnieuw actief zodra de CO₂ eerst onder 3000 ppm gezakt is.

## De website (dashboard)

Surf naar het adres van de server op Render en log in.

| Pagina | Wat je er doet |
|--------|----------------|
| **Dashboard** | Actuele CO₂, temperatuur, vochtigheid, luchtdruk, licht en aanwezigheid, met trendpijlen, een grafiek van de afgelopen 24 uur, de buitentemperatuur en of de klok online is. Bij een snelle CO₂-stijging verschijnt een waarschuwing. |
| **Historiek** | Grafieken per sensor over een uur, dag, week, maand of eigen datums. |
| **Alarmen** | Wekkers toevoegen, wijzigen, aan/uit zetten en verwijderen. De klok neemt dit automatisch over. |
| **Instellingen** | CO₂-grenzen voor de ledkleuren, upload- en verversingstijd, geluid aan/uit en volume, een geluid testen, en de led op afstand een eigen kleur geven (remote mode). |

Met een **viewer**-account kan je alles bekijken, maar niets wijzigen.

## Problemen oplossen

| Probleem | Oplossing |
|----------|-----------|
| Dashboard zegt "Offline" | Controleer of de klok stroom heeft en wifi ziet. Nieuwe wifi? Herstart de klok: vindt hij de oude wifi niet, dan opent het portaal **SmartAirClock** 2 minuten (zie "Eerste keer opstarten"). |
| Scherm blijft uit | Druk kort op **POWER**. Staat de klok in de uit-modus, dan zet dezelfde knop hem terug aan. |
| Geen geluid | Controleer of "Audio actief" aan staat bij Instellingen en of de SD-kaart in de DFPlayer zit. |
| Verkeerd wekkergeluid | De tracknummers hangen af van de kopieervolgorde op de SD-kaart (zie Installatie, stap 4). |
| Scherm toont een sensorfout en herstart | Controleer of de kabels van de I²C-sensoren goed vastzitten. |

---

# Installatie

## 1. Database (PostgreSQL)

Maak een PostgreSQL-database aan (bv. op Render) en voer eenmalig het schema uit:

```bash
psql "<connectiestring>" -f software/php/schema.sql
```

Bestaat de database al, dan kan je het script ook uitvoeren: bestaande tabellen
blijven ongewijzigd en ontbrekende tabellen (bv. `users`) en de index worden
toegevoegd. Maak daarna de gebruikers aan (zie [Gebruikersrollen](#gebruikersrollen)).

## 2. Backend en dashboard (Docker op Render)

1. Maak op Render een **Web Service** van deze repository; Render gebruikt de `Dockerfile`.
2. Stel deze omgevingsvariabelen in:

| Variabele | Inhoud |
|-----------|--------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Gegevens van de PostgreSQL-database |
| `ESP_API_KEY` | Willekeurige sleutel van minstens 32 tekens (bv. `openssl rand -hex 24`) |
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
   Seriële debugberichten zet je aan of uit met `#define SERIAL_DEBUG 1` (aan) of `0` (uit)
   in `software/smart-air-clock/debug.h`. Uit = geen `Serial.begin()` en geen prints.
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

Er is geen openbare registratie: alleen een admin kan nieuwe gebruikers
toevoegen, op de accountpagina (`account.php`) onder **Gebruiker toevoegen**,
met rol viewer of admin. Zo kan niemand anders zomaar de metingen zien.

Gebruikers staan in de tabel `users` van de database. De eerste admin maak je met SQL; het
wachtwoord wordt met bcrypt gehasht door `pgcrypto` (dat werkt met PHP
`password_verify()`):

```sql
INSERT INTO users (username, password_hash, role)
VALUES ('admin',  crypt('kies-een-sterk-wachtwoord', gen_salt('bf')), 'admin'),
       ('viewer', crypt('nog-een-wachtwoord',        gen_salt('bf')), 'viewer');
```

| Rol | Rechten |
|-----|---------|
| admin | Alles bekijken en wijzigen |
| viewer | Alleen bekijken; wijzigen geeft HTTP 403 |

Na 5 foute logins wordt een account 15 minuten geblokkeerd. Elke gebruiker kan
zijn wachtwoord wijzigen op de accountpagina (`account.php`).

---

# Nice-to-haves

Per nice-to-have: wat het doet, waar het in de code staat en hoe het in de demo
getoond wordt. Bestanden zijn relatief tegenover de root van deze repository.

## 1. Meerdere soorten sensoren

De klok combineert vijf soorten sensoren: CO₂ (MH-Z19B, NDIR), temperatuur en
vochtigheid (AHT20), luchtdruk (BMP280), aanwezigheid (HLK-LD2410-radar) en licht
(LDR). Ze gebruiken drie verschillende bussen: I²C, UART en de ADC.

- Code: `software/smart-air-clock/sensors.cpp` (`initSensors()`, `updateSensors()`, `updatePresence()`)
- Demo: het dashboard toont alle waarden. Adem op de CO₂-sensor: de waarde stijgt en de led kleurt.

## 2. Bidirectionele communicatie

De ESP32 stuurt niet alleen metingen naar de server, hij haalt ook instellingen
op: CO₂-grenzen, upload-interval, geluid en volume, de wekkers en een led-commando.
Wekkers die op de klok gemaakt of gewist worden, gaan terug naar de server.

- Code: `software/smart-air-clock/api.cpp` (`downloadLedState()`, `get_device_config.php` ophalen, wekkers synchroniseren),
  `software/php/settings/get_device_config.php`, `software/php/data/get_commando.php`, `software/php/data/set_commando.php`
- Demo: zet op de pagina **Instellingen** de led op een eigen kleur (remote mode) of maak een wekker op de
  pagina **Alarmen**. De klok neemt het over bij de volgende synchronisatie.

## 3. Offline data bufferen en later synchroniseren

Lukt een upload niet (geen wifi of server onbereikbaar), dan bewaart de ESP32 de
meting met het echte meettijdstip. Zodra er weer verbinding is, stuurt hij elke
2 seconden de oudste gebufferde meting door. De server zet ze op het juiste
tijdstip in de database (`timestamp` mag tot 7 dagen oud zijn).

- Code: `software/smart-air-clock/buffer.cpp` (ringbuffer van 240 metingen),
  `smart-air-clock.ino` (`uploadOrBuffer()`, `flushBuffer()`), `software/php/data/save_data.php` (veld `timestamp`)
- Beperkingen:
  - De buffer zit in het RAM: bij stroomverlies of herstart zijn de gebufferde metingen weg.
  - Bij 240 metingen en een upload elke 30 s is dat ongeveer 2 uur. Is de buffer vol, dan valt de oudste meting weg.
  - Zonder geldige tijd (nog geen NTP-synchronisatie na het opstarten) wordt er niet gebufferd.
- Demo: zet de wifi (of hotspot) enkele minuten uit. De seriële monitor toont `Gebufferd, wachtrij = N`.
  Zet de wifi weer aan: `Buffer verstuurd, nog N`. De historiekgrafiek heeft geen gat.

## 4. Automatisch herstellen na netwerk-, sensor- of serveruitval

- **Netwerk**: valt de wifi weg, dan probeert de klok elke 15 s opnieuw te verbinden, zonder herstart.
  Lukt wifi niet bij het opstarten, dan werkt de klok lokaal verder (`software/smart-air-clock/netwerk.cpp`).
- **Server**: elke HTTP-request heeft een timeout van 4 s, dus een trage server blokkeert de klok niet.
  Mislukte uploads gaan naar de offline buffer (`software/smart-air-clock/api.cpp`).
- **Sensoren**: wordt de AHT20 of BMP280 niet gevonden bij het opstarten, dan toont het scherm een
  melding en herstart de klok na 10 s (`sensorFatal()` in `sensors.cpp`). Een mislukte meting
  geeft geen foute waarde: de vorige geldige waarde blijft staan. Ontbreken de radar of het
  OLED-scherm, dan werkt de klok zonder verder.
- Demo: zet de wifi uit en weer aan. De klok verbindt zelf opnieuw en het dashboard springt terug naar "Online".

## 5. Watchdog en uitgebreide foutafhandeling

Een hardware-watchdog bewaakt de hoofdlus. Hangt `loop()` langer dan 30 s vast,
dan herstart de ESP32 automatisch. Lange netwerkacties resetten de watchdog
tussendoor, zodat een trage server geen onnodige herstart veroorzaakt.

- Code: `smart-air-clock.ino` (`startWatchdog()`, `WDT_TIMEOUT_S = 30`, `esp_task_wdt_reset()` in `loop()`),
  `software/smart-air-clock/api.cpp` (`esp_task_wdt_reset()` in `beginRequest()`)
- Foutafhandeling: ongeldige sensorwaarden worden genegeerd, de server controleert elk veld op bereik
  (`save_data.php`, HTTP 400) en geeft bij databasefouten een nette JSON-fout.
- Demo: de seriële monitor toont `Watchdog actief` bij het opstarten. Toon de code en leg uit wat er
  gebeurt als de lus vastloopt.

## 6. Gebruikersbeheer met verschillende rollen en rechten

Gebruikers staan in de tabel `users` met een rol **admin** of **viewer**.
Een admin mag alles wijzigen. Een viewer mag alles bekijken, maar elke
schrijfactie (POST) geeft HTTP 403. Wachtwoorden zijn met bcrypt gehasht, na
5 foute pogingen wordt een account 15 minuten geblokkeerd, en elke gebruiker
kan zijn eigen wachtwoord wijzigen. Alleen een admin kan nieuwe gebruikers
(viewer of admin) toevoegen op de accountpagina.

- Code: `software/php/login.php`, `software/php/settings/web_auth.php`, `software/php/account.php`,
  tabel `users` in `software/php/schema.sql`
- Demo: log in als viewer en probeer een instelling op te slaan: dat wordt geweigerd. Log in als admin: het lukt.

## 7. Containerisatie met Docker

De volledige backend (PHP 8.2, Apache, PostgreSQL-driver) draait in één
Docker-container. Render bouwt die automatisch uit de `Dockerfile`; lokaal werkt
het met dezelfde image.

- Code: `Dockerfile`
- Demo: toon de Render-dienst (type Docker) of start lokaal met `docker build` en `docker run` (zie Installatie).

## 8. Koppeling met een externe API

Het dashboard haalt de buitentemperatuur van Hasselt op bij Open-Meteo (gratis,
geen sleutel nodig). Zo zie je het verschil tussen binnen en buiten, handig om
te beslissen of verluchten zin heeft.

- Code: `software/php/script.js` (aanroep naar `api.open-meteo.com`)
- Demo: de kaart **Buiten** op het dashboard.

## 9. Geavanceerde dashboards met filtering, trends en alarmgrenzen

- **Filtering**: de historiek toont elke sensor over een uur, dag, week, maand of eigen datums
  (`software/php/data/history.php`, `software/php/history.js`).
- **Trends**: elke waarde krijgt een pijl ↑ ↓ → tegenover 30 minuten eerder (`software/php/data/latest.php`).
- **Alarmgrenzen**: de CO₂-grafiek toont de grenzen voor matig en slecht als stippellijnen. De
  grenzen zijn instelbaar op de pagina **Instellingen** en sturen ook de led op de klok.
- Demo: kies een andere periode in de historiek en wijs de stippellijnen en trendpijlen aan.

## 10. Historische meetwaarden weergeven

Alle metingen worden in PostgreSQL bewaard. De historiekpagina toont ze per
sensor als grafiek (Chart.js).

- Code: `software/php/history.php`, `software/php/history.js`, `software/php/data/history.php`
- Demo: open **Historiek** en toon een dag of week aan metingen.

## 11. Een verzorgde en functionele behuizing

Zelf ontworpen in Fusion 360 en 3D-geprint. Zie de sectie [Behuizing](#behuizing).

- Bestanden: `case/` (STL en 3MF), afbeeldingen in `docs/behuizing/`
- Demo: toon de klok in de behuizing: scherm, radar en lichtsensor zitten achter hun sleuf, het deksel zit vast met magneten.

## 12. Een zelfontworpen PCB

Een eigen printplaat, ontworpen in Altium, waarop de ESP32-S3, de DFPlayer, de
sensoren, de RGB-led en de connectoren samenkomen.

- Bestanden:
  - Altium-project: `PCB/SMART-AIR-CLOCK/` (`Sheet1.SchDoc` = schema, `PCB1.PcbDoc` = layout)
  - Gerbers voor productie: `PCB/gem/` en `PCB/upload/gerber.zip`
  - 3D-model: `PCB/PCB1.step`
  - Afbeeldingen: `docs/pcb/` (schema, layout en een foto van de gebouwde klok)
- Bekende fout in versie 1: de GND-pinnen van de DFPlayer zijn niet verbonden. Oplossing: een
  draadbrug van de DFPlayer-GND naar een GND-punt op de print.
- Demo: toon de gesoldeerde print in de behuizing en het schema in Altium.

**Schema**

![PCB-schema in Altium](docs/pcb/schema.png)

**Layout**

![PCB-layout in Altium](docs/pcb/layout.png)

**De gebouwde klok** (de print zit in de behuizing)

![De afgewerkte Smart Air Clock](docs/pcb/foto-klok.jpg)

## Reserves

Deze punten zitten ook in het project, voor het geval een van de twaalf hierboven niet aanvaard wordt:

- **Data-analyse / detectie van afwijkingen**: stijgt de CO₂ meer dan 300 ppm in 10 minuten,
  dan toont het dashboard een waarschuwing (`software/php/data/latest.php`).
- **Externe toegang op een veilige manier**: het dashboard is via internet bereikbaar, alleen
  via HTTPS en na login, met CSRF-bescherming op elk formulier (`software/php/settings/web_auth.php`).
- **CI/CD**: een GitHub Action controleert bij elke push de syntax van alle PHP- en
  JavaScript-bestanden (`.github/workflows/ci.yml`). Render rolt elke push naar `main`
  automatisch uit (Auto-Deploy).
- **Correct beheer van secrets**: geen sleutels of wachtwoorden in de code. De API-sleutel en de
  databasegegevens staan in Render-omgevingsvariabelen, `secrets.h` staat in `.gitignore`, en
  wachtwoorden zijn gehasht.

---

# Auteur

**Ties Berghs**

IoT Project 2026

PXL Hogeschool
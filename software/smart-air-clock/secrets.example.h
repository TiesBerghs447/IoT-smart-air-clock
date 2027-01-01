// Kopieer dit bestand naar "secrets.h" en vul je eigen waarden in.
// secrets.h staat in .gitignore en komt dus NIET op GitHub.
#ifndef SECRETS_H
#define SECRETS_H

// Basis-URL van de backend (zonder slash op het einde)
#define API_BASE_URL "https://jouw-app.onrender.com"

// Moet exact gelijk zijn aan de Render-omgevingsvariabele ESP_API_KEY
// (minstens 32 willekeurige tekens, bv. `openssl rand -hex 24`).
#define API_KEY "vervang-door-een-lange-willekeurige-sleutel"

// Wachtwoord om firmware via wifi te uploaden (Arduino IDE vraagt erom).
// Laat je deze regel weg, dan staat uploaden via wifi uit.
#define OTA_PASSWORD "kies-een-sterk-wachtwoord"

#endif

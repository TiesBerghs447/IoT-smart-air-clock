<?php

/*
 * Geeft het laatst opgeslagen LED-commando terug als JSON; levert CO2-modus
 * met zwart als standaard wanneer er nog geen commando is opgeslagen.
 */
header('Content-Type: application/json; charset=utf-8');

// De ESP32 stuurt een API-sleutel mee; de instellingenpagina gebruikt de
// login-sessie. Vroeger was alleen de sleutel toegestaan, waardoor de
// kleurkiezer op de instellingenpagina altijd "HTTP 401" gaf.
if (isset($_SERVER['HTTP_X_API_KEY'])) {
    require_once __DIR__ . '/../settings/device_auth.php';
    require_device_api_key();
} else {
    require_once __DIR__ . '/../settings/web_auth.php';
    web_auth_require(true);
}

$file = __DIR__ . '/command.json';

if (!file_exists($file))
{
    echo json_encode([
    'led_mode' => 'co2',
    'red' => 0,
    'green' => 0,
    'blue' => 0
    ]);
    exit;
}

echo file_get_contents($file);

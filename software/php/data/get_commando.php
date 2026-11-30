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

$command = is_file($file) ? json_decode(file_get_contents($file), true) : null;

if (!is_array($command))
{
    $command = ['led_mode' => 'co2', 'red' => 0, 'green' => 0, 'blue' => 0];
}

$audioFile = __DIR__ . '/audio.json';
$audio = is_file($audioFile) ? json_decode(file_get_contents($audioFile), true) : null;
$command['audio'] = is_array($audio)
    ? $audio
    : ['action' => 'stop', 'sound_id' => 0, 'seq' => 0];

echo json_encode($command);

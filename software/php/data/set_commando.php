<?php

/*
 * Slaat een LED-commando (modus en RGB-kanalen) als JSON op voor de ESP.
 * Dit command.json-bestand staat los van de algemene instellingen/config.json.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../settings/web_auth.php';
web_auth_require(true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Alleen POST is toegestaan']);
    exit;
}

if (!web_auth_validate_csrf())
{
    http_response_code(400);
    echo json_encode(['error' => 'De sessie is verlopen. Vernieuw de pagina en probeer opnieuw.']);
    exit;
}

$ledMode = $_POST['led_mode'] ?? 'co2';

if (
    $ledMode !== 'co2' &&
    $ledMode !== 'remote'
)
{
    $ledMode = 'co2';
}

$red   = max(0, min(255, (int)($_POST['red'] ?? 0)));
$green = max(0, min(255, (int)($_POST['green'] ?? 0)));
$blue  = max(0, min(255, (int)($_POST['blue'] ?? 0)));

$data = [
    'led_mode' => $ledMode,
    'red' => $red,
    'green' => $green,
    'blue' => $blue
];

$writeWarning = null;
set_error_handler(
    static function ($severity, $message) use (&$writeWarning) {
        $writeWarning = $message;
        return true;
    }
);

$bytesWritten = file_put_contents(
    __DIR__ . '/command.json',
    json_encode(
        $data,
        JSON_PRETTY_PRINT
    ),
    LOCK_EX
);
restore_error_handler();

if ($bytesWritten === false)
{
    if ($writeWarning !== null) {
        error_log('Commando opslaan mislukt: ' . $writeWarning);
    }

    http_response_code(500);
    echo json_encode(['error' => 'Commando kon niet worden opgeslagen; controleer de schrijfrechten van de data-map']);
    exit;
}

echo json_encode([
    'status' => 'ok'
]);
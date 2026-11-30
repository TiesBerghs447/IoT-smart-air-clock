<?php

/*
 * Slaat een afspeel- of stopopdracht voor de DFPlayer op (audio.json).
 * De ESP haalt die op via get_commando.php; "seq" telt op zodat dezelfde
 * opdracht twee keer na elkaar ook twee keer wordt uitgevoerd.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../settings/web_auth.php';
web_auth_require_admin();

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

// Zelfde ids als alarm_sound_options() in alarms.php.
$allowedSounds = [1, 2, 4, 5, 7];
$action = $_POST['action'] ?? '';
$soundId = (int)($_POST['sound_id'] ?? 0);

if ($action !== 'play' && $action !== 'stop')
{
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldige actie']);
    exit;
}

if ($action === 'play' && !in_array($soundId, $allowedSounds, true))
{
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldig geluid']);
    exit;
}

$file = __DIR__ . '/audio.json';
$previous = is_file($file) ? json_decode(file_get_contents($file), true) : null;
$seq = (int)($previous['seq'] ?? 0) + 1;

$bytesWritten = @file_put_contents(
    $file,
    json_encode(['action' => $action, 'sound_id' => $soundId, 'seq' => $seq]),
    LOCK_EX
);

if ($bytesWritten === false)
{
    http_response_code(500);
    echo json_encode(['error' => 'Opdracht kon niet worden opgeslagen; controleer de schrijfrechten van de data-map']);
    exit;
}

echo json_encode(['status' => 'ok']);

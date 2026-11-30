<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/device_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST')
{
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Alleen POST is toegestaan']);
    exit;
}

require_device_api_key();

require_once __DIR__ . '/database.php';

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0)
{
    http_response_code(400);
    echo json_encode(['error' => 'Ongeldig id']);
    exit;
}

try
{
    $db = database_connection();

    $stmt = $db->prepare(
        'DELETE FROM alarms
         WHERE id = :id'
    );

    $stmt->execute([
        ':id' => $id
    ]);

    // Ook 200 als het alarm al weg was: de ESP mag het dan uit zijn
    // wachtrij met te verwijderen alarmen halen.
    echo json_encode([
        'success' => true
    ]);
}
catch (Throwable $error)
{
    error_log('Alarm verwijderen mislukt: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Alarm kon niet worden verwijderd.']);
}

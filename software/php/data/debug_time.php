<?php
// Tijdelijke testpagina om de tijdzone van de database te controleren. Daarna verwijderen.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../settings/web_auth.php';
web_auth_require(true);
require_once __DIR__ . '/../settings/database.php';

$db = database_connection();
echo json_encode([
    'code_versie' => 'da53c71+debug',
    'php_tijd_utc' => gmdate('Y-m-d H:i:s'),
    'db_timezone' => $db->query('SHOW TIME ZONE')->fetchColumn(),
    'db_now' => $db->query('SELECT now()::text')->fetchColumn(),
    'kolom_type' => $db->query(
        "SELECT data_type FROM information_schema.columns
         WHERE table_name = 'measurements' AND column_name = 'timestamp'"
    )->fetchColumn(),
    'laatste_rijen' => $db->query(
        "SELECT id, timestamp::text AS ruw, EXTRACT(EPOCH FROM timestamp)::bigint AS epoch
         FROM measurements ORDER BY id DESC LIMIT 3"
    )->fetchAll(PDO::FETCH_ASSOC),
], JSON_PRETTY_PRINT);

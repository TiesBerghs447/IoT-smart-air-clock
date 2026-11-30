<?php

/*
 * Toont en verwerkt het instellingenformulier; wijzigingen worden via
 * config_store.php in het JSON-instellingenbestand opgeslagen.
 */
require_once __DIR__ . '/config_store.php';
require_once __DIR__ . '/web_auth.php';
web_auth_require_admin();
$webAuthCsrfToken = web_auth_csrf_token();

$config = load_app_config();

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && !web_auth_validate_csrf()
) {
    http_response_code(400);
    $saveError = 'De sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
}
elseif ($_SERVER["REQUEST_METHOD"] === "POST")
{
    // Waarden begrenzen: vroeger kon bv. 0 of een negatief getal opgeslagen
    // worden (LED altijd rood, upload elke loop).
    $config["co2_good_max"] =
        max(400, min(5000, intval($_POST["co2_good_max"] ?? 800)));

    $config["co2_warning_max"] =
        max($config["co2_good_max"] + 1, min(5000, intval($_POST["co2_warning_max"] ?? 1200)));

    $config["upload_interval"] =
        max(5, min(3600, intval($_POST["upload_interval"] ?? 30)));

    $config["refresh_interval"] =
        max(1, min(300, intval($_POST["refresh_interval"] ?? 5)));

    $config["config_sync_interval"] =
        max(15, min(3600, intval($_POST["config_sync_interval"] ?? 60)));

    $config["audio_volume"] =
        max(0, min(30, intval($_POST["audio_volume"] ?? 20)));

    $config["audio_enabled"] =
        isset($_POST["audio_enabled"]);

    $config["display_enabled"] =
        isset($_POST["display_enabled"]);

    try {
        save_app_config($config);
        $saved = true;
    } catch (RuntimeException $error) {
        error_log($error->getMessage());
        $saveError = $error->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="nl">

<head>

<meta charset="UTF-8">

<title>Instellingen</title>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../stylesheet.css">

</head>

<body>

<nav class="navbar">

    <div class="logo">
        🌬 Smart Air Clock
    </div>

    <ul class="nav-links">
        <li><a href="../index.php">Dashboard</a></li>
        <li><a href="../alarms.php">Alarmen</a></li>
        <li><a href="../history.php">Historiek</a></li>
        <li><a href="settings.php" aria-current="page">Instellingen</a></li>
        <li>
            <form method="post" action="../logout.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <button class="logout-btn" type="submit">Uitloggen</button>
            </form>
        </li>
    </ul>

</nav>

<div class="settings-container">

<h1>⚙ Instellingen</h1>

<?php if(isset($saved)): ?>
<div class="success">
    Instellingen opgeslagen
</div>
<?php endif; ?>
<?php if(isset($saveError)): ?>
<div class="error">
    <?= htmlspecialchars($saveError, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

<div class="settings-card">

<h2>CO₂ Grenzen</h2>

<label>Groen tot</label>
<input
type="number"
min="400"
max="5000"
name="co2_good_max"
value="<?= $config['co2_good_max']; ?>">

<label>Oranje tot</label>
<input
type="number"
min="401"
max="5000"
name="co2_warning_max"
value="<?= $config['co2_warning_max']; ?>">

</div>

<div class="settings-card">

<h2>Upload</h2>

<label>Upload interval (s)</label>

<input
type="number"
min="5"
max="3600"
name="upload_interval"
value="<?= $config['upload_interval']; ?>">

</div>

<div class="settings-card">

<h2>Dashboard</h2>

<label>Refresh interval (s)</label>

<input
type="number"
min="1"
max="300"
name="refresh_interval"
value="<?= $config['refresh_interval']; ?>">

<label>ESP-instellingen synchroniseren elke (s)</label>

<input
type="number"
min="15"
max="3600"
name="config_sync_interval"
value="<?= $config['config_sync_interval'] ?? 60; ?>">

</div>

<div class="settings-card">

<h2>Audio</h2>

<label>
<input
type="checkbox"
name="audio_enabled"
<?= $config['audio_enabled'] ? 'checked' : ''; ?>>
 Audio actief
</label>

<label>Volume</label>

<input
type="number"
min="0"
max="30"
name="audio_volume"
value="<?= $config['audio_volume']; ?>">

<p class="subtitle">Het alarmgeluid kies je per alarm op de pagina Alarmen.</p>

<label for="audio-sound">Geluid testen</label>
<div class="rgb-control">
    <select id="audio-sound">
        <option value="1">Wake-up geluid</option>
        <option value="2">Rickroll</option>
        <option value="4">Star Destroyer</option>
        <option value="5">Vogels</option>
        <option value="7">Piano</option>
    </select>
    <div class="rgb-actions">
        <button class="save-btn" type="button" id="audio-play">Afspelen</button>
        <button class="save-btn" type="button" id="audio-stop">Stoppen</button>
        <span id="audio-status" role="status" aria-live="polite"></span>
    </div>
</div>
<p class="subtitle">Het apparaat voert dit binnen enkele seconden uit, met het opgeslagen volume. Bij "Audio actief" uit blijft het stil.</p>

</div>

<div class="settings-card">

<h2>RGB LED</h2>

<label for="rgb-color">Kies een kleur</label>
<div class="rgb-control">
    <input type="color" id="rgb-color" value="#000000" aria-describedby="rgb-status">
    <div class="rgb-actions">
        <button class="save-btn" type="button" id="remote-toggle" aria-pressed="false">Remote mode inschakelen</button>
        <span id="rgb-status" role="status" aria-live="polite">Kleur laden...</span>
    </div>
</div>

</div>

<br>

<button class="save-btn" type="submit">

Opslaan

</button>

<button
type="submit"
class="reset-btn"
formaction="reset_settings.php"
formmethod="post">

Fabrieksinstellingen

</button>

</form>

</div>

<script src="settings.js"></script>

</body>

</html>
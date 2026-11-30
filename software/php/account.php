<?php

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/database.php';
// Ook de alleen-lezen rol mag het eigen wachtwoord wijzigen.
web_auth_require(false, true);
$webAuthCsrfToken = web_auth_csrf_token();

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $userId = $_SESSION['web_user_id'] ?? null;

    if (!web_auth_validate_csrf()) {
        http_response_code(400);
        $error = 'De sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif ($userId === null) {
        $error = 'Log opnieuw in en probeer het nog eens.';
    } elseif (!is_string($current) || !is_string($new) || $new !== $confirm) {
        $error = 'De nieuwe wachtwoorden komen niet overeen.';
    } elseif (strlen($new) < 10) {
        $error = 'Het nieuwe wachtwoord moet minstens 10 tekens hebben.';
    } else {
        try {
            $db = database_connection();
            $statement = $db->prepare('SELECT password_hash FROM users WHERE id = :id');
            $statement->execute(['id' => $userId]);
            $hash = $statement->fetchColumn();

            if (!is_string($hash) || !password_verify($current, $hash)) {
                sleep(1);
                $error = 'Het huidige wachtwoord is onjuist.';
            } else {
                $db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                    ->execute(['hash' => password_hash($new, PASSWORD_DEFAULT), 'id' => $userId]);
                $message = 'Wachtwoord gewijzigd.';
            }
        } catch (PDOException $exception) {
            error_log('Wachtwoord wijzigen mislukt: ' . $exception->getMessage());
            $error = 'Wachtwoord wijzigen is tijdelijk niet beschikbaar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account | Smart Air Clock</title>
    <link rel="stylesheet" href="stylesheet.css">
</head>

<body>
    <nav class="navbar">
        <div class="logo">
            🌬 Smart Air Clock
        </div>

        <ul class="nav-links">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="alarms.php">Alarmen</a></li>
            <li><a href="history.php">Historiek</a></li>
            <?php if (web_auth_is_admin()): ?><li><a href="settings/settings.php">Instellingen</a></li><?php endif; ?>
            <li><a href="account.php" aria-current="page">Account</a></li>
            <li>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="logout-btn" type="submit">Uitloggen</button>
                </form>
            </li>
        </ul>
    </nav>

    <main class="container">
        <h1 class="page-title">Account</h1>
        <p class="subtitle">Wijzig je wachtwoord.</p>

        <?php if ($error !== null): ?>
            <div class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php elseif ($message !== null): ?>
            <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="post" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <label for="current_password">Huidig wachtwoord</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>

            <label for="new_password">Nieuw wachtwoord (min. 10 tekens)</label>
            <input id="new_password" type="password" name="new_password" autocomplete="new-password" minlength="10" required>

            <label for="confirm_password">Herhaal nieuw wachtwoord</label>
            <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" minlength="10" required>

            <button class="login-submit" type="submit">Opslaan</button>
        </form>
    </main>
</body>

</html>

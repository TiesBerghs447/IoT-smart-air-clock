<?php

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/database.php';
require_once __DIR__ . '/settings/nav.php';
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
    <meta name="theme-color" content="#0b1020">
    <title>Account | Smart Air Clock</title>
    <link rel="stylesheet" href="stylesheet.css?v=<?= filemtime(__DIR__ . '/stylesheet.css'); ?>">
</head>

<body>
    <?php render_nav('account.php', '', $webAuthCsrfToken); ?>

    <main class="page page-narrow">
        <header class="page-head">
            <h1>Account</h1>
            <p>Wijzig je wachtwoord.</p>
        </header>

        <?php if ($error !== null): ?>
            <div class="notice notice-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php elseif ($message !== null): ?>
            <div class="notice notice-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form method="post" class="glass panel">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

            <label class="field">Huidig wachtwoord
                <input type="password" name="current_password" autocomplete="current-password" required>
            </label>

            <label class="field">Nieuw wachtwoord (min. 10 tekens)
                <input type="password" name="new_password" autocomplete="new-password" minlength="10" required>
            </label>

            <label class="field">Herhaal nieuw wachtwoord
                <input type="password" name="confirm_password" autocomplete="new-password" minlength="10" required>
            </label>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Opslaan</button>
            </div>
        </form>
    </main>
</body>

</html>

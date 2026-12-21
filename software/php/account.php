<?php

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/database.php';
require_once __DIR__ . '/settings/nav.php';
// Ook de alleen-lezen rol mag het eigen wachtwoord wijzigen.
web_auth_require(false, true);
$webAuthCsrfToken = web_auth_csrf_token();

$message = null;
$error = null;
$isAdmin = web_auth_is_admin();
$newUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_user') {
    // Alleen een admin mag gebruikers toevoegen: er is geen openbare registratie,
    // zodat niemand anders de metingen kan zien.
    $newUsername = $_POST['new_username'] ?? '';
    $newPassword = $_POST['new_user_password'] ?? '';
    $newRole = $_POST['new_role'] ?? '';

    if (!web_auth_validate_csrf()) {
        http_response_code(400);
        $error = 'De sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!$isAdmin) {
        http_response_code(403);
        $error = 'Alleen een admin mag gebruikers toevoegen.';
    } elseif (!is_string($newUsername) || !preg_match('/^[A-Za-z0-9._-]{3,32}$/', $newUsername)) {
        $newUsername = is_string($newUsername) ? $newUsername : '';
        $error = 'Gebruikersnaam: 3 tot 32 tekens, alleen letters, cijfers, punt, - en _.';
    } elseif (!is_string($newPassword) || strlen($newPassword) < 10) {
        $error = 'Het wachtwoord van de nieuwe gebruiker moet minstens 10 tekens hebben.';
    } elseif (!in_array($newRole, ['viewer', 'admin'], true)) {
        $error = 'Kies een geldige rol.';
    } else {
        try {
            database_connection()->prepare(
                'INSERT INTO users (username, password_hash, role) VALUES (:username, :hash, :role)'
            )->execute([
                'username' => $newUsername,
                'hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'role' => $newRole,
            ]);
            $message = "Gebruiker {$newUsername} toegevoegd als {$newRole}.";
            $newUsername = '';
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                http_response_code(409);
                $error = 'Deze gebruikersnaam bestaat al.';
            } else {
                error_log('Gebruiker toevoegen mislukt: ' . $exception->getMessage());
                $error = 'Gebruiker toevoegen is tijdelijk niet beschikbaar.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            <p><?= $isAdmin ? 'Wijzig je wachtwoord of voeg gebruikers toe.' : 'Wijzig je wachtwoord.'; ?></p>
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

        <?php if ($isAdmin): ?>
            <form method="post" class="glass panel">
                <h2>Gebruiker toevoegen</h2>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($webAuthCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="add_user">

                <label class="field">Gebruikersnaam
                    <input type="text" name="new_username" autocomplete="off" pattern="[A-Za-z0-9._\-]{3,32}" maxlength="32" required
                        value="<?= htmlspecialchars($newUsername, ENT_QUOTES, 'UTF-8'); ?>">
                </label>

                <label class="field">Wachtwoord (min. 10 tekens)
                    <input type="password" name="new_user_password" autocomplete="new-password" minlength="10" required>
                </label>

                <label class="field">Rol
                    <select name="new_role">
                        <option value="viewer">Viewer (alleen bekijken)</option>
                        <option value="admin">Admin (alles wijzigen)</option>
                    </select>
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Toevoegen</button>
                </div>
            </form>
        <?php endif; ?>
    </main>
</body>

</html>

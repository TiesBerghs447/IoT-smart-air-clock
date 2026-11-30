<?php

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/database.php';
web_auth_start_session();

if (!empty($_SESSION['web_authenticated'])) {
    header('Location: ' . web_auth_app_path() . '/index.php');
    exit;
}

$errorMessage = null;
$csrfToken = web_auth_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!web_auth_validate_csrf()) {
        http_response_code(400);
        $errorMessage = 'De sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } else {
        $submittedUsername = $_POST['username'] ?? '';
        $submittedPasscode = $_POST['passcode'] ?? '';
        $role = null;

        if (is_string($submittedUsername) && is_string($submittedPasscode)) {
            try {
                $db = database_connection();
                $statement = $db->prepare(
                    'SELECT id, password_hash, role, failed_attempts, locked_until
                     FROM users WHERE username = :username'
                );
                $statement->execute(['username' => $submittedUsername]);
                $user = $statement->fetch(PDO::FETCH_ASSOC);

                $passwordOk = $user && password_verify($submittedPasscode, $user['password_hash']);

                if ($user && $user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
                    http_response_code(429);
                    $errorMessage = 'Te veel foute pogingen. Probeer het over enkele minuten opnieuw.';
                } elseif ($user && $passwordOk) {
                    $role = $user['role'] === 'viewer' ? 'viewer' : 'admin';
                    $userId = $user['id'];
                    $db->prepare(
                        'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id'
                    )->execute(['id' => $user['id']]);
                } elseif ($user) {
                    // 5 foute pogingen = 15 minuten blokkade.
                    $db->prepare(
                        "UPDATE users SET failed_attempts = failed_attempts + 1,
                            locked_until = CASE WHEN failed_attempts + 1 >= 5
                                THEN now() + interval '15 minutes' END,
                            failed_attempts = CASE WHEN failed_attempts + 1 >= 5
                                THEN 0 ELSE failed_attempts + 1 END
                         WHERE id = :id"
                    )->execute(['id' => $user['id']]);
                }
            } catch (PDOException $error) {
                error_log('Login-database fout: ' . $error->getMessage());
                http_response_code(503);
                $errorMessage = 'Inloggen is tijdelijk niet beschikbaar.';
            }
        }

        if ($role !== null) {
            session_regenerate_id(true);
            $_SESSION['web_authenticated'] = true;
            $_SESSION['web_role'] = $role;
            $_SESSION['web_user_id'] = $userId;

            $returnTo =
                $_SESSION['web_auth_return_to'] ?? '';
            unset($_SESSION['web_auth_return_to']);

            $appPath = web_auth_app_path();
            $returnPath = is_string($returnTo)
                ? parse_url($returnTo, PHP_URL_PATH)
                : null;

            if (
                !is_string($returnPath)
                || !str_starts_with($returnPath, $appPath . '/')
                || str_starts_with($returnPath, '//')
            ) {
                $returnTo = $appPath . '/index.php';
            }

            header('Location: ' . $returnTo);
            exit;
        }

        // Elke foute poging 1 s vertragen: maakt wachtwoorden raden via
        // brute force veel trager.
        if ($errorMessage === null) {
            sleep(1);
            http_response_code(401);
            $errorMessage = 'Gebruikersnaam of wachtwoord is onjuist.';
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
    <title>Inloggen - Smart Air Clock</title>
    <link rel="stylesheet" href="stylesheet.css?v=<?= filemtime(__DIR__ . '/stylesheet.css'); ?>">
</head>
<body>
    <main class="auth">
        <section class="glass auth-card" aria-labelledby="loginTitle">
            <div class="brand">
                <svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                    <path d="M8 18h21a6 6 0 1 0-6-6" />
                    <path d="M6 25h29a5 5 0 1 1-5 5" />
                    <path d="M10 32h12a4 4 0 1 1-4 4" />
                </svg>
                <span class="brand-name">Air Clock</span>
            </div>

            <h1 id="loginTitle">Welkom terug</h1>
            <p>Log in om je binnenklimaat te bekijken.</p>

            <?php if ($errorMessage !== null): ?>
                <div class="notice notice-error" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <label class="field">Gebruikersnaam
                    <input id="username" type="text" name="username" autocomplete="username" required autofocus>
                </label>

                <label class="field">Wachtwoord
                    <input id="passcode" type="password" name="passcode" autocomplete="current-password" required>
                </label>

                <button class="btn btn-primary" type="submit">Inloggen</button>
            </form>
        </section>
    </main>
</body>
</html>

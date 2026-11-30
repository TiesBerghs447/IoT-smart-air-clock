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
    <title>Inloggen - Smart Air Clock</title>
    <link rel="stylesheet" href="stylesheet.css">
</head>
<body>
    <main class="login-container">
        <section class="login-card" aria-label="Inloggen bij Smart Air Clock">
            <div class="login-showcase" aria-hidden="true">
                <div class="login-showcase-top">
                    <span class="login-brand-mark">
                        <svg viewBox="0 0 48 48" fill="none">
                            <path d="M8 18h21a6 6 0 1 0-6-6" />
                            <path d="M6 25h29a5 5 0 1 1-5 5" />
                            <path d="M10 32h12a4 4 0 1 1-4 4" />
                        </svg>
                    </span>
                    <span>SMART AIR CLOCK</span>
                </div>

                <div class="login-orbit">
                    <span class="login-orbit-ring login-orbit-ring-outer"></span>
                    <span class="login-orbit-ring login-orbit-ring-inner"></span>
                    <span class="login-orbit-dot"></span>
                    <span class="login-orbit-core">
                        <svg viewBox="0 0 48 48" fill="none">
                            <path d="M8 18h21a6 6 0 1 0-6-6" />
                            <path d="M6 25h29a5 5 0 1 1-5 5" />
                            <path d="M10 32h12a4 4 0 1 1-4 4" />
                        </svg>
                    </span>
                </div>

                <div class="login-showcase-copy">
                    <span class="login-eyebrow">JOUW BINNENKLIMAAT</span>
                    <h2>Een frisse blik<br>op binnenlucht.</h2>
                    <p>Alle inzichten en instellingen van jouw Smart Air Clock op één plek.</p>
                </div>

                <div class="login-showcase-footer">
                    <span class="login-status-dot"></span>
                    Slimme lucht. Helder inzicht.
                </div>
            </div>

            <div class="login-panel">
                <div class="login-panel-heading">
                    <span class="login-secure-badge">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <rect x="4.5" y="8.5" width="11" height="8" rx="2" />
                            <path d="M7 8.5V6a3 3 0 1 1 6 0v2.5" />
                        </svg>
                        BEVEILIGDE TOEGANG
                    </span>
                    <h1>Welkom terug<span>.</span></h1>
                    <p>Meld je aan om verder te gaan naar je dashboard.</p>
                </div>

                <?php if ($errorMessage !== null): ?>
                    <div class="login-error" role="alert">
                        <span class="login-error-icon" aria-hidden="true">!</span>
                        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="login-form">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                    <label for="username">Gebruikersnaam</label>
                    <div class="login-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.5" />
                            <path d="M5 20a7 7 0 0 1 14 0" />
                        </svg>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            placeholder="Je gebruikersnaam"
                            autocomplete="username"
                            required
                            autofocus>
                    </div>

                    <label for="passcode">Wachtwoord</label>
                    <div class="login-input-wrap">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="4.5" y="10" width="15" height="10" rx="2.5" />
                            <path d="M8 10V7a4 4 0 1 1 8 0v3" />
                            <path d="M12 14v2" />
                        </svg>
                        <input
                            id="passcode"
                            type="password"
                            name="passcode"
                            placeholder="Je wachtwoord"
                            autocomplete="current-password"
                            required>
                    </div>

                    <button class="login-submit" type="submit">
                        <span>Inloggen</span>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </button>
                </form>

                <p class="login-footnote">Je gegevens worden veilig en privé verwerkt.</p>
            </div>
        </section>
    </main>
</body>
</html>

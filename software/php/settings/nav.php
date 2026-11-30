<?php

/*
 * Gedeelde navigatiebalk voor alle ingelogde pagina's.
 * $active: bestandsnaam van de huidige pagina; $base: pad naar de app-root
 * ("" vanuit de root, "../" vanuit settings/).
 */
function render_nav(string $active, string $base, string $csrfToken): void
{
    $links = [
        'index.php' => 'Dashboard',
        'history.php' => 'Historiek',
        'alarms.php' => 'Alarmen',
    ];

    if (web_auth_is_admin()) {
        $links['settings/settings.php'] = 'Instellingen';
    }

    $links['account.php'] = 'Account';
    ?>
    <header class="topbar">
        <a class="brand" href="<?= $base; ?>index.php" aria-label="Smart Air Clock, naar dashboard">
            <svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                <path d="M8 18h21a6 6 0 1 0-6-6" />
                <path d="M6 25h29a5 5 0 1 1-5 5" />
                <path d="M10 32h12a4 4 0 1 1-4 4" />
            </svg>
            <span class="brand-name">Air Clock</span>
        </a>

        <nav class="nav" aria-label="Hoofdmenu">
            <?php foreach ($links as $href => $label): ?>
                <a href="<?= $base . $href; ?>" <?= $href === $active ? 'aria-current="page"' : ''; ?>><?= $label; ?></a>
            <?php endforeach; ?>
        </nav>

        <form method="post" action="<?= $base; ?>logout.php" class="nav-logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
            <button class="btn btn-ghost" type="submit">Uitloggen</button>
        </form>
    </header>
    <?php
}

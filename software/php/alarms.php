<?php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/settings/web_auth.php';
require_once __DIR__ . '/settings/nav.php';
// Viewers mogen POSTen zodat ze op deze pagina een melding krijgen in plaats
// van de kale 403-pagina; de rolcontrole gebeurt hieronder.
web_auth_require(false, true);
$isAdmin = web_auth_is_admin();
$webAuthCsrfToken = web_auth_csrf_token();
web_auth_start_session();

require_once __DIR__ . '/settings/database.php';

if (!isset($_SESSION['alarm_csrf_token']))
{
    $_SESSION['alarm_csrf_token'] =
        bin2hex(random_bytes(32));
}

$csrfToken =
    $_SESSION['alarm_csrf_token'];

$alarms = [];

$message = null;

$messageType = 'error';

$connection = null;

function alarm_posted_time(
    string $field,
    int $maximum
): int
{
    $value =
        $_POST[$field] ?? null;

    if (
        !is_string($value)
        || !preg_match('/^\d{1,2}$/D', $value)
    )
    {
        throw new InvalidArgumentException(
            'Vul een geldige alarmtijd in.'
        );
    }

    $time = (int)$value;

    if (
        $time < 0 ||
        $time > $maximum
    )
    {
        throw new InvalidArgumentException(
            'De opgegeven alarmtijd is ongeldig.'
        );
    }

    return $time;
}

function alarm_posted_enabled(): bool
{
    $value =
        $_POST['enabled'] ?? '0';

    if (
        !is_string($value)
        || !in_array($value, ['0', '1'], true)
    )
    {
        throw new InvalidArgumentException(
            'Ongeldige alarmstatus.'
        );
    }

    return $value === '1';
}

function alarm_sound_options(): array
{
    return [
        1 => 'Wake-up geluid',
        2 => 'Rickroll',
        4 => 'Star Destroyer',
        5 => 'Vogels',
        7 => 'Piano'
    ];
}

function alarm_posted_sound_id(): int
{
    $value = $_POST['soundID'] ?? null;
    $options = alarm_sound_options();

    if (
        !is_string($value)
        || !ctype_digit($value)
        || !array_key_exists((int)$value, $options)
    )
    {
        throw new InvalidArgumentException(
            'Kies een geldig alarmgeluid.'
        );
    }

    return (int)$value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
    try
    {
        if (!$isAdmin)
        {
            http_response_code(403);
            throw new InvalidArgumentException(
                'Je bent ingelogd als viewer. Alleen een admin kan alarmen instellen of aan- en uitzetten.'
            );
        }

        $submittedToken =
            $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken)
            || !hash_equals(
                $csrfToken,
                $submittedToken
            )
        )
        {
            throw new InvalidArgumentException(
                'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.'
            );
        }

        $connection =
            database_connection();

        $action =
            $_POST['action'] ?? '';

        if ($action === 'add')
        {
            $hour =
                alarm_posted_time(
                    'hour',
                    23
                );

            $minute =
                alarm_posted_time(
                    'minute',
                    59
                );

            $enabled =
                alarm_posted_enabled();

            $soundId =
                alarm_posted_sound_id();

            $count =
                (int)$connection
                    ->query(
                        'SELECT COUNT(*) FROM alarms'
                    )
                    ->fetchColumn();

            if ($count >= 5)
            {
                throw new InvalidArgumentException(
                    'Er kunnen maximaal vijf alarmen worden ingesteld.'
                );
            }

            $duplicate =
                $connection->prepare(
                    'SELECT COUNT(*) FROM alarms
                     WHERE hour = :hour
                     AND minute = :minute'
                );

            $duplicate->execute([
                ':hour' => $hour,
                ':minute' => $minute
            ]);

            if (
                (int)$duplicate->fetchColumn() > 0
            )
            {
                throw new InvalidArgumentException(
                    'Er bestaat al een alarm op dit tijdstip.'
                );
            }

            $insert =
                $connection->prepare(
                    'INSERT INTO alarms
                     (hour, minute, enabled, "soundID")
                     VALUES
                     (:hour, :minute, :enabled, :soundID)'
                );

            $insert->execute([
                ':hour' => $hour,
                ':minute' => $minute,
                ':enabled' => $enabled ? 'true' : 'false',
                ':soundID' => $soundId
            ]);

            header(
                'Location: alarms.php?status=added'
            );

            exit;
        }

        $id =
            (int)($_POST['id'] ?? 0);

        if ($id <= 0)
        {
            throw new InvalidArgumentException(
                'Ongeldig alarm.'
            );
        }

        if ($action === 'update')
        {
            $hour =
                alarm_posted_time(
                    'hour',
                    23
                );

            $minute =
                alarm_posted_time(
                    'minute',
                    59
                );

            $soundId =
                alarm_posted_sound_id();

            $duplicate =
                $connection->prepare(
                    'SELECT COUNT(*)
                     FROM alarms
                     WHERE hour = :hour
                     AND minute = :minute
                     AND id <> :id'
                );

            $duplicate->execute([
                ':hour' => $hour,
                ':minute' => $minute,
                ':id' => $id
            ]);

            if (
                (int)$duplicate->fetchColumn() > 0
            )
            {
                throw new InvalidArgumentException(
                    'Er bestaat al een alarm op dit tijdstip.'
                );
            }

            $update =
                $connection->prepare(
                    'UPDATE alarms
                     SET
                        hour = :hour,
                        minute = :minute,
                        "soundID" = :soundID
                     WHERE id = :id'
                );

            $update->execute([
                ':hour' => $hour,
                ':minute' => $minute,
                ':soundID' => $soundId,
                ':id' => $id
            ]);

            header(
                'Location: alarms.php?status=updated'
            );

            exit;
        }

        if ($action === 'toggle')
        {
            $enabled =
                alarm_posted_enabled();

            $toggle =
                $connection->prepare(
                    'UPDATE alarms
                     SET enabled = :enabled
                     WHERE id = :id'
                );

            $toggle->execute([
                ':enabled' => $enabled ? 'true' : 'false',
                ':id' => $id
            ]);

            if ($toggle->rowCount() === 0)
            {
                throw new InvalidArgumentException(
                    'Dit alarm bestaat niet meer.'
                );
            }

            header(
                'Location: alarms.php?status=toggled'
            );

            exit;
        }

        if ($action === 'delete')
        {
            $delete =
                $connection->prepare(
                    'DELETE FROM alarms
                     WHERE id = :id'
                );

            $delete->execute([
                ':id' => $id
            ]);

            header(
                'Location: alarms.php?status=deleted'
            );

            exit;
        }

        throw new InvalidArgumentException(
            'Onbekende actie.'
        );
    }
    catch (InvalidArgumentException $error)
    {
        $message =
            $error->getMessage();
    }
    catch (Throwable $error)
    {
        error_log(
            'Alarmbeheer mislukt: ' .
            $error->getMessage()
        );

        $message =
            'De alarmen konden niet worden bijgewerkt.';
    }
}

if (
    isset($_GET['status']) &&
    is_string($_GET['status'])
)
{
    $messages = [
        'added' => 'Alarm toegevoegd.',
        'updated' => 'Alarm gewijzigd.',
        'toggled' => 'Alarmstatus opgeslagen. De ESP synchroniseert de wijziging bij de volgende configuratie-update.',
        'deleted' => 'Alarm verwijderd.'
    ];

    if (
        isset(
            $messages[$_GET['status']]
        )
    )
    {
        $message =
            $messages[
                $_GET['status']
            ];

        $messageType =
            'success';
    }
}

try
{
    $connection =
        $connection ??
        database_connection();

    $alarms =
        $connection
        ->query(
            '
            SELECT
                id,
                hour,
                minute,
                "soundID" AS "soundID",
                CASE WHEN enabled THEN 1 ELSE 0 END AS enabled
            FROM alarms
            ORDER BY hour, minute
            '
        )
        ->fetchAll(
            PDO::FETCH_ASSOC
        );
}
catch (Throwable $error)
{
    error_log(
        'Alarmen laden mislukt: ' .
        $error->getMessage()
    );

    $message =
        'De alarmen konden niet worden geladen.';
}
?>

<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alarmen - Smart Air Clock</title>
    <meta name="theme-color" content="#0b1020">
    <link rel="stylesheet" href="stylesheet.css?v=<?= filemtime(__DIR__ . '/stylesheet.css'); ?>">
</head>

<body>
    <?php render_nav('alarms.php', '', $webAuthCsrfToken); ?>

    <main class="page page-narrow">
        <header class="page-head">
            <h1>Alarmen</h1>
            <p>Bekijk en beheer de alarmtijden die naar je Smart Air Clock worden verstuurd.</p>
        </header>

        <?php if ($message !== null): ?>
            <div class="notice <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?>" role="status">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <section class="glass panel">
            <h2>Nieuw alarm instellen</h2>
            <?php if (count($alarms) < 5): ?>
                <form method="post" class="alarm-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="add">
                    <div class="alarm-time-fields">
                        <label class="field">Uur
                            <input type="number" name="hour" min="0" max="23" required>
                        </label>
                        <label class="field">Minuut
                            <input type="number" name="minute" min="0" max="59" required>
                        </label>
                        <label class="field">Geluid
                            <select name="soundID" required>
                                <?php foreach (alarm_sound_options() as $soundId => $soundName): ?>
                                    <option value="<?= $soundId; ?>" <?= $soundId === 1 ? 'selected' : ''; ?>><?= htmlspecialchars($soundName, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label class="toggle">
                        <input type="hidden" name="enabled" value="0">
                        <input type="checkbox" name="enabled" value="1" checked>
                        Alarm staat aan
                    </label>
                    <button class="btn btn-primary" type="submit">Alarm toevoegen</button>
                </form>
            <?php else: ?>
                <p>Je hebt het maximum van vijf alarmen bereikt.</p>
            <?php endif; ?>
        </section>

        <section class="glass panel">
            <h2>Ingestelde alarmen (<?= count($alarms); ?>/5)</h2>
            <?php if ($alarms === []): ?>
                <p>Er zijn nog geen alarmen ingesteld.</p>
            <?php else: ?>
                <div class="alarm-list">
                    <?php foreach ($alarms as $alarm): ?>
                        <?php
                        $hour = (int) $alarm['hour'];
                        $minute = (int) $alarm['minute'];
                        $enabled = (bool) $alarm['enabled'];
                        $soundOptions = alarm_sound_options();
                        $soundId = (int) ($alarm['soundID'] ?? 1);
                        if (!array_key_exists($soundId, $soundOptions)) {
                            $soundId = 1;
                        }
                        ?>
                        <div class="alarm-item">
                            <div class="alarm-display">
                                <strong><?= sprintf('%02d:%02d', $hour, $minute); ?></strong>
                                <span><?= htmlspecialchars($soundOptions[$soundId], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <form method="post" class="alarm-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $alarm['id']; ?>">
                                <div class="alarm-time-fields">
                                    <label class="field">Uur
                                        <input type="number" name="hour" min="0" max="23" value="<?= $hour; ?>" required>
                                    </label>
                                    <label class="field">Minuut
                                        <input type="number" name="minute" min="0" max="59" value="<?= $minute; ?>" required>
                                    </label>
                                    <label class="field">Geluid
                                        <select name="soundID" required>
                                            <?php foreach ($soundOptions as $optionId => $optionName): ?>
                                                <option value="<?= $optionId; ?>" <?= $soundId === $optionId ? 'selected' : ''; ?>><?= htmlspecialchars($optionName, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                </div>
                                <button class="btn btn-primary" type="submit">Wijzigen</button>
                            </form>
                            <div class="alarm-actions">
                                <form method="post" class="alarm-toggle-form">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $alarm['id']; ?>">
                                    <label class="toggle">
                                        <input
                                            type="checkbox"
                                            name="enabled"
                                            value="1"
                                            <?= $enabled ? 'checked' : ''; ?>
                                            onchange="this.form.submit()">
                                        Alarm staat <?= $enabled ? 'aan' : 'uit'; ?>
                                    </label>
                                    <noscript>
                                        <button class="btn btn-primary" type="submit">Status opslaan</button>
                                    </noscript>
                                </form>
                                <form method="post" class="alarm-delete-form" onsubmit="return confirm('Dit alarm verwijderen?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $alarm['id']; ?>">
                                    <button class="btn btn-danger" type="submit">Verwijderen</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php if (!$isAdmin): ?>
        <dialog id="viewerDialog" class="glass dialog">
            <p>Je bent ingelogd als viewer. Alleen een admin kan alarmen instellen of aan- en uitzetten.</p>
            <form method="dialog">
                <button class="btn btn-primary" type="submit">OK</button>
            </form>
        </dialog>
        <script>
            // Viewer: pop-up tonen in plaats van het formulier te versturen.
            (() => {
                const dialog = document.getElementById('viewerDialog');
                const main = document.querySelector('main');

                main.addEventListener('change', (event) => {
                    if (event.target.matches('.alarm-toggle-form input[type="checkbox"]')) {
                        event.stopPropagation();
                        event.target.checked = !event.target.checked;
                        dialog.showModal();
                    }
                }, true);

                main.addEventListener('submit', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    dialog.showModal();
                }, true);
            })();
        </script>
    <?php endif; ?>
</body>

</html>
<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Config.php';
require_once dirname(__DIR__, 2) . '/src/EventStore.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('admin');
Config::load();

// Handle logout
if (isset($_GET['logout'])) {
    Auth::logout('admin');
    redirect('/admin/index.php');
}

// Handle delete via form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    EventStore::delete(trim($_POST['delete_id']));
    redirect('/admin/dashboard.php');
}

$events  = EventStore::all();
$appName = e((string) Config::get('app_name'));
$now     = new DateTimeImmutable();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= $appName ?> – Dashboard</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-layout">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main class="admin-content">
    <div class="admin-header">
        <h1>Veranstaltungen</h1>
        <a href="/admin/event-edit.php" class="btn btn-primary">+ Neue Veranstaltung</a>
    </div>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <p>Noch keine Veranstaltungen vorhanden.</p>
            <a href="/admin/event-edit.php" class="btn btn-primary">Erste Veranstaltung anlegen</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Datum & Uhrzeit</th>
                        <th>Filme</th>
                        <th>Stimmen</th>
                        <th>Status</th>
                        <th>Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($events as $event):
                    $eventDt = new DateTimeImmutable($event['datetime']);
                    $isPast  = $eventDt < $now;
                ?>
                    <tr>
                        <td><strong><?= e($event['title']) ?></strong></td>
                        <td><?= e(format_datetime($event['datetime'])) ?></td>
                        <td><?= count($event['movies']) ?></td>
                        <td><?= count($event['votes']) ?></td>
                        <td>
                            <span class="badge <?= $isPast ? 'badge-past' : 'badge-upcoming' ?>">
                                <?= $isPast ? 'Vergangen' : 'Bevorstehend' ?>
                            </span>
                        </td>
                        <td class="actions">
                            <a href="/admin/event-edit.php?id=<?= e($event['id']) ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                            <a href="/admin/results.php?id=<?= e($event['id']) ?>" class="btn btn-sm btn-secondary">Ergebnisse</a>
                            <form method="POST" action="/admin/dashboard.php" style="display:inline" onsubmit="return confirm('Veranstaltung wirklich löschen?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_id" value="<?= e($event['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

</body>
</html>

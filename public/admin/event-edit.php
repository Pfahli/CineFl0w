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

$eventId = trim($_GET['id'] ?? '');
$event   = $eventId !== '' ? EventStore::find($eventId) : null;
$isNew   = $event === null;

// Handle form submission (save event meta)
$successMsg = '';
$errorMsg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_event'])) {
    csrf_check();

    $title    = trim($_POST['title'] ?? '');
    $datetime = trim($_POST['datetime'] ?? '');

    if ($title === '' || $datetime === '') {
        $errorMsg = 'Titel und Datum sind erforderlich.';
    } else {
        try {
            $dt   = new DateTimeImmutable($datetime);
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
            $slug = trim($slug, '-');
            $id   = $isNew ? $dt->format('Ymd') . '-' . $slug : $eventId;

            $existing = EventStore::find($id);
            $eventData = [
                'id'         => $id,
                'title'      => $title,
                'datetime'   => $dt->format('c'),
                'movies'     => $existing['movies'] ?? $event['movies'] ?? [],
                'votes'      => $existing['votes'] ?? $event['votes'] ?? [],
                'created_at' => $existing['created_at'] ?? $event['created_at'] ?? '',
            ];
            EventStore::save($eventData);

            if ($isNew) {
                redirect('/admin/event-edit.php?id=' . urlencode($id) . '&created=1');
            }
            $event      = EventStore::find($id);
            $eventId    = $id;
            $isNew      = false;
            $successMsg = 'Veranstaltung gespeichert.';
        } catch (Exception $e) {
            $errorMsg = 'Fehler: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['created'])) {
    $successMsg = 'Veranstaltung erstellt. Jetzt Filme hinzufügen!';
}

$appName = e((string) Config::get('app_name'));
$tmdbKey = Config::get('tmdb_api_key');

// Prepare datetime-local value
$datetimeValue = '';
if ($event) {
    $dt = new DateTimeImmutable($event['datetime']);
    $datetimeValue = $dt->format('Y-m-d\TH:i');
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= $appName ?> – <?= $isNew ? 'Neue Veranstaltung' : 'Veranstaltung bearbeiten' ?></title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-layout">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main class="admin-content">
    <div class="admin-header">
        <h1><?= $isNew ? 'Neue Veranstaltung' : 'Veranstaltung bearbeiten' ?></h1>
        <a href="/admin/dashboard.php" class="btn btn-secondary">← Zurück</a>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <!-- Event Meta Form -->
    <section class="card">
        <h2>Veranstaltungsdetails</h2>
        <form method="POST" action="/admin/event-edit.php<?= $eventId ? '?id=' . e($eventId) : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="save_event" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label for="title">Titel</label>
                    <input type="text" id="title" name="title" class="form-control"
                           value="<?= e($event['title'] ?? '') ?>" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="datetime">Datum & Uhrzeit</label>
                    <input type="datetime-local" id="datetime" name="datetime" class="form-control"
                           value="<?= e($datetimeValue) ?>" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Speichern</button>
        </form>
    </section>

    <?php if (!$isNew): ?>
    <!-- Movie Management -->
    <section class="card">
        <h2>Filme</h2>

        <?php if (!$tmdbKey): ?>
            <div class="alert alert-warning">
                Kein TMDB API-Key konfiguriert. Bitte zuerst in den
                <a href="/admin/settings.php">Einstellungen</a> eintragen.
            </div>
        <?php else: ?>
            <!-- TMDB Search -->
            <div class="tmdb-search-wrap">
                <label for="tmdb-search">Film suchen (TMDB)</label>
                <input type="text" id="tmdb-search" class="form-control"
                       placeholder="Filmtitel eingeben…" autocomplete="off">
                <ul id="tmdb-results" class="tmdb-results" hidden></ul>
            </div>
        <?php endif; ?>

        <!-- Hidden event id for JS -->
        <input type="hidden" id="event-id" value="<?= e($eventId) ?>">

        <!-- Movie List -->
        <div id="movie-list" class="movie-list">
            <?php if (empty($event['movies'])): ?>
                <p class="no-movies">Noch keine Filme hinzugefügt.</p>
            <?php else: ?>
                <?php foreach ($event['movies'] as $movie): ?>
                <div class="movie-card" data-tmdb-id="<?= (int) $movie['tmdb_id'] ?>">
                    <?php if (!empty($movie['poster_path'])): ?>
                        <img src="/<?= e($movie['poster_path']) ?>" alt="" class="movie-card-poster">
                    <?php else: ?>
                        <img src="/assets/img/default-poster.svg" alt="" class="movie-card-poster">
                    <?php endif; ?>
                    <div class="movie-card-body">
                        <h4 class="movie-card-title">
                            <?= e($movie['title']) ?>
                            <?php if ($movie['year']): ?>
                                <span class="movie-year">(<?= (int) $movie['year'] ?>)</span>
                            <?php endif; ?>
                        </h4>
                        <div class="genre-tags">
                            <?php foreach ($movie['genres'] ?? [] as $genre): ?>
                                <span class="genre-tag"><?= e($genre) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <p class="movie-desc"><?= e(mb_strimwidth($movie['description'] ?? '', 0, 200, '…')) ?></p>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm btn-remove"
                            data-tmdb-id="<?= (int) $movie['tmdb_id'] ?>">
                        Entfernen
                    </button>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Results link -->
    <div class="action-bar">
        <a href="/admin/results.php?id=<?= e($eventId) ?>" class="btn btn-secondary">Ergebnisse ansehen</a>
    </div>
    <?php endif; ?>
</main>

<?php if (!$isNew && $tmdbKey): ?>
<script src="/assets/js/admin-event.js"></script>
<?php endif; ?>
</body>
</html>

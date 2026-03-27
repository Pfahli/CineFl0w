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

if ($event === null) {
    http_response_code(404);
    exit('Veranstaltung nicht gefunden.');
}

$results  = EventStore::getResults($event);
$maxVotes = !empty($results) ? max(array_column($results, 'count')) : 0;
$appName  = e((string) Config::get('app_name'));
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $appName ?> – Ergebnisse: <?= e($event['title']) ?></title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-layout">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main class="admin-content">
    <div class="admin-header">
        <div>
            <h1>Ergebnisse</h1>
            <p class="subtitle"><?= e($event['title']) ?> — <?= e(format_datetime($event['datetime'])) ?></p>
        </div>
        <a href="/admin/event-edit.php?id=<?= e($eventId) ?>" class="btn btn-secondary">← Bearbeiten</a>
    </div>

    <div class="results-meta">
        <span>Gesamtstimmen: <strong><?= count($event['votes']) ?></strong></span>
        <span>Filme: <strong><?= count($event['movies']) ?></strong></span>
    </div>

    <?php if (empty($results)): ?>
        <div class="empty-state">
            <p>Noch keine Filme oder Stimmen vorhanden.</p>
        </div>
    <?php else: ?>
        <div class="results-list">
            <?php foreach ($results as $index => $entry):
                $movie   = $entry['movie'];
                $count   = $entry['count'];
                $pct     = $maxVotes > 0 ? round($count / $maxVotes * 100) : 0;
                $rank    = $index + 1;
            ?>
            <div class="result-row">
                <div class="result-rank">#<?= $rank ?></div>
                <div class="result-poster">
                    <?php if (!empty($movie['poster_path'])): ?>
                        <img src="/<?= e($movie['poster_path']) ?>" alt="">
                    <?php else: ?>
                        <img src="/assets/img/default-poster.svg" alt="">
                    <?php endif; ?>
                </div>
                <div class="result-info">
                    <h3 class="result-title">
                        <?= e($movie['title']) ?>
                        <?php if ($movie['year']): ?>
                            <span class="movie-year">(<?= (int) $movie['year'] ?>)</span>
                        <?php endif; ?>
                    </h3>
                    <div class="genre-tags">
                        <?php foreach ($movie['genres'] ?? [] as $genre): ?>
                            <span class="genre-tag"><?= e($genre) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div class="result-bar-wrap">
                        <div class="result-bar" style="--pct: <?= $pct ?>%"></div>
                    </div>
                </div>
                <div class="result-count">
                    <span class="vote-count"><?= $count ?></span>
                    <span class="vote-label">Stimme<?= $count !== 1 ? 'n' : '' ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Voter List -->
        <?php if (!empty($event['votes'])): ?>
        <section class="card" style="margin-top: 2rem">
            <h2>Abstimmende (<?= count($event['votes']) ?>)</h2>
            <div class="voter-list">
                <?php foreach ($event['votes'] as $vote): ?>
                    <div class="voter-item">
                        <strong><?= e($vote['voter_name']) ?></strong>
                        <?php
                        // Find movie title
                        $votedMovie = null;
                        foreach ($event['movies'] as $m) {
                            if ($m['tmdb_id'] === $vote['tmdb_id']) {
                                $votedMovie = $m;
                                break;
                            }
                        }
                        ?>
                        stimmte für: <?= $votedMovie ? e($votedMovie['title']) : 'unbekannt' ?>
                        <span class="voter-time"><?= e(format_datetime($vote['voted_at'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

</body>
</html>

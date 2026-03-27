<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/src/Config.php';
require_once dirname(__DIR__) . '/src/EventStore.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('frontend');
Config::load();

$eventId = trim($_GET['id'] ?? '');
$event   = $eventId !== '' ? EventStore::find($eventId) : null;

if ($event === null) {
    http_response_code(404);
    exit('Veranstaltung nicht gefunden.');
}

$appName  = e((string) Config::get('app_name'));
$logoPath = Config::get('logo_path');
$now      = new DateTimeImmutable();
$eventDt  = new DateTimeImmutable($event['datetime']);
$isPast   = $eventDt < $now;
$hasVoted = in_array($eventId, $_SESSION['voted_events'] ?? [], true);

// Determine view state
// 1: past event  2: already voted (show results)  3: vote form
$viewState = $isPast ? 1 : ($hasVoted ? 2 : 3);

$results = ($viewState === 2) ? EventStore::getResults($event) : [];
$maxVotes = !empty($results) ? max(array_column($results, 'count')) : 0;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= $appName ?> – <?= e($event['title']) ?></title>
    <link rel="stylesheet" href="/assets/css/cinema.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <?php if ($logoPath): ?>
            <img src="/<?= e($logoPath) ?>" alt="Logo" class="header-logo">
        <?php else: ?>
            <span class="header-brand"><?= $appName ?></span>
        <?php endif; ?>
        <nav class="header-nav">
            <a href="/index.php" class="btn btn-ghost btn-sm">← Übersicht</a>
            <a href="/index.php?logout=1" class="btn btn-ghost btn-sm">Abmelden</a>
        </nav>
    </div>
</header>

<?php if ($viewState === 1): ?>
<!-- ===== PAST EVENT ===== -->
<main class="main-content centered">
    <div class="thankyou-view">
        <div class="thankyou-icon">🎬</div>
        <h1>Danke fürs Dabei sein!</h1>
        <p class="thankyou-subtitle">
            <strong><?= e($event['title']) ?></strong> fand am
            <?= e(format_datetime($event['datetime'])) ?> statt.
        </p>
        <?php if (!empty($event['votes'])): ?>
        <p>Es wurden <strong><?= count($event['votes']) ?></strong> Stimmen abgegeben.</p>
        <?php endif; ?>
        <a href="/index.php" class="btn btn-primary" style="margin-top:2rem">Zur Übersicht</a>
    </div>
</main>

<?php elseif ($viewState === 2): ?>
<!-- ===== RESULTS VIEW ===== -->
<main class="main-content">
    <div class="event-heading">
        <h1><?= e($event['title']) ?></h1>
        <p class="event-meta"><?= e(format_datetime($event['datetime'])) ?></p>
        <p class="voted-notice">Du hast bereits abgestimmt. Hier ist das aktuelle Zwischenergebnis:</p>
    </div>

    <div class="results-list" id="results-list">
        <?php foreach ($results as $index => $entry):
            $movie  = $entry['movie'];
            $count  = $entry['count'];
            $pct    = $maxVotes > 0 ? round($count / $maxVotes * 100) : 0;
        ?>
        <div class="result-row">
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
                    <?php if ($movie['year']): ?><span class="movie-year">(<?= (int) $movie['year'] ?>)</span><?php endif; ?>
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
</main>

<?php else: ?>
<!-- ===== VOTING FORM ===== -->
<main class="main-content">
    <div class="event-heading">
        <h1><?= e($event['title']) ?></h1>
        <p class="event-meta"><?= e(format_datetime($event['datetime'])) ?></p>
    </div>

    <?php if (empty($event['movies'])): ?>
        <div class="empty-state">
            <p>Für diese Veranstaltung wurden noch keine Filme hinzugefügt.</p>
        </div>
    <?php else: ?>
        <form id="vote-form" class="vote-form">
            <input type="hidden" name="event_id" value="<?= e($eventId) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="vote-name-row">
                <label for="voter_name">Dein Vorname</label>
                <input type="text" id="voter_name" name="voter_name" class="form-control"
                       placeholder="z.B. Anna" maxlength="50" required autocomplete="given-name">
            </div>

            <p class="vote-hint">Wähle einen Film:</p>

            <div class="movie-grid" id="movie-grid">
                <?php foreach ($event['movies'] as $movie): ?>
                <label class="movie-card-label" for="movie_<?= (int) $movie['tmdb_id'] ?>">
                    <input type="radio" id="movie_<?= (int) $movie['tmdb_id'] ?>"
                           name="tmdb_id" value="<?= (int) $movie['tmdb_id'] ?>" required>
                    <div class="movie-card">
                        <div class="movie-card-poster-wrap">
                            <?php if (!empty($movie['poster_path'])): ?>
                                <img src="/<?= e($movie['poster_path']) ?>" alt="" class="movie-card-poster">
                            <?php else: ?>
                                <img src="/assets/img/default-poster.svg" alt="" class="movie-card-poster">
                            <?php endif; ?>
                        </div>
                        <div class="movie-card-body">
                            <h3 class="movie-card-title">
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
                            <p class="movie-desc"><?= e(mb_strimwidth($movie['description'] ?? '', 0, 200, '…')) ?></p>
                        </div>
                        <div class="movie-card-check">✓</div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="vote-submit-row">
                <button type="submit" class="btn btn-primary btn-lg" id="vote-btn">
                    Abstimmen
                </button>
                <div id="vote-error" class="alert alert-error" hidden></div>
            </div>
        </form>
    <?php endif; ?>
</main>
<script src="/assets/js/vote.js"></script>
<?php endif; ?>

</body>
</html>

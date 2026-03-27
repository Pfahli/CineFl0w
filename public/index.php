<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/helpers.php';
require_once dirname(__DIR__) . '/src/Auth.php';
require_once dirname(__DIR__) . '/src/Config.php';
require_once dirname(__DIR__) . '/src/EventStore.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Config::load();

// Handle logout
if (isset($_GET['logout'])) {
    Auth::logout('frontend');
    redirect('/index.php');
}

// Handle login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Auth::check('frontend')) {
    csrf_check();
    $password = $_POST['password'] ?? '';
    if (Auth::attempt('frontend', $password)) {
        redirect('/index.php');
    } else {
        $error = 'Falsches Passwort.';
    }
}

$appName  = e((string) Config::get('app_name'));
$logoPath = Config::get('logo_path');

// Show login if not authenticated
if (!Auth::check('frontend')):
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $appName ?></title>
    <link rel="stylesheet" href="/assets/css/cinema.css">
</head>
<body class="login-page">
<div class="login-box">
    <?php if ($logoPath): ?>
        <img src="/<?= e($logoPath) ?>" alt="Logo" class="login-logo">
    <?php else: ?>
        <div class="login-brand"><?= $appName ?></div>
    <?php endif; ?>
    <h2>Willkommen</h2>
    <p class="login-subtitle">Bitte mit dem Event-Passwort anmelden.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/index.php">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="password">Passwort</label>
            <input type="password" id="password" name="password" class="form-control" autofocus required>
        </div>
        <button type="submit" class="btn btn-primary w-full">Einloggen</button>
    </form>
</div>
</body>
</html>
<?php
    exit;
endif;

// Show upcoming events
$events = EventStore::upcoming();
$now    = new DateTimeImmutable();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $appName ?></title>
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
            <a href="/index.php?logout=1" class="btn btn-ghost btn-sm">Abmelden</a>
        </nav>
    </div>
</header>

<main class="main-content">
    <h1 class="page-title">Kommende Veranstaltungen</h1>

    <?php if (empty($events)): ?>
        <div class="empty-state">
            <p>Aktuell sind keine bevorstehenden Veranstaltungen geplant.</p>
        </div>
    <?php else: ?>
        <div class="event-grid">
            <?php foreach ($events as $event):
                $alreadyVoted = in_array($event['id'], $_SESSION['voted_events'] ?? [], true);
                $movieCount   = count($event['movies']);
            ?>
            <a href="/vote.php?id=<?= e($event['id']) ?>" class="event-card <?= $alreadyVoted ? 'event-card--voted' : '' ?>">
                <div class="event-card-header">
                    <h2 class="event-card-title"><?= e($event['title']) ?></h2>
                    <?php if ($alreadyVoted): ?>
                        <span class="badge badge-voted">Abgestimmt</span>
                    <?php endif; ?>
                </div>
                <div class="event-card-meta">
                    <span class="event-date"><?= e(format_datetime($event['datetime'])) ?></span>
                    <span class="event-movies"><?= $movieCount ?> Film<?= $movieCount !== 1 ? 'e' : '' ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>

<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('admin');
Config::load();

$successMsg = '';
$errorMsg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';

    if ($action === 'save_general') {
        $appName = trim($_POST['app_name'] ?? '');
        $tmdbKey = trim($_POST['tmdb_api_key'] ?? '');

        if ($appName !== '') {
            Config::set('app_name', $appName);
        }
        Config::set('tmdb_api_key', $tmdbKey);
        $successMsg = 'Einstellungen gespeichert.';

    } elseif ($action === 'change_frontend_password') {
        $pw  = $_POST['frontend_password'] ?? '';
        $pw2 = $_POST['frontend_password2'] ?? '';
        if ($pw === '' || $pw !== $pw2) {
            $errorMsg = 'Passwörter stimmen nicht überein oder sind leer.';
        } else {
            Config::set('frontend_password_hash', password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]));
            $successMsg = 'Frontend-Passwort geändert.';
        }

    } elseif ($action === 'change_admin_password') {
        $pw  = $_POST['admin_password'] ?? '';
        $pw2 = $_POST['admin_password2'] ?? '';
        if ($pw === '' || $pw !== $pw2) {
            $errorMsg = 'Passwörter stimmen nicht überein oder sind leer.';
        } else {
            Config::set('admin_password_hash', password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]));
            $successMsg = 'Admin-Passwort geändert.';
        }
    }
}

$appName = e((string) Config::get('app_name'));
$tmdbKey = (string) Config::get('tmdb_api_key');
$logoPath = Config::get('logo_path');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= $appName ?> – Einstellungen</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-layout">

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main class="admin-content">
    <div class="admin-header">
        <h1>Einstellungen</h1>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>

    <!-- General Settings -->
    <section class="card">
        <h2>Allgemein</h2>
        <form method="POST" action="/admin/settings.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_general">
            <div class="form-group">
                <label for="app_name">App-Name</label>
                <input type="text" id="app_name" name="app_name" class="form-control"
                       value="<?= $appName ?>" maxlength="60">
            </div>
            <div class="form-group">
                <label for="tmdb_api_key">TMDB API-Key</label>
                <input type="text" id="tmdb_api_key" name="tmdb_api_key" class="form-control"
                       value="<?= e($tmdbKey) ?>" placeholder="Dein TMDB API v3 Key">
                <small>Kostenlos unter <a href="https://www.themoviedb.org/settings/api" target="_blank" rel="noopener">themoviedb.org</a> erhältlich.</small>
            </div>
            <button type="submit" class="btn btn-primary">Speichern</button>
        </form>
    </section>

    <!-- Logo Upload -->
    <section class="card">
        <h2>Logo</h2>
        <?php if ($logoPath): ?>
            <div class="logo-preview">
                <img src="/<?= e($logoPath) ?>" alt="Aktuelles Logo" style="max-height:80px;">
            </div>
        <?php endif; ?>
        <form id="logo-form" enctype="multipart/form-data">
            <div class="form-group">
                <label for="logo">Logo hochladen (JPEG, PNG, WebP, SVG – max. 5 MB)</label>
                <input type="file" id="logo" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp,image/svg+xml">
            </div>
            <button type="submit" class="btn btn-primary">Hochladen</button>
        </form>
        <div id="logo-message" style="margin-top:0.5rem"></div>
    </section>

    <!-- Frontend Password -->
    <section class="card">
        <h2>Frontend-Passwort ändern</h2>
        <form method="POST" action="/admin/settings.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_frontend_password">
            <div class="form-row">
                <div class="form-group">
                    <label for="frontend_password">Neues Passwort</label>
                    <input type="password" id="frontend_password" name="frontend_password"
                           class="form-control" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="frontend_password2">Passwort wiederholen</label>
                    <input type="password" id="frontend_password2" name="frontend_password2"
                           class="form-control" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-secondary">Passwort ändern</button>
        </form>
    </section>

    <!-- Admin Password -->
    <section class="card">
        <h2>Admin-Passwort ändern</h2>
        <form method="POST" action="/admin/settings.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_admin_password">
            <div class="form-row">
                <div class="form-group">
                    <label for="admin_password">Neues Passwort</label>
                    <input type="password" id="admin_password" name="admin_password"
                           class="form-control" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="admin_password2">Passwort wiederholen</label>
                    <input type="password" id="admin_password2" name="admin_password2"
                           class="form-control" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-secondary">Passwort ändern</button>
        </form>
    </section>
</main>

<script>
(function () {
    const form = document.getElementById('logo-form');
    const msg  = document.getElementById('logo-message');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(form);
        fd.append('csrf_token', csrf);

        fetch('/api/logo-upload.php', {
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf },
            body: fd,
        })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                msg.innerHTML = '<span class="alert alert-error">' + data.error + '</span>';
            } else {
                msg.innerHTML = '<span class="alert alert-success">Logo gespeichert!</span>';
                setTimeout(() => location.reload(), 800);
            }
        })
        .catch(() => {
            msg.innerHTML = '<span class="alert alert-error">Upload fehlgeschlagen.</span>';
        });
    });
})();
</script>
</body>
</html>

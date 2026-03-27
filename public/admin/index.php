<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Config::load();

// Already logged in?
if (Auth::check('admin')) {
    redirect('/admin/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $password = $_POST['password'] ?? '';
    if (Auth::attempt('admin', $password)) {
        redirect('/admin/dashboard.php');
    } else {
        $error = 'Falsches Passwort.';
    }
}

$appName = e((string) Config::get('app_name'));
$logoPath = Config::get('logo_path');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $appName ?> – Admin Login</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="login-page">
<div class="login-box">
    <?php if ($logoPath): ?>
        <img src="/<?= e($logoPath) ?>" alt="Logo" class="login-logo">
    <?php else: ?>
        <h1 class="login-brand"><?= $appName ?></h1>
    <?php endif; ?>
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/admin/index.php">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="password">Passwort</label>
            <input type="password" id="password" name="password" class="form-control" autofocus required>
        </div>
        <button type="submit" class="btn btn-primary w-full">Anmelden</button>
    </form>
    <p class="login-back"><a href="/">← Zum Frontend</a></p>
</div>
</body>
</html>

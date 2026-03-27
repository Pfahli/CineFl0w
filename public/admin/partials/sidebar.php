<?php
// Sidebar partial — included from admin pages
$currentPage = basename($_SERVER['PHP_SELF']);
$appName = e((string) Config::get('app_name'));
$logoPath = Config::get('logo_path');
?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <?php if ($logoPath): ?>
            <img src="/<?= e($logoPath) ?>" alt="Logo" class="sidebar-logo">
        <?php else: ?>
            <span class="sidebar-brand-name"><?= $appName ?></span>
        <?php endif; ?>
        <span class="sidebar-subtitle">Admin</span>
    </div>

    <nav class="sidebar-nav">
        <a href="/admin/dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">📅</span> Veranstaltungen
        </a>
        <a href="/admin/settings.php" class="nav-item <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
            <span class="nav-icon">⚙️</span> Einstellungen
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="/admin/dashboard.php?logout=1" class="nav-item nav-logout">
            <span class="nav-icon">🚪</span> Abmelden
        </a>
        <a href="/" class="nav-item" target="_blank">
            <span class="nav-icon">🎬</span> Frontend
        </a>
    </div>
</aside>

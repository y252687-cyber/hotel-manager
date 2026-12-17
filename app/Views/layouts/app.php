<?php
/** @var string $content */
$appUrl = \App\Core\Env::get('APP_URL');
$userName = \App\Core\Auth::userName();
$roleName = \App\Core\Auth::roleName();

// Détection de la page active
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$basePath = parse_url($appUrl, PHP_URL_PATH) ?? '';
$currentPath = str_replace($basePath, '', $requestUri);
$currentPath = '/' . trim($currentPath, '/');

$isActive = function(string $path) use ($currentPath) {
    if ($path === '/dashboard' && ($currentPath === '/dashboard' || $currentPath === '/')) return true;
    return strpos($currentPath, $path) === 0 && $path !== '/dashboard';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Manager</title>
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css">
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/animations.css">
</head>
<body class="app-body">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#F59E0B" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
            </svg>
            <div>
                <h1>Hotel<span>Manager</span></h1>
                <p><?= htmlspecialchars($roleName) ?></p>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= $appUrl ?>/dashboard" class="nav-item <?= $isActive('/dashboard') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                <span>Tableau de bord</span>
            </a>
            
            <?php if (\App\Core\Auth::roleId() === 2): ?>
            <a href="<?= $appUrl ?>/admin/users" class="nav-item <?= $isActive('/admin/users') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                <span>Mon Personnel</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('stays.view')): ?>
            <a href="<?= $appUrl ?>/stays" class="nav-item <?= $isActive('/stays') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span>Séjours / Réception</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('rooms.view')): ?>
            <a href="<?= $appUrl ?>/rooms" class="nav-item <?= $isActive('/rooms') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
                <span>Chambres</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('clients.view')): ?>
            <a href="<?= $appUrl ?>/clients" class="nav-item <?= $isActive('/clients') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                <span>Clients</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('reservations.view')): ?>
            <a href="<?= $appUrl ?>/reservations" class="nav-item <?= $isActive('/reservations') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                <span>Réservations</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('payments.view')): ?>
            <a href="<?= $appUrl ?>/payments" class="nav-item <?= $isActive('/payments') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                <span>Paiements</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('expenses.view')): ?>
            <a href="<?= $appUrl ?>/expenses" class="nav-item <?= $isActive('/expenses') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 7 0 3.5 3.5 0 0 1 0 7H6a3.5 3.5 0 0 0 0 7 3.5 3.5 0 0 0 7 0"></path></svg>
                <span>Dépenses</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('reports.view')): ?>
            <a href="<?= $appUrl ?>/revenues" class="nav-item <?= $isActive('/revenues') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"></path><path d="M18 17V9"></path><path d="M13 17V5"></path><path d="M8 17v-3"></path></svg>
                <span>Recettes</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('billing.view')): ?>
            <a href="<?= $appUrl ?>/billing" class="nav-item <?= $isActive('/billing') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                <span>Abonnement</span>
            </a>
            <?php endif; ?>

            <?php if (\App\Core\Permission::can('settings.edit')): ?>
            <a href="<?= $appUrl ?>/settings" class="nav-item <?= $isActive('/settings') ? 'active' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-3a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h3c.6 0 1.1-.2 1.51-1a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v3c0 .6.2 1.1 1 1.51 1 .5 2.19.32 3.19 0l.06-.06a2 2 0 1 1-2.83 2.83Z"></path></svg>
                <span>Paramètres</span>
            </a>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </button>
                <h2 class="topbar-title"><?= $isActive('/dashboard') ? 'Tableau de bord' : '' ?></h2>
            </div>
            
            <div class="topbar-right">
                <div class="user-menu-container">
                    <button class="user-badge" id="userMenuBtn" type="button">
                        <div class="user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
                        <div class="user-info">
                            <strong><?= htmlspecialchars($userName) ?></strong>
                            <small><?= htmlspecialchars($roleName) ?></small>
                        </div>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="<?= $appUrl ?>/change-password" class="dropdown-item">Changer mon mot de passe</a>
                        <form method="POST" action="<?= $appUrl ?>/logout">
                            <?= \App\Core\Csrf::field() ?>
                            <button type="submit" class="dropdown-item">Se déconnecter</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div id="toast-container" class="toast-container"></div>

        <div class="content">
            <?= $content ?>
        </div>
    </main>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userBtn = document.getElementById('userMenuBtn');
            const userDropdown = document.getElementById('userDropdown');
            if (userBtn && userDropdown) {
                userBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    userDropdown.classList.toggle('show');
                });
                document.addEventListener('click', function(e) {
                    if (!userDropdown.contains(e.target) && !userBtn.contains(e.target)) {
                        userDropdown.classList.remove('show');
                    }
                });
            }

            const menuToggle = document.getElementById('menuToggle');
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (menuToggle && sidebar && overlay) {
                menuToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    overlay.classList.toggle('active');
                });
                overlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        });

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            
            let icon = '';
            if (type === 'success') icon = '✓';
            if (type === 'error') icon = '✕';
            if (type === 'warning') icon = '⚠';
            if (type === 'info') icon = 'ℹ';

            toast.innerHTML = `<span class="toast-icon">${icon}</span> <span class="toast-message">${message}</span>`;
            
            container.appendChild(toast);

            setTimeout(() => toast.classList.add('show'), 10);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }
    </script>
</body>
</html>
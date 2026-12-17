<?php
/** @var string $content */
$appUrl = \App\Core\Env::get('APP_URL');
$userName = \App\Core\Auth::userName();

$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$basePath = parse_url($appUrl, PHP_URL_PATH) ?? '';
$currentPath = str_replace($basePath, '', $requestUri);
$currentPath = '/' . trim($currentPath, '/');

$isActive = function(string $path) use ($currentPath) {
    return strpos($currentPath, $path) === 0;
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin — Hotel Manager</title>
    <link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css">
</head>
<body class="app-body" style="background: #F5F7FB;">

    <!-- SIDEBAR SUPER ADMIN -->
    <aside class="sidebar" style="background: #101D35;">
        <div class="sidebar-brand" style="border-bottom-color: rgba(255,255,255,0.05);">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
            </svg>
            <div>
                <h1 style="color: #fff;">Hotel<span style="color: #2563EB;">Manager</span></h1>
                <p style="color: #64748B;">Super Admin</p>
            </div>
        </div>

        <nav class="sidebar-nav" style="padding: 1.5rem 1rem;">
            <a href="<?= $appUrl ?>/admin/dashboard" class="nav-item <?= $isActive('/admin/dashboard') ? 'active' : '' ?>" style="<?= $isActive('/admin/dashboard') ? 'background: #2563EB;' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                <span>Vue Globale</span>
            </a>
            <a href="<?= $appUrl ?>/admin/hotels" class="nav-item <?= $isActive('/admin/hotels') ? 'active' : '' ?>" style="<?= $isActive('/admin/hotels') ? 'background: #2563EB;' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                <span>Hôtels</span>
            </a>
            <a href="<?= $appUrl ?>/admin/users" class="nav-item <?= $isActive('/admin/users') ? 'active' : '' ?>" style="<?= $isActive('/admin/users') ? 'background: #2563EB;' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                <span>Utilisateurs</span>
            </a>
            <a href="<?= $appUrl ?>/admin/subscriptions" class="nav-item <?= $isActive('/admin/subscriptions') ? 'active' : '' ?>" style="<?= $isActive('/admin/subscriptions') ? 'background: #2563EB;' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                <span>Abonnements</span>
            </a>
            <a href="<?= $appUrl ?>/admin/plans" class="nav-item <?= $isActive('/admin/plans') ? 'active' : '' ?>" style="<?= $isActive('/admin/plans') ? 'background: #2563EB;' : '' ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41 11 3H4v7l9.59 9.59a2 2 0 0 0 2.82 0l4.18-4.18a2 2 0 0 0 0-2.82z"></path><circle cx="7.5" cy="7.5" r="1" fill="currentColor"></circle></svg>
                <span>Forfaits</span>
            </a>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <header class="topbar" style="background: #fff; border-bottom-color: #E2E8F0;">
            <div class="topbar-left">
                <h2 class="topbar-title" style="color: #101D35;">Espace d'administration</h2>
            </div>
            
            <div class="topbar-right">
                <div class="user-menu-container">
                    <button class="user-badge" id="userMenuBtn" type="button" style="background: #F5F7FB;">
                        <div class="user-avatar" style="background: #2563EB;"><?= strtoupper(substr($userName, 0, 1)) ?></div>
                        <div class="user-info">
                            <strong style="color: #101D35;"><?= htmlspecialchars($userName) ?></strong>
                            <small style="color: #64748B;">Super Admin</small>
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

        <div class="content" style="background: #F5F7FB;">
            <?= $content ?>
        </div>
    </main>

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
        });

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const toast = document.createElement('div');
            toast.className = `toast toast-${type}`;
            let icon = type === 'success' ? '✓' : (type === 'error' ? '✕' : 'ℹ');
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
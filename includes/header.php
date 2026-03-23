<?php
/**
 * Shared HTML header / navigation
 * Variables to set before including:
 *   $pageTitle (string) — page title
 *   $bodyClass (string) — optional body class
 */

declare(strict_types=1);

// Config & lang already loaded by the calling page
$currentUser = currentUser();
$currentLang = currentLang();
$greeting    = __( greetingKey() );
$userName    = $currentUser ? htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') : '';
$userAvatar  = $currentUser ? htmlspecialchars($currentUser['avatar_emoji'] ?? '🧑', ENT_QUOTES) : '';
$pageTitle   = $pageTitle ?? __('app_name');
$bodyClass   = $bodyClass ?? '';

// Base path: use REQUEST_URI (always correct in both built-in server and Apache)
$_reqPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$_depth    = substr_count(trim($_reqPath, '/'), '/');
$basePath  = $_depth > 0 ? str_repeat('../', $_depth) : './';

?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" data-theme="dark">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="HabitTracker — Track your daily habits, build streaks, and reach your goals." />
    <meta name="theme-color" content="#0f0f1a" />
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES) ?> | <?= __('app_name') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= $basePath ?>assets/css/style.css" />
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🔥</text></svg>" />
</head>
<body class="<?= $bodyClass ?>">

<?php if ($currentUser): ?>
<!-- ============ NAVIGATION ============ -->
<nav class="navbar" id="navbar">
    <div class="nav-container">
        <!-- Logo -->
        <a href="<?= $basePath ?>pages/dashboard.php" class="nav-logo">
            <span class="logo-icon">🔥</span>
            <span class="logo-text"><?= __('app_name') ?></span>
        </a>

        <!-- Desktop Nav Links -->
        <div class="nav-links" id="navLinks">
            <a href="<?= $basePath ?>pages/dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span><?= __('dashboard') ?></span>
            </a>
            <a href="<?= $basePath ?>pages/profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
                <span class="nav-icon"><?= $userAvatar ?></span>
                <span><?= __('profile') ?></span>
            </a>
            <!-- Language Switcher -->
            <a href="<?= $basePath ?>api/switch_lang.php?lang=<?= $currentLang === 'tr' ? 'en' : 'tr' ?>" class="nav-link lang-btn" title="Switch language">
                <span class="nav-icon">🌐</span>
                <span><?= __('switch_to') ?></span>
            </a>
        </div>

        <!-- Right side -->
        <div class="nav-right">
            <a href="<?= $basePath ?>auth/logout.php" class="btn-logout" title="<?= __('logout') ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                <span class="sr-only"><?= __('logout') ?></span>
            </a>
            <!-- Hamburger -->
            <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</nav>
<div class="nav-overlay" id="navOverlay"></div>
<?php endif; ?>

<main class="main-content">

<?php
/**
 * index.php — Entry point
 * - Shows Login page (default)
 * - Shows Register page when ?page=register
 * - Redirects to dashboard if already logged in
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/lang.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect authenticated users
if (!empty($_SESSION['user'])) {
    redirect('pages/dashboard.php');
}

$lang    = loadLang();
$page    = $_GET['page'] ?? 'login';
$isLogin = $page !== 'register';

// Flash messages
$errors  = $_SESSION['auth_errors']  ?? ($_SESSION['reg_errors']  ?? []);
$oldData = $_SESSION['auth_old']     ?? ($_SESSION['reg_old']     ?? []);
unset($_SESSION['auth_errors'], $_SESSION['auth_old'], $_SESSION['reg_errors'], $_SESSION['reg_old']);

$currentUser = null; // no nav for auth pages
$pageTitle   = $isLogin ? __('login') : __('register');
$bodyClass   = 'auth-page';

include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <!-- Animated background blobs -->
    <div class="blob blob-1" aria-hidden="true"></div>
    <div class="blob blob-2" aria-hidden="true"></div>
    <div class="blob blob-3" aria-hidden="true"></div>

    <div class="auth-card glass-card">
        <!-- Logo -->
        <div class="auth-logo">
            <div class="auth-logo-icon">🔥</div>
            <h1 class="auth-app-name"><?= __('app_name') ?></h1>
            <p class="auth-subtitle"><?= $isLogin ? __('welcome_back') : __('join_us') ?></p>
        </div>

        <!-- Lang switch on auth page -->
        <div class="auth-lang-switch">
            <a href="?page=<?= $isLogin ? 'login' : 'register' ?>&amp;lang=<?= $currentLang === 'tr' ? 'en' : 'tr' ?>"
               onclick="event.preventDefault(); window.location='../api/switch_lang.php?lang=<?= $currentLang === 'tr' ? 'en' : 'tr' ?>';"
               class="btn-lang-sm">
               🌐 <?= __('switch_to') ?>
            </a>
        </div>

        <!-- General error -->
        <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($errors['general'], ENT_QUOTES) ?></div>
        <?php endif; ?>

        <?php if ($isLogin): ?>
        <!-- ======= LOGIN FORM ======= -->
        <form action="auth/login.php" method="POST" class="auth-form" id="loginForm" novalidate>
            <div class="form-group">
                <label for="login_email"><?= __('email') ?></label>
                <input type="email" id="login_email" name="email"
                       value="<?= htmlspecialchars($oldData['email'] ?? '', ENT_QUOTES) ?>"
                       placeholder="ornek@mail.com"
                       autocomplete="email" required />
                <?php if (!empty($errors['email'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="login_pass"><?= __('password') ?></label>
                <div class="input-wrap">
                    <input type="password" id="login_pass" name="password"
                           placeholder="••••••••"
                           autocomplete="current-password" required />
                    <button type="button" class="eye-toggle" data-target="login_pass" aria-label="Toggle password">
                        👁
                    </button>
                </div>
                <?php if (!empty($errors['password'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row form-check">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1" />
                    <span class="checkmark"></span>
                    <?= __('remember_me') ?>
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <span class="btn-text"><?= __('login') ?></span>
                <span class="btn-loader" hidden>⏳</span>
            </button>
        </form>

        <p class="auth-switch">
            <?= __('no_account') ?>
            <a href="?page=register"><?= __('create_account') ?></a>
        </p>

        <?php else: ?>
        <!-- ======= REGISTER FORM ======= -->
        <form action="auth/register.php" method="POST" class="auth-form" id="registerForm" novalidate>
            <div class="form-group">
                <label for="reg_name"><?= __('full_name') ?></label>
                <input type="text" id="reg_name" name="name"
                       value="<?= htmlspecialchars($oldData['name'] ?? '', ENT_QUOTES) ?>"
                       placeholder="Ada Lovelace"
                       autocomplete="name" required />
                <?php if (!empty($errors['name'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['name'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="reg_email"><?= __('email') ?></label>
                <input type="email" id="reg_email" name="email"
                       value="<?= htmlspecialchars($oldData['email'] ?? '', ENT_QUOTES) ?>"
                       placeholder="ornek@mail.com"
                       autocomplete="email" required />
                <?php if (!empty($errors['email'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="reg_pass"><?= __('password') ?></label>
                <div class="input-wrap">
                    <input type="password" id="reg_pass" name="password"
                           placeholder="Min 8 karakter"
                           autocomplete="new-password" required minlength="8"/>
                    <button type="button" class="eye-toggle" data-target="reg_pass" aria-label="Toggle password">👁</button>
                </div>
                <?php if (!empty($errors['password'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="reg_confirm"><?= __('confirm_password') ?></label>
                <div class="input-wrap">
                    <input type="password" id="reg_confirm" name="password_confirm"
                           placeholder="••••••••"
                           autocomplete="new-password" required />
                    <button type="button" class="eye-toggle" data-target="reg_confirm" aria-label="Toggle password">👁</button>
                </div>
                <?php if (!empty($errors['password_confirm'])): ?>
                <span class="form-error"><?= htmlspecialchars($errors['password_confirm'], ENT_QUOTES) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label><?= __('language') ?></label>
                <div class="lang-radio-group">
                    <label class="radio-label <?= ($oldData['language'] ?? 'tr') === 'tr' ? 'checked' : '' ?>">
                        <input type="radio" name="language" value="tr" <?= ($oldData['language'] ?? 'tr') === 'tr' ? 'checked' : '' ?> />
                        🇹🇷 Türkçe
                    </label>
                    <label class="radio-label <?= ($oldData['language'] ?? '') === 'en' ? 'checked' : '' ?>">
                        <input type="radio" name="language" value="en" <?= ($oldData['language'] ?? '') === 'en' ? 'checked' : '' ?> />
                        🇬🇧 English
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="regSubmit">
                <span class="btn-text"><?= __('create_account') ?></span>
            </button>
        </form>

        <p class="auth-switch">
            <?= __('have_account') ?>
            <a href="?page=login"><?= __('login') ?></a>
        </p>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

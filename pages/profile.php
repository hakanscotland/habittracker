<?php
/**
 * Profile Page
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

$lang   = loadLang();
$user   = $_SESSION['user'];
$userId = (int)$user['id'];
$pdo    = getDB();

$flashMsg   = $_SESSION['flash'] ?? null;
$flashType  = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_type']);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Update profile ──────────────────────────────────────────
    if ($action === 'update_profile') {
        $name     = sanitize($_POST['name'] ?? '');
        $avatar   = mb_substr(sanitize($_POST['avatar_emoji'] ?? '🧑'), 0, 5);
        $language = in_array($_POST['language'] ?? '', ['tr','en']) ? $_POST['language'] : 'tr';

        if ($name !== '') {
            $pdo->prepare("UPDATE users SET name = ?, avatar_emoji = ?, language = ? WHERE id = ?")
                ->execute([$name, $avatar, $language, $userId]);

            $_SESSION['user']['name']          = $name;
            $_SESSION['user']['avatar_emoji']  = $avatar;
            $_SESSION['user']['language']      = $language;
            $_SESSION['lang']                  = $language;

            $_SESSION['flash']      = __('profile_updated');
            $_SESSION['flash_type'] = 'success';
        }
        redirect('profile.php');
    }

    // ── Change password ─────────────────────────────────────────
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $dbUser = $pdo->prepare("SELECT password FROM users WHERE id = ?")->execute([$userId]);
        $row    = $pdo->prepare("SELECT password FROM users WHERE id = ?")->execute(defined('y') ? [$userId] : [$userId]);

        // Re-fetch
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();

        if (!password_verify($current, $row['password'])) {
            $_SESSION['flash']      = __('err_invalid_creds');
            $_SESSION['flash_type'] = 'error';
        } elseif (strlen($new) < 8) {
            $_SESSION['flash']      = __('err_pass_short');
            $_SESSION['flash_type'] = 'error';
        } elseif ($new !== $confirm) {
            $_SESSION['flash']      = __('err_pass_mismatch');
            $_SESSION['flash_type'] = 'error';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $userId]);
            $_SESSION['flash']      = __('pass_updated');
            $_SESSION['flash_type'] = 'success';
        }
        redirect('profile.php');
    }

    // ── Delete account ─────────────────────────────────────────
    if ($action === 'delete_account') {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
        session_destroy();
        setcookie('ht_token', '', time() - 3600, '/', '', false, true);
        redirect('../index.php');
    }
}

// Reload fresh user from DB
$stmt = $pdo->prepare("SELECT id, name, email, language, avatar_emoji, timezone, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$dbUser = $stmt->fetch();

// Stats
$habitCount = (int)$pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id = ?")->execute([$userId]) ?: 0;
$stmtHC = $pdo->prepare("SELECT COUNT(*) FROM habits WHERE user_id = ?");
$stmtHC->execute([$userId]);
$habitCount = (int)$stmtHC->fetchColumn();

$stmtLC = $pdo->prepare("SELECT COUNT(*) FROM habit_logs WHERE user_id = ?");
$stmtLC->execute([$userId]);
$totalLogs = (int)$stmtLC->fetchColumn();

$pageTitle = __('my_profile');
$bodyClass = 'profile-page';

$avatarOptions = ['🧑','👨','👩','🧔','👦','👧','🧓','👴','👵','🦸','🦹','🧙','🧝','🧟','🧛'];

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container profile-container">

    <h1 class="page-title"><?= __('my_profile') ?></h1>

    <?php if ($flashMsg): ?>
    <div class="alert alert-<?= $flashType === 'success' ? 'success' : 'error' ?>" role="alert">
        <?= htmlspecialchars($flashMsg, ENT_QUOTES) ?>
    </div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- ===== Profile card ===== -->
        <section class="profile-card glass-card">
            <div class="profile-avatar-wrap">
                <div class="profile-avatar" id="avatarDisplay"><?= htmlspecialchars($dbUser['avatar_emoji'], ENT_QUOTES) ?></div>
                <button class="btn btn-sm btn-ghost" id="changeAvatarBtn"><?= __('change_avatar') ?></button>
                <!-- Avatar picker -->
                <div class="avatar-picker" id="avatarPicker" hidden>
                    <?php foreach ($avatarOptions as $av): ?>
                    <button type="button" class="avatar-opt" data-avatar="<?= $av ?>"><?= $av ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="profile-info">
                <h2 class="profile-name"><?= htmlspecialchars($dbUser['name'], ENT_QUOTES) ?></h2>
                <p class="profile-email"><?= htmlspecialchars($dbUser['email'], ENT_QUOTES) ?></p>
                <p class="profile-joined">📅 <?= date('d M Y', strtotime($dbUser['created_at'])) ?></p>
                <div class="profile-stats-mini">
                    <span>📋 <?= $habitCount ?> <?= __('active_habits') ?></span>
                    <span>✅ <?= $totalLogs ?> <?= __('completed') ?></span>
                </div>
            </div>
        </section>

        <!-- ===== Edit profile form ===== -->
        <section class="settings-card glass-card">
            <h2 class="settings-title"><?= __('update_profile') ?></h2>
            <form action="profile.php" method="POST" id="profileForm">
                <input type="hidden" name="action" value="update_profile" />
                <input type="hidden" name="avatar_emoji" id="avatarInput" value="<?= htmlspecialchars($dbUser['avatar_emoji'], ENT_QUOTES) ?>" />

                <div class="form-group">
                    <label for="prof_name"><?= __('full_name') ?></label>
                    <input type="text" id="prof_name" name="name"
                           value="<?= htmlspecialchars($dbUser['name'], ENT_QUOTES) ?>" required />
                </div>

                <div class="form-group">
                    <label><?= __('language') ?></label>
                    <div class="lang-radio-group">
                        <label class="radio-label <?= $dbUser['language'] === 'tr' ? 'checked' : '' ?>">
                            <input type="radio" name="language" value="tr" <?= $dbUser['language'] === 'tr' ? 'checked' : '' ?> />
                            🇹🇷 Türkçe
                        </label>
                        <label class="radio-label <?= $dbUser['language'] === 'en' ? 'checked' : '' ?>">
                            <input type="radio" name="language" value="en" <?= $dbUser['language'] === 'en' ? 'checked' : '' ?> />
                            🇬🇧 English
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><?= __('update_profile') ?></button>
            </form>
        </section>

        <!-- ===== Change password ===== -->
        <section class="settings-card glass-card">
            <h2 class="settings-title"><?= __('change_password') ?></h2>
            <form action="profile.php" method="POST">
                <input type="hidden" name="action" value="change_password" />

                <div class="form-group">
                    <label for="cur_pass"><?= __('current_password') ?></label>
                    <div class="input-wrap">
                        <input type="password" id="cur_pass" name="current_password" required />
                        <button type="button" class="eye-toggle" data-target="cur_pass">👁</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="new_pass"><?= __('new_password') ?></label>
                    <div class="input-wrap">
                        <input type="password" id="new_pass" name="new_password" minlength="8" required />
                        <button type="button" class="eye-toggle" data-target="new_pass">👁</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="conf_pass"><?= __('confirm_password') ?></label>
                    <div class="input-wrap">
                        <input type="password" id="conf_pass" name="confirm_password" required />
                        <button type="button" class="eye-toggle" data-target="conf_pass">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><?= __('change_password') ?></button>
            </form>
        </section>

        <!-- ===== Danger zone ===== -->
        <section class="settings-card glass-card danger-card">
            <h2 class="settings-title danger-title">⚠️ <?= __('danger_zone') ?></h2>
            <p class="danger-msg"><?= __('delete_account_msg') ?></p>
            <form action="profile.php" method="POST"
                  onsubmit="return confirm('<?= __('delete_account_msg') ?> Are you sure?');">
                <input type="hidden" name="action" value="delete_account" />
                <button type="submit" class="btn btn-danger"><?= __('delete_account') ?></button>
            </form>
        </section>

    </div>
</div>

<script>
// Profile avatar picker
const changeAvatarBtn = document.getElementById('changeAvatarBtn');
const avatarPicker    = document.getElementById('avatarPicker');
const avatarDisplay   = document.getElementById('avatarDisplay');
const avatarInput     = document.getElementById('avatarInput');

if (changeAvatarBtn) {
    changeAvatarBtn.addEventListener('click', () => {
        avatarPicker.hidden = !avatarPicker.hidden;
    });
    avatarPicker.querySelectorAll('.avatar-opt').forEach(btn => {
        btn.addEventListener('click', () => {
            const av = btn.dataset.avatar;
            avatarDisplay.textContent = av;
            avatarInput.value = av;
            avatarPicker.hidden = true;
        });
    });
}

// Radio label visual toggle
document.querySelectorAll('.radio-label input[type=radio]').forEach(radio => {
    radio.addEventListener('change', () => {
        radio.closest('.lang-radio-group').querySelectorAll('.radio-label').forEach(l => l.classList.remove('checked'));
        radio.closest('.radio-label').classList.add('checked');
    });
});

// Eye toggle
document.querySelectorAll('.eye-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const inp = document.getElementById(btn.dataset.target);
        if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
    });
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

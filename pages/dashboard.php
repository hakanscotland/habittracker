<?php
/**
 * Dashboard — main habit tracking page
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

$lang = loadLang();
$user = $_SESSION['user'];

// Load habits with streak data (server-side for initial render)
$pdo    = getDB();
$habits = getUserHabitsWithStreaks((int)$user['id'], $pdo);

// Stats summary
$totalHabits    = count($habits);
$completedToday = count(array_filter($habits, fn($h) => $h['checked_today']));
$bestStreak     = $totalHabits ? max(array_column($habits, 'current_streak')) : 0;
$totalStreakDays = $totalHabits ? array_sum(array_column($habits, 'current_streak')) : 0;
$todayPct       = $totalHabits ? round(($completedToday / $totalHabits) * 100) : 0;

$pageTitle = __('dashboard');
$bodyClass = 'dashboard-page';

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container dashboard-container">

    <!-- ===== Hero greeting ===== -->
    <section class="dashboard-hero">
        <div class="hero-text">
            <h1 class="hero-greeting">
                <?= __( greetingKey() ) ?>, <span class="hero-name"><?= htmlspecialchars($user['name'], ENT_QUOTES) ?></span> <?= htmlspecialchars($user['avatar_emoji'] ?? '🧑', ENT_QUOTES) ?>
            </h1>
            <p class="hero-sub"><?= __('todays_progress') ?></p>
        </div>
        <!-- Today progress ring -->
        <div class="today-ring-wrap" aria-label="<?= $todayPct ?>% <?= __('completed') ?>">
            <svg class="today-ring" viewBox="0 0 120 120" width="120" height="120">
                <circle class="ring-bg"  cx="60" cy="60" r="50" />
                <circle class="ring-fill" cx="60" cy="60" r="50"
                        stroke-dasharray="<?= round(314 * $todayPct / 100, 1) ?> 314"
                        style="stroke: var(--primary);" />
            </svg>
            <div class="ring-label">
                <span class="ring-pct"><?= $todayPct ?>%</span>
                <span class="ring-sub"><?= __('completed') ?></span>
            </div>
        </div>
    </section>

    <!-- ===== Stats cards ===== -->
    <section class="stats-grid" aria-label="Statistics">
        <div class="stat-card glass-card">
            <div class="stat-icon">📋</div>
            <div class="stat-body">
                <span class="stat-value"><?= $totalHabits ?></span>
                <span class="stat-label"><?= __('active_habits') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">✅</div>
            <div class="stat-body">
                <span class="stat-value"><?= $completedToday ?></span>
                <span class="stat-label"><?= __('completed_today') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-body">
                <span class="stat-value"><?= $bestStreak ?></span>
                <span class="stat-label"><?= __('best_streak') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">⚡</div>
            <div class="stat-body">
                <span class="stat-value"><?= $totalStreakDays ?></span>
                <span class="stat-label"><?= __('total_streaks') ?></span>
            </div>
        </div>
    </section>

    <!-- ===== Habits section ===== -->
    <section class="habits-section">
        <div class="section-header">
            <h2 class="section-title"><?= __('my_habits') ?></h2>
            <button class="btn btn-primary btn-sm" id="addHabitBtn" aria-haspopup="dialog">
                <span class="btn-icon">＋</span> <?= __('add_habit') ?>
            </button>
        </div>

        <?php if (empty($habits)): ?>
        <!-- Empty state -->
        <div class="empty-state glass-card">
            <div class="empty-emoji" role="img" aria-label="Empty">🌱</div>
            <h3><?= __('no_habits') ?></h3>
            <p><?= __('start_first') ?></p>
            <button class="btn btn-primary" id="addHabitBtnEmpty" aria-haspopup="dialog">
                <?= __('add_first_habit') ?>
            </button>
        </div>

        <?php else: ?>
        <!-- Habit cards grid -->
        <div class="habits-grid" id="habitsGrid">
            <?php foreach ($habits as $habit): ?>
            <?php
                $pct      = (int)$habit['progress_pct'];
                $done     = (bool)$habit['checked_today'];
                $streak   = (int)$habit['current_streak'];
                $longest  = (int)$habit['longest_streak'];
                $target   = (int)$habit['target_days'];
                $habitId  = (int)$habit['id'];
                $color    = htmlspecialchars($habit['color'], ENT_QUOTES);
                $icon     = htmlspecialchars($habit['icon'], ENT_QUOTES);
                $name     = htmlspecialchars($habit['name'], ENT_QUOTES);
            ?>
            <article class="habit-card glass-card <?= $done ? 'done' : '' ?>"
                     data-id="<?= $habitId ?>"
                     data-name="<?= $name ?>"
                     data-icon="<?= $icon ?>"
                     data-color="<?= $color ?>"
                     data-target="<?= $target ?>"
                     style="--habit-color: <?= $color ?>;">

                <!-- Card header -->
                <div class="habit-header">
                    <div class="habit-icon" style="background: <?= $color ?>22;"><?= $icon ?></div>
                    <div class="habit-title-wrap">
                        <h3 class="habit-name"><?= $name ?></h3>
                        <span class="habit-target"><?= __('target') ?>: <?= $target ?> <?= __('days') ?></span>
                    </div>
                    <div class="habit-actions">
                        <button class="icon-btn edit-btn" data-id="<?= $habitId ?>" title="<?= __('edit') ?>">✏️</button>
                        <button class="icon-btn delete-btn" data-id="<?= $habitId ?>" title="<?= __('delete') ?>">🗑️</button>
                    </div>
                </div>

                <!-- Streak badges -->
                <div class="streak-row">
                    <div class="streak-badge <?= $streak > 0 ? 'active' : '' ?>">
                        <span class="streak-flame <?= $streak >= 7 ? 'mega-flame' : '' ?>">🔥</span>
                        <span class="streak-num"><?= $streak ?></span>
                        <span class="streak-label"><?= __('current_streak') ?></span>
                    </div>
                    <div class="streak-badge">
                        <span class="streak-flame">🏆</span>
                        <span class="streak-num"><?= $longest ?></span>
                        <span class="streak-label"><?= __('longest_streak') ?></span>
                    </div>
                </div>

                <!-- Progress bar -->
                <div class="progress-wrap" aria-label="<?= $pct ?>%">
                    <div class="progress-header">
                        <span><?= __('progress') ?></span>
                        <span class="progress-pct"><?= $pct ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $pct ?>%; background: <?= $color ?>;"></div>
                    </div>
                </div>

                <!-- Action row -->
                <div class="habit-footer">
                    <a href="habit-detail.php?id=<?= $habitId ?>" class="btn btn-sm btn-ghost"><?= __('details') ?></a>
                    <button class="btn btn-sm checkin-btn <?= $done ? 'btn-done' : 'btn-primary' ?>"
                            data-id="<?= $habitId ?>"
                            <?= $done ? 'data-done="1"' : '' ?>>
                        <?= $done ? __('completed') : __('complete_today') ?>
                    </button>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
</div>

<!-- ========== ADD / EDIT HABIT MODAL ========== -->
<dialog class="modal" id="habitModal" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-inner glass-card">
        <div class="modal-header">
            <h2 class="modal-title" id="modalTitle"><?= __('add_habit') ?></h2>
            <button class="modal-close" id="modalClose" aria-label="<?= __('cancel') ?>">✕</button>
        </div>

        <form id="habitForm" novalidate>
            <input type="hidden" id="habitId" name="id" value="" />

            <div class="form-group">
                <label for="habitName"><?= __('habit_name') ?></label>
                <input type="text" id="habitName" name="name"
                       placeholder="<?= __('habit_name_ph') ?>"
                       maxlength="100" required />
                <span class="form-error" id="nameError"></span>
            </div>

            <div class="form-row">
                <div class="form-group flex-1">
                    <label for="habitIcon"><?= __('habit_icon') ?></label>
                    <input type="text" id="habitIcon" name="icon" value="⭐" maxlength="5" class="emoji-input" />
                </div>
                <div class="form-group flex-1">
                    <label for="habitColor"><?= __('habit_color') ?></label>
                    <input type="color" id="habitColor" name="color" value="#6366f1" class="color-picker" />
                </div>
            </div>

            <!-- Emoji quick picks -->
            <div class="emoji-picker">
                <?php foreach (['💪','📚','💧','🧘','🏃','🎯','✍️','🎵','🥗','😴','🌿','🧠','☕','🏋️','🚴'] as $e): ?>
                <button type="button" class="emoji-pick" data-emoji="<?= $e ?>"><?= $e ?></button>
                <?php endforeach; ?>
            </div>

            <div class="form-group">
                <label for="habitTarget"><?= __('habit_target') ?></label>
                <div class="target-row">
                    <?php foreach ([7, 21, 30, 66, 100] as $t): ?>
                    <button type="button" class="target-chip <?= $t === 30 ? 'active' : '' ?>" data-days="<?= $t ?>"><?= $t ?></button>
                    <?php endforeach; ?>
                    <input type="number" id="habitTarget" name="target_days" value="30" min="1" max="365" class="target-input" />
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" id="modalCancel"><?= __('cancel') ?></button>
                <button type="submit" class="btn btn-primary" id="habitSave"><?= __('save') ?></button>
            </div>
        </form>
    </div>
</dialog>

<!-- Delete confirm -->
<dialog class="modal modal-sm" id="deleteModal" aria-modal="true">
    <div class="modal-inner glass-card">
        <div class="modal-header">
            <h2 class="modal-title"><?= __('delete') ?> 🗑️</h2>
        </div>
        <p class="modal-msg"><?= __('confirm_delete') ?></p>
        <div class="modal-footer">
            <button class="btn btn-ghost" id="deleteCancelBtn"><?= __('cancel') ?></button>
            <button class="btn btn-danger" id="deleteConfirmBtn"><?= __('delete') ?></button>
        </div>
    </div>
</dialog>

<!-- Lang data for JS -->
<script>
window.HT = {
    lang: <?= json_encode([
        'complete_today'  => __('complete_today'),
        'completed'       => __('completed'),
        'err_server'      => __('err_server'),
        'confirm_delete'  => __('confirm_delete'),
        'add_habit'       => __('add_habit'),
        'edit_habit'      => __('edit_habit'),
        'goal_reached'    => __('goal_reached'),
        'save'            => __('save'),
    ], JSON_UNESCAPED_UNICODE) ?>,
    apiBase: '<?= dirname($_SERVER['SCRIPT_NAME']) ?>',
};
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

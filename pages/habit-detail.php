<?php
/**
 * Habit Detail Page
 * /pages/habit-detail.php?id=X
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

$lang    = loadLang();
$user    = $_SESSION['user'];
$userId  = (int)$user['id'];
$habitId = (int)($_GET['id'] ?? 0);

$pdo = getDB();

// Verify ownership
$stmt = $pdo->prepare("SELECT * FROM habits WHERE id = ? AND user_id = ?");
$stmt->execute([$habitId, $userId]);
$habit = $stmt->fetch();

if (!$habit) {
    redirect('dashboard.php');
}

// Logs — last 365 days for heatmap
$since   = date('Y-m-d', strtotime('-364 days'));
$logStmt = $pdo->prepare("SELECT log_date FROM habit_logs WHERE habit_id = ? AND log_date >= ? ORDER BY log_date DESC");
$logStmt->execute([$habitId, $since]);
$allDates    = $logStmt->fetchAll(PDO::FETCH_COLUMN);
$streak      = calculateStreak($allDates);
$heatmapMap  = array_fill_keys($allDates, 1);

// Stats
$createdDt   = new DateTime($habit['created_at']);
$today       = new DateTime();
$daysSince   = max(1, (int)$createdDt->diff($today)->days + 1);
$totalLogs   = count($allDates);
$successRate = min(100, round(($totalLogs / $daysSince) * 100, 1));

// Achievements
$achStmt  = $pdo->prepare("SELECT type, earned_at FROM achievements WHERE habit_id = ? ORDER BY earned_at ASC");
$achStmt->execute([$habitId]);
$achievements = $achStmt->fetchAll();

// Weekly chart data (last 7 weeks)
$weeklyData = [];
for ($w = 6; $w >= 0; $w--) {
    $weekStart = date('Y-m-d', strtotime("-$w weeks monday"));
    $count = 0;
    for ($d = 0; $d < 7; $d++) {
        $day = date('Y-m-d', strtotime($weekStart . " +$d days"));
        if (isset($heatmapMap[$day])) $count++;
    }
    $weeklyData[] = ['week' => date('d M', strtotime($weekStart)), 'count' => $count];
}

$pageTitle = htmlspecialchars($habit['name'], ENT_QUOTES);
$bodyClass = 'detail-page';
$badges    = badgeConfig();

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container detail-container">

    <!-- Back link -->
    <a href="dashboard.php" class="back-link">
        ← <?= __('back') ?>
    </a>

    <!-- Habit hero -->
    <section class="detail-hero glass-card" style="--habit-color: <?= htmlspecialchars($habit['color']) ?>;">
        <div class="detail-icon" style="background: <?= htmlspecialchars($habit['color']) ?>22;">
            <?= htmlspecialchars($habit['icon']) ?>
        </div>
        <div class="detail-meta">
            <h1 class="detail-title"><?= htmlspecialchars($habit['name']) ?></h1>
            <p class="detail-since"><?= __('started_on') ?>: <?= date('d M Y', strtotime($habit['created_at'])) ?></p>
            <p class="detail-target"><?= __('target') ?>: <?= (int)$habit['target_days'] ?> <?= __('days') ?></p>
        </div>
    </section>

    <!-- Stats row -->
    <section class="detail-stats stats-grid">
        <div class="stat-card glass-card">
            <div class="stat-icon">🔥</div>
            <div class="stat-body">
                <span class="stat-value"><?= $streak['current'] ?></span>
                <span class="stat-label"><?= __('current_streak') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">🏆</div>
            <div class="stat-body">
                <span class="stat-value"><?= $streak['longest'] ?></span>
                <span class="stat-label"><?= __('longest_streak') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">📅</div>
            <div class="stat-body">
                <span class="stat-value"><?= $totalLogs ?></span>
                <span class="stat-label"><?= __('total_completions') ?></span>
            </div>
        </div>
        <div class="stat-card glass-card">
            <div class="stat-icon">🎯</div>
            <div class="stat-body">
                <span class="stat-value"><?= $successRate ?>%</span>
                <span class="stat-label"><?= __('success_rate') ?></span>
            </div>
        </div>
    </section>

    <!-- Activity heatmap -->
    <section class="heatmap-section glass-card">
        <h2 class="section-title"><?= __('activity_heatmap') ?></h2>
        <div class="heatmap-wrap" id="heatmapContainer"
             data-dates="<?= htmlspecialchars(json_encode(array_keys($heatmapMap)), ENT_QUOTES) ?>"
             data-color="<?= htmlspecialchars($habit['color'], ENT_QUOTES) ?>">
        </div>
        <div class="heatmap-legend">
            <span><?= __('days') ?></span>
            <div class="legend-boxes">
                <div class="legend-box" style="opacity:.15; background: <?= htmlspecialchars($habit['color']) ?>"></div>
                <div class="legend-box" style="opacity:.4; background: <?= htmlspecialchars($habit['color']) ?>"></div>
                <div class="legend-box" style="opacity:.7; background: <?= htmlspecialchars($habit['color']) ?>"></div>
                <div class="legend-box" style="opacity:1; background: <?= htmlspecialchars($habit['color']) ?>"></div>
            </div>
        </div>
    </section>

    <!-- Weekly bar chart -->
    <section class="chart-section glass-card">
        <h2 class="section-title"><?= __('weekly_progress') ?></h2>
        <div class="bar-chart" id="weeklyChart">
            <?php foreach ($weeklyData as $w): ?>
            <div class="bar-group">
                <div class="bar-col">
                    <div class="bar-fill" style="height: <?= $w['count'] > 0 ? ($w['count'] / 7 * 100) : 0 ?>%; background: <?= htmlspecialchars($habit['color']) ?>;"></div>
                </div>
                <span class="bar-label"><?= htmlspecialchars($w['week']) ?></span>
                <span class="bar-val"><?= $w['count'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Achievements / Badges -->
    <section class="badges-section glass-card">
        <h2 class="section-title"><?= __('badges_earned') ?></h2>
        <?php if (empty($achievements)): ?>
        <p class="empty-badges"><?= __('no_badges') ?></p>
        <?php else: ?>
        <div class="badges-grid">
            <?php foreach ($achievements as $ach):
                $cfg = $badges[$ach['type']] ?? null;
                if (!$cfg) continue;
            ?>
            <div class="badge-card earned">
                <div class="badge-icon"><?= $cfg['icon'] ?></div>
                <div class="badge-info">
                    <span class="badge-name"><?= __($cfg['label_key']) ?></span>
                    <span class="badge-desc"><?= __($cfg['desc_key']) ?></span>
                    <span class="badge-date"><?= date('d M Y', strtotime($ach['earned_at'])) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Locked badges -->
        <?php
        $earnedTypes = array_column($achievements, 'type');
        $locked = array_diff(['7day','30day','100day'], $earnedTypes);
        ?>
        <?php if (!empty($locked)): ?>
        <div class="badges-grid badges-locked">
            <?php foreach ($locked as $type):
                $cfg = $badges[$type] ?? null;
                if (!$cfg) continue;
            ?>
            <div class="badge-card locked">
                <div class="badge-icon" style="filter: grayscale(1) opacity(.4);"><?= $cfg['icon'] ?></div>
                <div class="badge-info">
                    <span class="badge-name"><?= __($cfg['label_key']) ?></span>
                    <span class="badge-desc"><?= __($cfg['desc_key']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </section>

</div>

<script>
window.HABIT_DETAIL = {
    habitId: <?= $habitId ?>,
    color: '<?= htmlspecialchars($habit['color'], ENT_QUOTES) ?>',
};
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>

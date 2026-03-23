<?php
/**
 * Stats API — habit detail data (heatmap + weekly chart)
 * GET /api/stats.php?habit_id=X
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

$lang    = loadLang();
$user    = $_SESSION['user'];
$userId  = (int)$user['id'];
$pdo     = getDB();
$habitId = (int)($_GET['habit_id'] ?? 0);

if ($habitId <= 0) {
    jsonResponse(['success' => false, 'message' => __('err_required')], 422);
}

// Verify ownership
$check = $pdo->prepare("SELECT * FROM habits WHERE id = ? AND user_id = ?");
$check->execute([$habitId, $userId]);
$habit = $check->fetch();
if (!$habit) {
    jsonResponse(['success' => false, 'message' => __('err_forbidden')], 403);
}

try {
    // Last 365 days of logs (for heatmap)
    $since = date('Y-m-d', strtotime('-364 days'));
    $stmt  = $pdo->prepare(
        "SELECT log_date FROM habit_logs WHERE habit_id = ? AND log_date >= ? ORDER BY log_date DESC"
    );
    $stmt->execute([$habitId, $since]);
    $allDates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $streak = calculateStreak($allDates);

    // Build date → count map (count is always 1 per day)
    $heatmapData = [];
    foreach ($allDates as $d) {
        $heatmapData[$d] = 1;
    }

    // Weekly summary — last 7 weeks (7 * 7 = 49 days)
    $weeklyData = [];
    for ($w = 6; $w >= 0; $w--) {
        $weekStart = date('Y-m-d', strtotime("-$w weeks monday"));
        // Just count days in that week
        $count = 0;
        for ($d = 0; $d < 7; $d++) {
            $day = date('Y-m-d', strtotime($weekStart . " +$d days"));
            if (isset($heatmapData[$day])) $count++;
        }
        $weeklyData[] = [
            'week'  => date('d M', strtotime($weekStart)),
            'count' => $count,
        ];
    }

    // Success rate: total logs / days since created
    $createdAt  = new DateTime($habit['created_at']);
    $today      = new DateTime();
    $daysSince  = max(1, (int)$createdAt->diff($today)->days + 1);
    $totalLogs  = count($allDates);
    $successRate = min(100, round(($totalLogs / $daysSince) * 100, 1));

    // Achievements earned
    $achStmt = $pdo->prepare("SELECT type, earned_at FROM achievements WHERE habit_id = ? ORDER BY earned_at ASC");
    $achStmt->execute([$habitId]);
    $achievements = $achStmt->fetchAll();

    jsonResponse([
        'success'      => true,
        'habit'        => $habit,
        'heatmap'      => $heatmapData,
        'weekly'       => $weeklyData,
        'streak'       => $streak,
        'total_logs'   => $totalLogs,
        'success_rate' => $successRate,
        'achievements' => $achievements,
    ]);

} catch (PDOException $e) {
    jsonResponse(['success' => false, 'message' => __('err_server')], 500);
}

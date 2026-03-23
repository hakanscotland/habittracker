<?php
/**
 * Daily Check-in API
 * POST   /api/checkin.php { habit_id }  → mark habit done today
 * DELETE /api/checkin.php?habit_id=X    → un-check today
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

$lang   = loadLang();
$user   = $_SESSION['user'];
$userId = (int)$user['id'];
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$today  = date('Y-m-d');

// ---------------------------------------------------
// POST — check-in
// ---------------------------------------------------
if ($method === 'POST') {
    $body    = json_decode(file_get_contents('php://input'), true) ?? [];
    $habitId = (int)($body['habit_id'] ?? $_POST['habit_id'] ?? 0);

    if ($habitId <= 0) {
        jsonResponse(['success' => false, 'message' => __('err_required')], 422);
    }

    // Verify habit belongs to user
    $check = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $check->execute([$habitId, $userId]);
    if (!$check->fetch()) {
        jsonResponse(['success' => false, 'message' => __('err_forbidden')], 403);
    }

    // Check already done today
    $dup = $pdo->prepare("SELECT id FROM habit_logs WHERE habit_id = ? AND log_date = ?");
    $dup->execute([$habitId, $today]);
    if ($dup->fetch()) {
        jsonResponse(['success' => false, 'message' => __('err_duplicate_log')], 409);
    }

    try {
        $pdo->prepare("INSERT INTO habit_logs (habit_id, user_id, log_date) VALUES (?, ?, ?)")
            ->execute([$habitId, $userId, $today]);

        // Recalculate streak
        $logStmt = $pdo->prepare("SELECT log_date FROM habit_logs WHERE habit_id = ? ORDER BY log_date DESC");
        $logStmt->execute([$habitId]);
        $dates  = $logStmt->fetchAll(PDO::FETCH_COLUMN);
        $streak = calculateStreak($dates);

        // Check for new achievements
        $newBadges = checkAchievements($habitId, $userId, $streak['current'], $pdo);

        jsonResponse([
            'success'        => true,
            'current_streak' => $streak['current'],
            'longest_streak' => $streak['longest'],
            'new_badges'     => $newBadges,
            'total_logs'     => count($dates),
        ]);

    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

// ---------------------------------------------------
// DELETE — undo today's check-in
// ---------------------------------------------------
if ($method === 'DELETE') {
    $habitId = (int)($_GET['habit_id'] ?? 0);

    if ($habitId <= 0) {
        jsonResponse(['success' => false, 'message' => __('err_required')], 422);
    }

    // Verify ownership
    $check = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
    $check->execute([$habitId, $userId]);
    if (!$check->fetch()) {
        jsonResponse(['success' => false, 'message' => __('err_forbidden')], 403);
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM habit_logs WHERE habit_id = ? AND log_date = ? AND user_id = ?");
        $stmt->execute([$habitId, $today, $userId]);

        // Recalculate streak after un-check
        $logStmt = $pdo->prepare("SELECT log_date FROM habit_logs WHERE habit_id = ? ORDER BY log_date DESC");
        $logStmt->execute([$habitId]);
        $dates  = $logStmt->fetchAll(PDO::FETCH_COLUMN);
        $streak = calculateStreak($dates);

        jsonResponse([
            'success'        => true,
            'current_streak' => $streak['current'],
            'longest_streak' => $streak['longest'],
            'total_logs'     => count($dates),
        ]);

    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);

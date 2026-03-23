<?php
/**
 * Habits CRUD API
 * GET    /api/habits.php           → list user habits with streaks
 * POST   /api/habits.php           → create new habit
 * PUT    /api/habits.php           → update habit
 * DELETE /api/habits.php?id=X      → delete habit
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

// ---------------------------------------------------
// GET — list habits with streaks
// ---------------------------------------------------
if ($method === 'GET') {
    try {
        $habits = getUserHabitsWithStreaks($userId, $pdo);
        jsonResponse(['success' => true, 'habits' => $habits]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

// ---------------------------------------------------
// POST — create habit
// ---------------------------------------------------
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];
    // Also accept form data
    if (empty($body)) $body = $_POST;

    $name   = sanitize($body['name']   ?? '');
    $icon   = mb_substr(sanitize($body['icon']   ?? '⭐'), 0, 5);
    $color  = preg_match('/^#[0-9a-fA-F]{6}$/', $body['color'] ?? '') ? $body['color'] : '#6366f1';
    $target = max(1, min(365, (int)($body['target_days'] ?? 30)));

    if ($name === '') {
        jsonResponse(['success' => false, 'message' => __('err_required')], 422);
    }

    try {
        // Get max sort_order
        $sortStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM habits WHERE user_id = ?");
        $sortStmt->execute([$userId]);
        $sortOrder = (int)$sortStmt->fetchColumn();

        $stmt = $pdo->prepare(
            "INSERT INTO habits (user_id, name, icon, color, target_days, sort_order) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$userId, $name, $icon, $color, $target, $sortOrder]);
        $newId = (int)$pdo->lastInsertId();

        $fetch = $pdo->prepare("SELECT * FROM habits WHERE id = ?");
        $fetch->execute([$newId]);
        $habit = $fetch->fetch();
        $habit['current_streak'] = 0;
        $habit['longest_streak'] = 0;
        $habit['total_logs']     = 0;
        $habit['checked_today']  = false;
        $habit['progress_pct']   = 0;

        jsonResponse(['success' => true, 'habit' => $habit]);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

// ---------------------------------------------------
// PUT — update habit
// ---------------------------------------------------
if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $id     = (int)($body['id'] ?? 0);
    $name   = sanitize($body['name']   ?? '');
    $icon   = mb_substr(sanitize($body['icon'] ?? '⭐'), 0, 5);
    $color  = preg_match('/^#[0-9a-fA-F]{6}$/', $body['color'] ?? '') ? $body['color'] : '#6366f1';
    $target = max(1, min(365, (int)($body['target_days'] ?? 30)));

    if ($id <= 0 || $name === '') {
        jsonResponse(['success' => false, 'message' => __('err_required')], 422);
    }

    try {
        // Verify ownership
        $check = $pdo->prepare("SELECT id FROM habits WHERE id = ? AND user_id = ?");
        $check->execute([$id, $userId]);
        if (!$check->fetch()) {
            jsonResponse(['success' => false, 'message' => __('err_forbidden')], 403);
        }

        $stmt = $pdo->prepare(
            "UPDATE habits SET name = ?, icon = ?, color = ?, target_days = ? WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$name, $icon, $color, $target, $id, $userId]);

        jsonResponse(['success' => true, 'message' => 'updated']);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

// ---------------------------------------------------
// DELETE — remove habit
// ---------------------------------------------------
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['success' => false, 'message' => __('err_required')], 422);
    }

    try {
        // Verify ownership, then delete (cascade handles logs/achievements)
        $stmt = $pdo->prepare("DELETE FROM habits WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);

        if ($stmt->rowCount() === 0) {
            jsonResponse(['success' => false, 'message' => __('err_not_found')], 404);
        }

        jsonResponse(['success' => true, 'message' => 'deleted']);
    } catch (PDOException $e) {
        jsonResponse(['success' => false, 'message' => __('err_server')], 500);
    }
}

jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);

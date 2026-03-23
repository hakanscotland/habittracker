<?php
/**
 * Core helper functions: streak calculation, greeting, etc.
 */

declare(strict_types=1);

/**
 * Calculate current and longest streak for a habit.
 * $dates = array of 'Y-m-d' strings, DESC order (newest first)
 */
function calculateStreak(array $dates): array {
    if (empty($dates)) {
        return ['current' => 0, 'longest' => 0];
    }

    $today     = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    // Current streak: must include today or yesterday to be active
    $current = 0;
    $mostRecent = $dates[0];

    if ($mostRecent === $today || $mostRecent === $yesterday) {
        $current  = 1;
        $prevDate = $mostRecent;
        for ($i = 1; $i < count($dates); $i++) {
            $expected = date('Y-m-d', strtotime($prevDate . ' -1 day'));
            if ($dates[$i] === $expected) {
                $current++;
                $prevDate = $dates[$i];
            } else {
                break;
            }
        }
    }

    // Longest streak: scan all dates
    $longest   = 0;
    $tempLen   = 1;
    $prevDate  = $dates[0];

    for ($i = 1; $i < count($dates); $i++) {
        $expected = date('Y-m-d', strtotime($prevDate . ' -1 day'));
        if ($dates[$i] === $expected) {
            $tempLen++;
        } else {
            $longest  = max($longest, $tempLen);
            $tempLen  = 1;
        }
        $prevDate = $dates[$i];
    }
    $longest = max($longest, $tempLen);

    // Edge case: if current > longest (shouldn't happen but just in case)
    $longest = max($longest, $current);

    return ['current' => $current, 'longest' => $longest];
}

/**
 * Check achievements for a habit after a new log is added.
 * Returns array of newly unlocked badge types.
 */
function checkAchievements(int $habitId, int $userId, int $currentStreak, PDO $pdo): array {
    $milestones = [7 => '7day', 30 => '30day', 100 => '100day'];
    $newBadges  = [];

    foreach ($milestones as $days => $type) {
        if ($currentStreak >= $days) {
            // Check if already awarded
            $stmt = $pdo->prepare(
                "SELECT id FROM achievements WHERE habit_id = ? AND type = ?"
            );
            $stmt->execute([$habitId, $type]);
            if (!$stmt->fetch()) {
                $ins = $pdo->prepare(
                    "INSERT IGNORE INTO achievements (user_id, habit_id, type) VALUES (?, ?, ?)"
                );
                $ins->execute([$userId, $habitId, $type]);
                $newBadges[] = $type;
            }
        }
    }

    return $newBadges;
}

/**
 * Get all habits for a user with streak data.
 */
function getUserHabitsWithStreaks(int $userId, PDO $pdo): array {
    // Fetch all habits
    $stmt = $pdo->prepare(
        "SELECT * FROM habits WHERE user_id = ? ORDER BY sort_order ASC, id ASC"
    );
    $stmt->execute([$userId]);
    $habits = $stmt->fetchAll();

    if (empty($habits)) return [];

    // Fetch ALL logs for this user in one query
    $logStmt = $pdo->prepare(
        "SELECT habit_id, log_date FROM habit_logs WHERE user_id = ? ORDER BY habit_id ASC, log_date DESC"
    );
    $logStmt->execute([$userId]);
    $allLogs = $logStmt->fetchAll();

    // Group logs by habit_id
    $logsByHabit = [];
    foreach ($allLogs as $row) {
        $logsByHabit[$row['habit_id']][] = $row['log_date'];
    }

    $today = date('Y-m-d');

    foreach ($habits as &$habit) {
        $hid   = (int)$habit['id'];
        $dates = $logsByHabit[$hid] ?? [];
        $streak = calculateStreak($dates);

        $habit['current_streak'] = $streak['current'];
        $habit['longest_streak'] = $streak['longest'];
        $habit['total_logs']     = count($dates);
        $habit['checked_today']  = in_array($today, $dates, true);

        // Progress % toward target
        $target = (int)$habit['target_days'];
        $habit['progress_pct'] = $target > 0
            ? min(100, (int)round(($streak['current'] / $target) * 100))
            : 0;
    }
    unset($habit);

    return $habits;
}

/**
 * Time-based greeting key (morning / afternoon / evening)
 */
function greetingKey(): string {
    $hour = (int)date('G');
    if ($hour < 12) return 'good_morning';
    if ($hour < 18) return 'good_afternoon';
    return 'good_evening';
}

/**
 * JSON response helper for API files
 */
function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sanitize and validate input
 */
function sanitize(string $val): string {
    return trim(htmlspecialchars_decode(strip_tags(trim($val))));
}

/**
 * Redirect helper
 */
function redirect(string $url): never {
    header("Location: $url");
    exit;
}

/**
 * Get current user from session
 */
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Badge label and color config
 */
function badgeConfig(): array {
    return [
        '7day'   => ['label_key' => 'badge_7',   'desc_key' => 'badge_7_desc',   'icon' => '🔥', 'color' => '#f59e0b'],
        '30day'  => ['label_key' => 'badge_30',  'desc_key' => 'badge_30_desc',  'icon' => '💪', 'color' => '#6366f1'],
        '100day' => ['label_key' => 'badge_100', 'desc_key' => 'badge_100_desc', 'icon' => '👑', 'color' => '#ec4899'],
    ];
}

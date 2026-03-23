<?php
/**
 * Auth check — include at the top of every protected page.
 * Redirects to index.php if user is not logged in.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    // Check "remember me" cookie
    if (!empty($_COOKIE['ht_token'])) {
        require_once dirname(__DIR__) . '/config/db.php';
        $token   = $_COOKIE['ht_token'];
        $hashed  = hash('sha256', $token);

        // NOTE: For production, store hashed tokens in a DB table.
        // For simplicity we keep the user_id encoded in the cookie as "id:hash"
        // A better approach is a separate remember_tokens table.
        // This implementation: cookie = "userId|sha256(userId + APP_SECRET)"
        $parts = explode('|', $token, 2);
        if (count($parts) === 2) {
            [$uid, $sig] = $parts;
            $secret = $_ENV['APP_SECRET'] ?? 'default_secret';
            $expected = hash('sha256', $uid . $secret);
            if (hash_equals($expected, $sig)) {
                $pdo  = getDB();
                $stmt = $pdo->prepare("SELECT id, name, email, language, avatar_emoji FROM users WHERE id = ?");
                $stmt->execute([(int)$uid]);
                $user = $stmt->fetch();
                if ($user) {
                    $_SESSION['user'] = $user;
                    $_SESSION['lang'] = $user['language'];
                }
            }
        }
    }

    // Still no session after cookie check
    if (empty($_SESSION['user'])) {
        $loginUrl = dirname($_SERVER['SCRIPT_NAME']);
        $loginUrl = rtrim($loginUrl, '/') . '/index.php';
        header("Location: $loginUrl");
        exit;
    }
}

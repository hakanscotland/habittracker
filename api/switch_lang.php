<?php
/**
 * Language switch endpoint
 * GET /api/switch_lang.php?lang=en
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$newLang = in_array($_GET['lang'] ?? '', ['tr', 'en']) ? $_GET['lang'] : 'tr';

$_SESSION['lang'] = $newLang;

// If logged in, persist to DB
if (!empty($_SESSION['user'])) {
    $userId = (int)$_SESSION['user']['id'];
    try {
        $pdo = getDB();
        $pdo->prepare("UPDATE users SET language = ? WHERE id = ?")->execute([$newLang, $userId]);
        $_SESSION['user']['language'] = $newLang;
    } catch (PDOException $e) {
        // silently fail
    }
}

// Redirect back
$referer = $_SERVER['HTTP_REFERER'] ?? '../index.php';
header("Location: $referer");
exit;

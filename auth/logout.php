<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

// Clear remember-me cookie
if (!empty($_COOKIE['ht_token'])) {
    setcookie('ht_token', '', time() - 3600, '/', '', false, true);
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login
$base = dirname($_SERVER['SCRIPT_NAME'], 2);
header("Location: $base/index.php");
exit;

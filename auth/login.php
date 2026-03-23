<?php
/**
 * Login API endpoint
 * POST /auth/login.php
 * Body: email, password, remember (1|0)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';

// Lang for error messages
$_SESSION['lang'] = $_SESSION['lang'] ?? 'tr';
$lang = loadLang();

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

$email    = sanitize($_POST['email']    ?? '');
$password = $_POST['password']          ?? '';
$remember = !empty($_POST['remember']);

$errors = [];

if ($email === '') $errors['email'] = __('err_required');
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = __('err_email_invalid');

if ($password === '') $errors['password'] = __('err_required');

if (!empty($errors)) {
    $_SESSION['auth_errors']  = $errors;
    $_SESSION['auth_old']     = ['email' => $email];
    redirect('../index.php');
}

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, password, language, avatar_emoji FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $_SESSION['auth_errors']  = ['general' => __('err_invalid_creds')];
        $_SESSION['auth_old']     = ['email' => $email];
        redirect('../index.php');
    }

    // Successful login — set session
    unset($user['password']);
    $_SESSION['user'] = $user;
    $_SESSION['lang'] = $user['language'];

    // Remember me cookie (30 days)
    if ($remember) {
        loadEnv(dirname(__DIR__) . '/.env');
        $secret    = $_ENV['APP_SECRET'] ?? 'default_secret';
        $sig       = hash('sha256', $user['id'] . $secret);
        $cookieVal = $user['id'] . '|' . $sig;
        $lifetime  = (int)($_ENV['COOKIE_LIFETIME'] ?? 2592000);
        setcookie('ht_token', $cookieVal, time() + $lifetime, '/', '', false, true);
    }

    redirect('../pages/dashboard.php');

} catch (PDOException $e) {
    $_SESSION['auth_errors'] = ['general' => __('err_server')];
    redirect('../index.php');
}

<?php
/**
 * Register API endpoint
 * POST /auth/register.php
 * Body: name, email, password, password_confirm, language
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/lang.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$_SESSION['lang'] = $_POST['language'] ?? ($_SESSION['lang'] ?? 'tr');
$lang = loadLang();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php?page=register');
}

$name     = sanitize($_POST['name']             ?? '');
$email    = sanitize($_POST['email']            ?? '');
$password = $_POST['password']                   ?? '';
$confirm  = $_POST['password_confirm']           ?? '';
$language = in_array($_POST['language'] ?? '', ['tr','en']) ? $_POST['language'] : 'tr';

$errors = [];

if ($name === '')   $errors['name']    = __('err_required');
if ($email === '')  $errors['email']   = __('err_required');
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = __('err_email_invalid');
if ($password === '') $errors['password'] = __('err_required');
elseif (strlen($password) < 8) $errors['password'] = __('err_pass_short');
if ($password !== $confirm) $errors['password_confirm'] = __('err_pass_mismatch');

if (!empty($errors)) {
    $_SESSION['reg_errors'] = $errors;
    $_SESSION['reg_old']    = compact('name', 'email', 'language');
    redirect('../index.php?page=register');
}

try {
    $pdo = getDB();

    // Check duplicate email
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetch()) {
        $_SESSION['reg_errors'] = ['email' => __('err_email_exists')];
        $_SESSION['reg_old']    = compact('name', 'email', 'language');
        redirect('../index.php?page=register');
    }

    $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password, language) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$name, $email, $hashed, $language]);
    $userId = (int)$pdo->lastInsertId();

    // Auto-login
    $_SESSION['user'] = [
        'id'           => $userId,
        'name'         => $name,
        'email'        => $email,
        'language'     => $language,
        'avatar_emoji' => '🧑',
    ];
    $_SESSION['lang'] = $language;

    redirect('../pages/dashboard.php');

} catch (PDOException $e) {
    $_SESSION['reg_errors'] = ['general' => __('err_server')];
    $_SESSION['reg_old']    = compact('name', 'email', 'language');
    redirect('../index.php?page=register');
}

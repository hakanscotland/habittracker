<?php
/**
 * Language / i18n Configuration
 * Loads TR or EN based on session preference
 */

declare(strict_types=1);

function loadLang(): array {
    $lang = $_SESSION['lang'] ?? 'tr';
    $file = dirname(__DIR__) . "/lang/{$lang}.php";

    if (file_exists($file)) {
        return require $file;
    }
    return require dirname(__DIR__) . '/lang/tr.php';
}

/**
 * Translation helper
 * Usage: __('login') → 'Giriş Yap'
 */
function __(string $key, array $replace = []): string {
    global $lang;
    $text = $lang[$key] ?? $key;

    foreach ($replace as $k => $v) {
        $text = str_replace(":$k", (string)$v, $text);
    }
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function currentLang(): string {
    return $_SESSION['lang'] ?? 'tr';
}

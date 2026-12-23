<?php
/**
 * Application Bootstrap
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

$configFile = ROOT_PATH . '/config.php';
$installLock = ROOT_PATH . '/install/install.lock';

if (!file_exists($configFile)) {
    // Allow installer to run when not yet configured
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    if (strpos($script, '/install/') === false) {
        $dir = rtrim(dirname($script), '/\\');
        header('Location: ' . ($dir === '' ? '' : $dir) . '/install/index.php');
        exit;
    }
    $config = require ROOT_PATH . '/config.example.php';
} else {
    $config = require $configFile;
}

date_default_timezone_set($config['timezone'] ?? 'Asia/Kolkata');

if (!empty($config['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// Secure session configuration
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? 80) == 443);

    session_name($config['security']['session_name'] ?? 'PRX_SESSID');
    session_set_cookie_params([
        'lifetime' => $config['security']['session_lifetime'] ?? 7200,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Autoloader for App\* classes
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $rel = substr($class, strlen($prefix));
    $file = APP_PATH . '/' . str_replace('\\', '/', $rel) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Global Config Helper
function app_config(?string $key = null, $default = null)
{
    global $config;
    if ($key === null) {
        return $config;
    }
    $parts = explode('.', $key);
    $val = $config;
    foreach ($parts as $p) {
        if (!is_array($val) || !array_key_exists($p, $val)) {
            return $default;
        }
        $val = $val[$p];
    }
    return $val;
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) app_config('base_url', ''), '/');
    if ($path === '') {
        return $base;
    }
    if (preg_match('#^(https?://|tel:|mailto:|wa\.me)#i', $path)) {
        return $path;
    }
    return $base . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_inr($amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function redirect(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

function flash(string $key, ?string $message = null, string $type = 'info')
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (!empty($_SESSION['_flash'][$key])) {
        $data = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $data;
    }
    return null;
}

function client_ip(): string
{
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function get_settings_map(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $pdo = \App\Core\Database::pdo();
        $rows = $pdo->query("SELECT setting_key, setting_value FROM website_settings")->fetchAll();
        $cache = [];
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
        return $cache;
    } catch (\Throwable $e) {
        return [];
    }
}

function get_setting(string $key, string $default = ''): string
{
    $map = get_settings_map();
    return isset($map[$key]) && $map[$key] !== null ? (string) $map[$key] : $default;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item-' . time();
}

function audit_log(string $actorType, ?int $actorId, string $actorName, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        $pdo = \App\Core\Database::pdo();
        $stmt = $pdo->prepare("INSERT INTO audit_logs (actor_type, actor_id, actor_name, action, entity_type, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$actorType, $actorId, $actorName, $action, $entityType, $entityId, $details, client_ip()]);
    } catch (\Throwable $e) {
        // Silent fail for audit logging
    }
}

<?php
// +------------------------------------------------------------------------+
// | MamiSayol - PHP Database Installation Wizard
// | Copyright (c) 2026 Mamisayol. All rights reserved.
// +------------------------------------------------------------------------+

if (defined('MAMISAYOL_INSTALLER_LOADED')) {
    return;
}
define('MAMISAYOL_INSTALLER_LOADED', true);

@ini_set('display_errors', '0');
error_reporting(E_ALL);
@ini_set('memory_limit', '-1');
@set_time_limit(0);

define('MAMISAYOL_VERSION', '4.3.0');
define('INSTALL_DIR', realpath(__DIR__ . '/..'));
define('MAMISAYOL_ROOT', realpath(INSTALL_DIR . '/..'));
define('INSTALL_STORAGE_DIR', INSTALL_DIR . DIRECTORY_SEPARATOR . 'storage');
define('INSTALL_LOCK_FILE', INSTALL_DIR . DIRECTORY_SEPARATOR . 'install.lock');
define('INSTALL_LOG_FILE', INSTALL_STORAGE_DIR . DIRECTORY_SEPARATOR . 'install.log');

if (!is_dir(INSTALL_STORAGE_DIR)) {
    @mkdir(INSTALL_STORAGE_DIR, 0755, true);
}

// Secure session settings
@ini_set('session.cookie_httponly', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.use_strict_mode', '1');

$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
);

if (session_status() === PHP_SESSION_NONE) {
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_start();
}

if (empty($_SESSION['mamisayol_csrf'])) {
    $_SESSION['mamisayol_csrf'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['mamisayol_install']) || !is_array($_SESSION['mamisayol_install'])) {
    $_SESSION['mamisayol_install'] = [];
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string {
    return (string)($_SESSION['mamisayol_csrf'] ?? '');
}

function verifyCsrf(?string $token): bool {
    if (empty($token) || empty($_SESSION['mamisayol_csrf'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['mamisayol_csrf'], (string)$token);
}

function isInstalledLocked(): bool {
    return file_exists(INSTALL_LOCK_FILE);
}

function getLockInfo(): array {
    if (!file_exists(INSTALL_LOCK_FILE)) {
        return [];
    }
    $raw = @file_get_contents(INSTALL_LOCK_FILE);
    $data = json_decode((string)$raw, true);
    return is_array($data) ? $data : [];
}

function detectSiteUrl(): string {
    $scheme = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    ) ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/install/index.php');
    $pos = strrpos($script, '/install');
    $basePath = ($pos !== false) ? substr($script, 0, $pos) : '';
    return rtrim($scheme . '://' . $host . $basePath, '/');
}

function logInstall(string $level, string $message): void {
    $line = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), strtoupper($level), $message);
    @file_put_contents(INSTALL_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

function getInstallSessionState(): array {
    $defaults = [
        'terms_accepted' => false,
        'req_passed' => false,
        'db' => [
            'host' => 'localhost',
            'port' => 3306,
            'name' => 'mamisayol',
            'user' => 'root',
            'pass' => '',
            'prefix' => '',
            'mode' => 'safe', // 'fresh' or 'safe'
            'create_db' => true,
            'backup_before' => false,
        ],
        'site' => [
            'name' => 'Mamisayol',
            'title' => 'Mamisayol',
            'url' => detectSiteUrl(),
            'description' => 'Mamisayol is a modern Video Sharing Platform. Watch, upload, and share videos.',
            'email' => 'admin@localhost',
            'timezone' => 'UTC',
            'language' => 'english',
            'logo_path' => '',
            'smtp_or_mail' => 'mail',
            'smtp_host' => '',
            'smtp_port' => '587',
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_encryption' => 'TLS',
            'maintenance_mode' => 'off',
            'demo_content' => false,
        ],
        'admin' => [
            'full_name' => 'Site Administrator',
            'username' => 'admin',
            'email' => 'admin@localhost',
            'password_hash' => '',
        ],
        'result' => [
            'tables_count' => 0,
            'db_version' => '',
            'backup_file' => '',
            'completed_at' => '',
        ],
    ];

    $saved = $_SESSION['mamisayol_install'] ?? [];
    $merged = $defaults;
    foreach (['terms_accepted', 'req_passed'] as $k) {
        if (isset($saved[$k])) {
            $merged[$k] = (bool)$saved[$k];
        }
    }
    foreach (['db', 'site', 'admin', 'result'] as $section) {
        if (!empty($saved[$section]) && is_array($saved[$section])) {
            $merged[$section] = array_merge($defaults[$section], $saved[$section]);
        }
    }
    return $merged;
}

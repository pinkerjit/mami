<?php
// +------------------------------------------------------------------------+
// | MamiSayol - Installer AJAX API Endpoint (CSRF + PDO Protected)
// +------------------------------------------------------------------------+

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/Installer.php';

$action = (string)($_REQUEST['action'] ?? '');

if ($action === 'download_backup') {
    $file = basename((string)($_GET['file'] ?? ''));
    if (!preg_match('/^backup_[a-zA-Z0-9_]+_\d{8}_\d{6}\.sql$/', $file)) {
        http_response_code(400);
        exit('Invalid backup file.');
    }
    $allowedInSession = (!empty($_SESSION['mamisayol_install']['result']['backup_file']) && $_SESSION['mamisayol_install']['result']['backup_file'] === $file)
        || (!empty($_SESSION['mamisayol_last_backup']) && $_SESSION['mamisayol_last_backup'] === $file);
    if (!$allowedInSession) {
        http_response_code(403);
        exit('Unauthorized backup download.');
    }
    $path = INSTALL_STORAGE_DIR . DIRECTORY_SEPARATOR . $file;
    if (!file_exists($path)) {
        http_response_code(404);
        exit('Backup file not found.');
    }
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$csrf = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!verifyCsrf($csrf)) {
    jsonResponse(403, ['ok' => false, 'error' => 'Invalid or expired CSRF token. Please refresh the page.']);
}

if (isInstalledLocked() && !in_array($action, ['view_log'], true)) {
    jsonResponse(403, ['ok' => false, 'error' => 'Installer is locked. Remove install/install.lock only if you intend to reinstall.']);
}

try {
    $state = getInstallSessionState();

    if ($action === 'test_db') {
        $result = MamiSayolInstaller::testConnection([
            'host' => $_POST['host'] ?? '',
            'port' => $_POST['port'] ?? 3306,
            'name' => $_POST['name'] ?? '',
            'user' => $_POST['user'] ?? '',
            'pass' => $_POST['pass'] ?? '',
            'prefix' => $_POST['prefix'] ?? '',
        ]);
        jsonResponse(200, ['ok' => true, 'data' => $result]);
    }

    if ($action === 'backup_db') {
        $file = MamiSayolInstaller::createBackup([
            'host' => $_POST['host'] ?? '',
            'port' => $_POST['port'] ?? 3306,
            'name' => $_POST['name'] ?? '',
            'user' => $_POST['user'] ?? '',
            'pass' => $_POST['pass'] ?? '',
            'prefix' => $_POST['prefix'] ?? '',
        ]);
        $_SESSION['mamisayol_last_backup'] = $file;
        $_SESSION['mamisayol_install']['result']['backup_file'] = $file;
        jsonResponse(200, [
            'ok' => true,
            'file' => $file,
            'download_url' => 'api.php?action=download_backup&file=' . urlencode($file),
        ]);
    }

    if ($action === 'migrate_step') {
        $stepAction = (string)($_POST['step_action'] ?? '');
        $res = MamiSayolInstaller::runMigrationStep($stepAction, $state);
        $_SESSION['mamisayol_install'] = $state;
        jsonResponse(200, [
            'ok' => true,
            'message' => $res['message'] ?? 'Done',
            'result' => $state['result'],
        ]);
    }

    if ($action === 'view_log') {
        $logText = file_exists(INSTALL_LOG_FILE) ? (string)file_get_contents(INSTALL_LOG_FILE) : 'No log entries yet.';
        $lines = array_slice(explode("\n", trim($logText)), -60);
        jsonResponse(200, ['ok' => true, 'log' => implode("\n", $lines)]);
    }

    jsonResponse(400, ['ok' => false, 'error' => 'Unsupported action.']);
} catch (Throwable $e) {
    logInstall('ERROR', "API [{$action}]: " . $e->getMessage());
    jsonResponse(400, ['ok' => false, 'error' => $e->getMessage()]);
}

<?php
// +------------------------------------------------------------------------+
// | MamiSayol - 7-Step Automatic PHP Database Installation Wizard
// | Copyright (c) 2026 Mamisayol. All rights reserved.
// +------------------------------------------------------------------------+

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/Installer.php';

$stepsMeta = [
    1 => ['title' => 'Welcome', 'sub' => 'Overview & terms', 'file' => 'step1_welcome.php'],
    2 => ['title' => 'Requirements', 'sub' => 'PHP & permissions', 'file' => 'step2_requirements.php'],
    3 => ['title' => 'Database', 'sub' => 'MySQL / PDO setup', 'file' => 'step3_database.php'],
    4 => ['title' => 'Website', 'sub' => 'Site, timezone & logo', 'file' => 'step4_website.php'],
    5 => ['title' => 'Administrator', 'sub' => 'Admin account', 'file' => 'step5_admin.php'],
    6 => ['title' => 'Install', 'sub' => 'Run DB migration', 'file' => 'step6_migrate.php'],
    7 => ['title' => 'Complete', 'sub' => 'Finish & lock', 'file' => 'step7_complete.php'],
];

$state = getInstallSessionState();
$locked = isInstalledLocked();
$justCompleted = !empty($state['result']['completed_at']);
$requestedStep = max(1, min(7, (int)($_GET['step'] ?? 1)));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$locked) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrf($csrf)) {
        $errors[] = 'Security validation failed (invalid CSRF token). Please try again.';
    } else {
        $stepAction = (string)($_POST['step_action'] ?? '');

        if ($stepAction === 'step1') {
            if (empty($_POST['accept_terms'])) {
                $errors[] = 'Please accept the installation terms to continue.';
            } else {
                $state['terms_accepted'] = true;
                $_SESSION['mamisayol_install'] = $state;
                header('Location: ?step=2');
                exit;
            }
        } elseif ($stepAction === 'step2') {
            $req = MamiSayolInstaller::checkRequirements();
            if (!$req['all_passed']) {
                $errors[] = 'Please resolve all required server checks before continuing.';
            } else {
                $state['req_passed'] = true;
                $_SESSION['mamisayol_install'] = $state;
                header('Location: ?step=3');
                exit;
            }
        } elseif ($stepAction === 'step3') {
            try {
                $dbInput = MamiSayolInstaller::validateDbInput([
                    'host' => $_POST['db_host'] ?? 'localhost',
                    'port' => $_POST['db_port'] ?? 3306,
                    'name' => $_POST['db_name'] ?? '',
                    'user' => $_POST['db_user'] ?? '',
                    'pass' => $_POST['db_pass'] ?? '',
                    'prefix' => $_POST['db_prefix'] ?? '',
                    'mode' => $_POST['db_mode'] ?? 'safe',
                    'create_db' => !empty($_POST['create_db']),
                    'backup_before' => !empty($_POST['backup_before']),
                ]);
                // Verify server reachable via PDO before moving forward
                $test = MamiSayolInstaller::testConnection($dbInput);
                if (!$test['db_exists'] && !$dbInput['create_db']) {
                    throw new RuntimeException("Database '{$dbInput['name']}' does not exist and auto-create is unchecked.");
                }
                $state['db'] = $dbInput;
                $_SESSION['mamisayol_install'] = $state;
                header('Location: ?step=4');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        } elseif ($stepAction === 'step4') {
            $siteName = trim((string)($_POST['site_name'] ?? ''));
            $siteTitle = trim((string)($_POST['site_title'] ?? ''));
            $siteUrl = rtrim(trim((string)($_POST['site_url'] ?? '')), '/');
            $siteEmail = trim((string)($_POST['site_email'] ?? ''));
            $siteDesc = trim((string)($_POST['site_description'] ?? ''));
            $timezone = trim((string)($_POST['site_timezone'] ?? 'UTC'));
            $language = preg_replace('/[^a-z_]/', '', strtolower((string)($_POST['site_language'] ?? 'english')));

            if ($siteName === '' || $siteTitle === '') {
                $errors[] = 'Website name and title are required.';
            }
            if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) {
                $errors[] = 'Please enter a valid Website URL (including http:// or https://).';
            }
            if (!filter_var($siteEmail, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid contact email address.';
            }
            if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
                $timezone = 'UTC';
            }

            // Optional logo upload validation
            if (!empty($_FILES['site_logo']['tmp_name']) && is_uploaded_file($_FILES['site_logo']['tmp_name'])) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['site_logo']['tmp_name']);
                $allowedMimes = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
                if (!isset($allowedMimes[$mime])) {
                    $errors[] = 'Logo must be a valid PNG, JPG, or WEBP image.';
                } elseif ($_FILES['site_logo']['size'] > 2 * 1024 * 1024) {
                    $errors[] = 'Logo file size must not exceed 2 MB.';
                } else {
                    $targetLogo = MAMISAYOL_ROOT . '/themes/mamisayol/img/logo.png';
                    if (@move_uploaded_file($_FILES['site_logo']['tmp_name'], $targetLogo)) {
                        $state['site']['logo_path'] = 'themes/mamisayol/img/logo.png';
                    } else {
                        $errors[] = 'Unable to save uploaded logo. Check theme img folder permissions.';
                    }
                }
            }

            if (empty($errors)) {
                $state['site'] = array_merge($state['site'], [
                    'name' => $siteName,
                    'title' => $siteTitle,
                    'url' => $siteUrl,
                    'email' => $siteEmail,
                    'description' => $siteDesc,
                    'timezone' => $timezone,
                    'language' => $language ?: 'english',
                    'smtp_or_mail' => (($_POST['smtp_or_mail'] ?? 'mail') === 'smtp') ? 'smtp' : 'mail',
                    'smtp_host' => trim((string)($_POST['smtp_host'] ?? '')),
                    'smtp_port' => trim((string)($_POST['smtp_port'] ?? '587')),
                    'smtp_username' => trim((string)($_POST['smtp_username'] ?? '')),
                    'smtp_password' => (string)($_POST['smtp_password'] ?? ''),
                    'smtp_encryption' => (($_POST['smtp_encryption'] ?? 'TLS') === 'SSL') ? 'SSL' : 'TLS',
                    'maintenance_mode' => (($_POST['maintenance_mode'] ?? 'off') === 'on') ? 'on' : 'off',
                    'demo_content' => !empty($_POST['demo_content']),
                ]);
                $_SESSION['mamisayol_install'] = $state;
                header('Location: ?step=5');
                exit;
            }
        } elseif ($stepAction === 'step5') {
            $fullName = trim((string)($_POST['admin_full_name'] ?? ''));
            $username = trim((string)($_POST['admin_username'] ?? ''));
            $email = trim((string)($_POST['admin_email'] ?? ''));
            $password = (string)($_POST['admin_password'] ?? '');
            $confirm = (string)($_POST['admin_password_confirm'] ?? '');

            if ($fullName === '') {
                $errors[] = 'Administrator full name is required.';
            }
            if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $username)) {
                $errors[] = 'Admin username must be 3-32 alphanumeric or underscore characters.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please provide a valid administrator email address.';
            }
            if (strlen($password) < 6) {
                $errors[] = 'Administrator password must be at least 6 characters.';
            } elseif ($password !== $confirm) {
                $errors[] = 'Administrator password and confirmation do not match.';
            }

            if (empty($errors)) {
                $state['admin'] = [
                    'full_name' => $fullName,
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ];
                $_SESSION['mamisayol_install'] = $state;
                header('Location: ?step=6');
                exit;
            }
        }
    }
}

// Enforce step progression when unlocked
$currentStep = $requestedStep;
if ($locked) {
    $currentStep = ($justCompleted && $requestedStep === 7) ? 7 : 0;
} else {
    if ($currentStep > 1 && empty($state['terms_accepted'])) {
        $currentStep = 1;
    } elseif ($currentStep > 2 && empty($state['req_passed'])) {
        $currentStep = 2;
    } elseif ($currentStep > 5 && empty($state['admin']['password_hash'])) {
        $currentStep = 5;
    } elseif ($currentStep === 7 && !$justCompleted) {
        $currentStep = 6;
    }
}

$progressPct = ($currentStep === 0) ? 100 : (int)round(($currentStep / 7) * 100);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="ms-csrf" content="<?= h(csrfToken()) ?>">
  <title>MamiSayol — PHP Database Installation Wizard</title>
  <link rel="shortcut icon" type="image/png" href="../themes/mamisayol/img/icon.png">
  <link rel="stylesheet" href="assets/css/installer.css?v=1">
</head>
<body>
  <div class="ms-shell">
    <header class="ms-topbar">
      <a href="?step=1" class="ms-brand">
        <img src="../themes/mamisayol/img/logo.png" alt="MamiSayol" class="ms-brand-logo-light">
        <img src="../themes/mamisayol/img/logo-light.png" alt="MamiSayol" class="ms-brand-logo-dark">
        <span class="ms-badge">Installer v<?= h(MAMISAYOL_VERSION) ?></span>
      </a>
      <div class="ms-topbar-actions">
        <button type="button" id="ms-theme-toggle" class="ms-icon-btn">
          <span id="ms-theme-label">Dark Mode</span>
        </button>
      </div>
    </header>

    <div class="ms-wizard">
      <aside class="ms-sidebar">
        <div>
          <div class="ms-progress-meta">
            <div class="ms-progress-label">
              <span>Setup Progress</span>
              <span><?= $progressPct ?>%</span>
            </div>
            <div class="ms-progress-track">
              <div class="ms-progress-fill" style="width: <?= $progressPct ?>%;"></div>
            </div>
          </div>

          <ul class="ms-steps">
            <?php foreach ($stepsMeta as $num => $meta): ?>
              <?php
                $isDone = ($currentStep === 0) || ($num < $currentStep) || ($currentStep === 7 && $num === 7);
                $isActive = ($num === $currentStep);
                $cls = $isActive ? 'active' : ($isDone ? 'done' : '');
              ?>
              <li class="ms-step-item <?= $cls ?>">
                <span class="ms-step-num"><?= $isDone && !$isActive ? '&#10003;' : $num ?></span>
                <span class="ms-step-text">
                  <span class="ms-step-title"><?= h($meta['title']) ?></span>
                  <span class="ms-step-sub"><?= h($meta['sub']) ?></span>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="ms-sidebar-foot">
          <strong>MamiSayol Platform</strong>
          PHP <?= h(PHP_VERSION) ?> &bull; PDO MySQL<br>
          <?= $locked ? 'Status: Locked (Installed)' : 'Status: Ready for Setup' ?>
        </div>
      </aside>

      <main class="ms-main">
        <?php if (!empty($errors)): ?>
          <div class="ms-alert ms-alert-danger">
            <?php foreach ($errors as $err): ?>
              <div>&bull; <?= h($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php
          if ($currentStep === 0) {
              include __DIR__ . '/steps/locked.php';
          } else {
              include __DIR__ . '/steps/' . $stepsMeta[$currentStep]['file'];
          }
        ?>
      </main>
    </div>
  </div>

  <script src="assets/js/installer.js?v=1"></script>
</body>
</html>

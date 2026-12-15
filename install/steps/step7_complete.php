<?php
// Step 7 — Installation Complete
$lock = getLockInfo();
$siteUrl = $lock['site_url'] ?? ($state['site']['url'] ?? '../');
$backupFile = $state['result']['backup_file'] ?? '';
?>
<div class="ms-head">
  <h1>Installation Complete!</h1>
  <p>MamiSayol has been installed and configured successfully. The installer is now locked to protect your site.</p>
</div>

<div class="ms-alert ms-alert-success">
  <strong>Installer Locked:</strong> <code>install/install.lock</code> has been created automatically to prevent unauthorized reinstallation.
</div>

<div class="ms-card-grid">
  <div class="ms-mini-card">
    <h3>Database</h3>
    <p><code><?= h($lock['database'] ?? $state['db']['name']) ?></code> (<?= h($lock['tables_count'] ?? $state['result']['tables_count']) ?> tables)</p>
  </div>
  <div class="ms-mini-card">
    <h3>Administrator</h3>
    <p>Username: <strong><?= h($lock['admin_username'] ?? $state['admin']['username']) ?></strong></p>
  </div>
  <div class="ms-mini-card">
    <h3>Platform Version</h3>
    <p>MamiSayol v<?= h($lock['version'] ?? MAMISAYOL_VERSION) ?></p>
  </div>
</div>

<?php if (!empty($backupFile)): ?>
  <div class="ms-alert ms-alert-info">
    <strong>Backup Created:</strong> <code><?= h($backupFile) ?></code> &mdash;
    <a href="api.php?action=download_backup&file=<?= urlencode($backupFile) ?>">Download SQL Backup</a>
  </div>
<?php endif; ?>

<div style="display:flex; gap:10px; flex-wrap:wrap; margin: 16px 0;">
  <button type="button" id="ms-view-log-btn" class="ms-btn ms-btn-secondary">View Installation Log</button>
</div>
<pre class="ms-log-box" id="ms-install-log-viewer" style="display:none;"></pre>

<div class="ms-actions">
  <a href="<?= h(rtrim($siteUrl, '/')) ?>/" class="ms-btn ms-btn-secondary">Open Website Homepage</a>
  <a href="<?= h(rtrim($siteUrl, '/')) ?>/admin-cp" class="ms-btn ms-btn-primary">Go to Admin Dashboard &rarr;</a>
</div>

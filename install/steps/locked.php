<?php
// Locked State — Reinstallation Protection
$lock = getLockInfo();
$siteUrl = $lock['site_url'] ?? detectSiteUrl();
?>
<div class="ms-head">
  <h1>Installer Locked</h1>
  <p>MamiSayol is already installed on this server. Reinstallation has been blocked for security.</p>
</div>

<div class="ms-alert ms-alert-info">
  <strong>Security Protection Active:</strong> Remove <code>install/install.lock</code> manually via FTP or file manager only if you intentionally need to run setup again.
</div>

<div class="ms-card-grid">
  <div class="ms-mini-card">
    <h3>Installed Version</h3>
    <p>MamiSayol v<?= h($lock['version'] ?? MAMISAYOL_VERSION) ?></p>
  </div>
  <div class="ms-mini-card">
    <h3>Database</h3>
    <p><code><?= h($lock['database'] ?? 'Configured') ?></code></p>
  </div>
  <div class="ms-mini-card">
    <h3>Installed On</h3>
    <p><?= h(!empty($lock['installed_at']) ? date('Y-m-d H:i', strtotime($lock['installed_at'])) : 'Active') ?></p>
  </div>
</div>

<div style="display:flex; gap:10px; flex-wrap:wrap; margin: 16px 0;">
  <button type="button" id="ms-view-log-btn" class="ms-btn ms-btn-secondary">View Installation Log</button>
</div>
<pre class="ms-log-box" id="ms-install-log-viewer" style="display:none;"></pre>

<div class="ms-actions">
  <a href="<?= h(rtrim($siteUrl, '/')) ?>/" class="ms-btn ms-btn-secondary">Open Website Homepage</a>
  <a href="<?= h(rtrim($siteUrl, '/')) ?>/admin-cp" class="ms-btn ms-btn-primary">Open Admin Dashboard &rarr;</a>
</div>

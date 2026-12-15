<?php
// Step 6 — Database Installation & Progress
$tasks = [
    'backup' => ['Pre-install Database Backup', !empty($state['db']['backup_before']) ? 'Will backup existing tables' : 'Skipped (not enabled)'],
    'prepare_db' => ['Create / Verify Database Tables', 'Mode: ' . ($state['db']['mode'] === 'fresh' ? 'Fresh SQL Import' : 'Safe Verify / Create Missing')],
    'write_config' => ['Generate config.php & Runtime Config', 'Writes root config.php and nodejs/config.json'],
    'seed_data' => ['Insert Default Settings, Categories & Pages', 'Site name, language, categories, terms & pages'],
    'create_admin' => ['Create Administrator Account', 'Username: ' . h($state['admin']['username'])],
    'finalize_lock' => ['Record Migration & Lock Installer', 'Creates install/install.lock and audit log'],
];
?>
<div class="ms-head">
  <h1>Database Installation &amp; Setup</h1>
  <p>Ready to install <strong><?= h($state['site']['name']) ?></strong> on database <code><?= h($state['db']['name']) ?></code>. Click <strong>Run Installation</strong> to begin.</p>
</div>

<div id="ms-migrate-error" class="ms-alert ms-alert-danger" style="display:none;"></div>

<div class="ms-progress-meta">
  <div class="ms-progress-label">
    <span>Installation Progress</span>
    <span id="ms-migrate-pct">0%</span>
  </div>
  <div class="ms-progress-track">
    <div class="ms-progress-fill" id="ms-migrate-bar" style="width: 0%;"></div>
  </div>
</div>

<ul class="ms-migrate-list">
  <?php foreach ($tasks as $key => [$title, $desc]): ?>
    <li class="ms-migrate-item" id="ms-task-<?= h($key) ?>">
      <div>
        <strong style="display:block; font-size:14px;"><?= h($title) ?></strong>
        <span class="ms-help" style="margin-top:2px;"><?= $desc ?></span>
      </div>
      <span class="ms-pill ms-pill-warn" style="background:var(--ms-border); color:var(--ms-muted);">Pending</span>
    </li>
  <?php endforeach; ?>
</ul>

<div class="ms-field">
  <label>Live Installation Log</label>
  <div class="ms-log-box" id="ms-migrate-log">Waiting to start installation...
</div>
</div>

<div class="ms-actions">
  <a href="?step=5" class="ms-btn ms-btn-secondary">&larr; Back</a>
  <div style="display:flex; gap:10px;">
    <button type="button" id="ms-start-migrate-btn" class="ms-btn ms-btn-primary">Run Installation</button>
    <a href="?step=7" id="ms-finish-btn" class="ms-btn ms-btn-primary" style="display:none;">Continue &rarr;</a>
  </div>
</div>

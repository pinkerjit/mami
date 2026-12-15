<?php
// Step 3 — Database Configuration
$db = $state['db'];
?>
<div class="ms-head">
  <h1>Database Configuration</h1>
  <p>Enter your MySQL or MariaDB credentials. Test your connection via PDO before continuing.</p>
</div>

<div id="ms-db-test-result" class="ms-alert" style="display:none;"></div>

<form method="post" action="?step=3">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="step_action" value="step3">

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="db_host">Database Host</label>
      <input type="text" class="ms-input" id="db_host" name="db_host" value="<?= h($db['host']) ?>" required>
      <span class="ms-help">Usually <code>localhost</code> or <code>127.0.0.1</code></span>
    </div>
    <div class="ms-field">
      <label for="db_port">Database Port</label>
      <input type="number" class="ms-input" id="db_port" name="db_port" value="<?= h($db['port']) ?>" min="1" max="65535" required>
      <span class="ms-help">Default MySQL/MariaDB port is <code>3306</code></span>
    </div>
  </div>

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="db_name">Database Name</label>
      <input type="text" class="ms-input" id="db_name" name="db_name" value="<?= h($db['name']) ?>" required>
      <span class="ms-help">Letters, numbers, and underscores only (e.g. <code>mamisayol</code>)</span>
    </div>
    <div class="ms-field">
      <label for="db_prefix">Table Prefix (Optional)</label>
      <input type="text" class="ms-input" id="db_prefix" name="db_prefix" value="<?= h($db['prefix']) ?>" placeholder="Leave blank for standard setup">
      <span class="ms-help">Applied to installer/migration tables (keep empty for core compatibility)</span>
    </div>
  </div>

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="db_user">Database Username</label>
      <input type="text" class="ms-input" id="db_user" name="db_user" value="<?= h($db['user']) ?>" required>
    </div>
    <div class="ms-field">
      <label for="db_pass">Database Password</label>
      <div class="ms-input-wrap">
        <input type="password" class="ms-input" id="db_pass" name="db_pass" value="" placeholder="Leave empty if no password (XAMPP default)" autocomplete="new-password">
        <button type="button" class="ms-pass-toggle">Show</button>
      </div>
      <span class="ms-help">Passwords are stored securely in session and never exposed in HTML</span>
    </div>
  </div>

  <div class="ms-field">
    <label for="db_mode">Database Table Setup Mode</label>
    <select class="ms-select" id="db_mode" name="db_mode">
      <option value="safe" <?= $db['mode'] === 'safe' ? 'selected' : '' ?>>Create Missing Tables / Preserve Existing Data (Recommended if DB already has data)</option>
      <option value="fresh" <?= $db['mode'] === 'fresh' ? 'selected' : '' ?>>Fresh Installation (Import full mamisayol.sql schema — overwrites existing tables)</option>
    </select>
  </div>

  <label class="ms-check-row">
    <input type="checkbox" name="create_db" value="1" <?= !empty($db['create_db']) ? 'checked' : '' ?>>
    <span><strong>Create database automatically</strong> if it does not exist yet</span>
  </label>

  <label class="ms-check-row">
    <input type="checkbox" name="backup_before" value="1" <?= !empty($db['backup_before']) ? 'checked' : '' ?>>
    <span><strong>Create automatic SQL backup</strong> before modifying existing tables</span>
  </label>

  <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
    <button type="button" id="ms-test-db-btn" class="ms-btn ms-btn-secondary">Test Database Connection</button>
    <button type="button" id="ms-backup-db-btn" class="ms-btn ms-btn-secondary" style="display:none;">Download Existing DB Backup (.sql)</button>
  </div>

  <div class="ms-actions">
    <a href="?step=2" class="ms-btn ms-btn-secondary">&larr; Back</a>
    <button type="submit" class="ms-btn ms-btn-primary">Save &amp; Continue &rarr;</button>
  </div>
</form>

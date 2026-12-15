<?php
// Step 1 — Welcome
?>
<div class="ms-head">
  <h1>Welcome to MamiSayol Setup</h1>
  <p>Follow this 7-step automated PHP installation wizard to configure your database, website settings, and administrator account without editing code manually.</p>
</div>

<div class="ms-card-grid">
  <div class="ms-mini-card">
    <h3>XAMPP / WAMP / Linux</h3>
    <p>Auto-detects your local or production URL, PHP version, and MySQL/MariaDB server.</p>
  </div>
  <div class="ms-mini-card">
    <h3>Secure by Design</h3>
    <p>Uses PDO prepared statements, CSRF protection, and bcrypt <code>password_hash()</code>.</p>
  </div>
  <div class="ms-mini-card">
    <h3>Auto-Lock &amp; Backup</h3>
    <p>Generates <code>config.php</code>, supports SQL backups, and locks the installer on completion.</p>
  </div>
</div>

<div class="ms-alert ms-alert-info">
  <strong>Before you start:</strong> Make sure MySQL/MariaDB is running and you have your database credentials ready (for XAMPP default: host <code>localhost</code>, port <code>3306</code>, user <code>root</code>).
</div>

<form method="post" action="?step=1">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="step_action" value="step1">

  <label class="ms-check-row">
    <input type="checkbox" name="accept_terms" value="1" <?= !empty($state['terms_accepted']) ? 'checked' : '' ?> required>
    <span>
      <strong>I agree to the MamiSayol Installation Terms</strong><br>
      <span class="ms-help" style="margin-top:2px;">I understand this wizard will verify server requirements, configure the database, and generate <code>config.php</code>.</span>
    </span>
  </label>

  <div class="ms-actions">
    <span class="ms-help">Version <?= h(MAMISAYOL_VERSION) ?> &bull; 7-Step Wizard</span>
    <button type="submit" class="ms-btn ms-btn-primary">Start Installation &rarr;</button>
  </div>
</form>

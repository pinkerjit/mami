<?php
// Step 4 — Website Configuration
$site = $state['site'];
$timezones = DateTimeZone::listIdentifiers();
$languages = [
    'english' => 'English',
    'hindi' => 'Hindi',
    'arabic' => 'Arabic',
    'french' => 'French',
    'spanish' => 'Spanish',
    'german' => 'German',
    'portuguese' => 'Portuguese',
    'russian' => 'Russian',
    'turkish' => 'Turkish',
    'japanese' => 'Japanese',
    'chinese' => 'Chinese',
    'indonesian' => 'Indonesian',
    'bengali' => 'Bengali',
    'italian' => 'Italian',
];
?>
<div class="ms-head">
  <h1>Website Configuration</h1>
  <p>Configure your MamiSayol branding, site URL, timezone, language, and optional SMTP settings.</p>
</div>

<form method="post" action="?step=4" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="step_action" value="step4">

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="site_name">Website Name</label>
      <input type="text" class="ms-input" id="site_name" name="site_name" value="<?= h($site['name']) ?>" required>
    </div>
    <div class="ms-field">
      <label for="site_title">Website Title</label>
      <input type="text" class="ms-input" id="site_title" name="site_title" value="<?= h($site['title']) ?>" required>
    </div>
  </div>

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="site_url">Website URL</label>
      <input type="url" class="ms-input" id="site_url" name="site_url" value="<?= h($site['url']) ?>" required>
      <span class="ms-help">No trailing slash (e.g. <code>http://localhost/mamisayol</code>)</span>
    </div>
    <div class="ms-field">
      <label for="site_email">Contact / System Email</label>
      <input type="email" class="ms-input" id="site_email" name="site_email" value="<?= h($site['email']) ?>" required>
    </div>
  </div>

  <div class="ms-field">
    <label for="site_description">Website Description</label>
    <textarea class="ms-textarea" id="site_description" name="site_description" rows="2" required><?= h($site['description']) ?></textarea>
  </div>

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="site_timezone">Website Timezone</label>
      <select class="ms-select" id="site_timezone" name="site_timezone">
        <?php foreach ($timezones as $tz): ?>
          <option value="<?= h($tz) ?>" <?= $site['timezone'] === $tz ? 'selected' : '' ?>><?= h($tz) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="ms-field">
      <label for="site_language">Default Language</label>
      <select class="ms-select" id="site_language" name="site_language">
        <?php foreach ($languages as $langKey => $langLabel): ?>
          <option value="<?= h($langKey) ?>" <?= $site['language'] === $langKey ? 'selected' : '' ?>><?= h($langLabel) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="ms-field">
    <label for="site_logo_input">Website Logo (Optional)</label>
    <div class="ms-logo-preview">
      <img id="ms-logo-preview-img" src="../themes/mamisayol/img/logo.png" alt="MamiSayol Logo Preview">
      <div style="flex:1;">
        <input type="file" id="site_logo_input" name="site_logo" accept=".png,.jpg,.jpeg,.webp">
        <span class="ms-help">Upload PNG/JPG/WEBP to replace default logo, or leave empty to keep the current MamiSayol logo.</span>
      </div>
    </div>
  </div>

  <details class="ms-collapse">
    <summary>Advanced Options (SMTP Email, Maintenance Mode &amp; Demo Content)</summary>
    <div style="margin-top:14px;">
      <div class="ms-grid-2">
        <div class="ms-field">
          <label for="smtp_or_mail">Email Driver</label>
          <select class="ms-select" id="smtp_or_mail" name="smtp_or_mail">
            <option value="mail" <?= $site['smtp_or_mail'] === 'mail' ? 'selected' : '' ?>>PHP Mail (Default)</option>
            <option value="smtp" <?= $site['smtp_or_mail'] === 'smtp' ? 'selected' : '' ?>>SMTP Server</option>
          </select>
        </div>
        <div class="ms-field">
          <label for="maintenance_mode">Maintenance Mode</label>
          <select class="ms-select" id="maintenance_mode" name="maintenance_mode">
            <option value="off" <?= $site['maintenance_mode'] === 'off' ? 'selected' : '' ?>>Live (Publicly Accessible)</option>
            <option value="on" <?= $site['maintenance_mode'] === 'on' ? 'selected' : '' ?>>Maintenance Mode Enabled</option>
          </select>
        </div>
      </div>
      <div class="ms-grid-2">
        <div class="ms-field">
          <label for="smtp_host">SMTP Host</label>
          <input type="text" class="ms-input" id="smtp_host" name="smtp_host" value="<?= h($site['smtp_host']) ?>" placeholder="smtp.example.com">
        </div>
        <div class="ms-field">
          <label for="smtp_port">SMTP Port &amp; Encryption</label>
          <div style="display:flex; gap:8px;">
            <input type="text" class="ms-input" id="smtp_port" name="smtp_port" value="<?= h($site['smtp_port']) ?>" placeholder="587">
            <select class="ms-select" name="smtp_encryption" style="max-width:110px;">
              <option value="TLS" <?= $site['smtp_encryption'] === 'TLS' ? 'selected' : '' ?>>TLS</option>
              <option value="SSL" <?= $site['smtp_encryption'] === 'SSL' ? 'selected' : '' ?>>SSL</option>
            </select>
          </div>
        </div>
      </div>
      <div class="ms-grid-2">
        <div class="ms-field">
          <label for="smtp_username">SMTP Username</label>
          <input type="text" class="ms-input" id="smtp_username" name="smtp_username" value="<?= h($site['smtp_username']) ?>">
        </div>
        <div class="ms-field">
          <label for="smtp_password">SMTP Password</label>
          <input type="password" class="ms-input" id="smtp_password" name="smtp_password" value="" autocomplete="new-password">
        </div>
      </div>
      <label class="ms-check-row" style="margin-bottom:0;">
        <input type="checkbox" name="demo_content" value="1" <?= !empty($site['demo_content']) ? 'checked' : '' ?>>
        <span><strong>Install optional sample welcome video</strong> if the videos table is empty</span>
      </label>
    </div>
  </details>

  <div class="ms-actions">
    <a href="?step=3" class="ms-btn ms-btn-secondary">&larr; Back</a>
    <button type="submit" class="ms-btn ms-btn-primary">Save &amp; Continue &rarr;</button>
  </div>
</form>

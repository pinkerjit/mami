<?php
// Step 5 — Administrator Account
$admin = $state['admin'];
?>
<div class="ms-head">
  <h1>Administrator Account</h1>
  <p>Create your primary administrator account. Passwords are encrypted securely using PHP <code>password_hash()</code>.</p>
</div>

<form method="post" action="?step=5">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="step_action" value="step5">

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="admin_full_name">Admin Full Name</label>
      <input type="text" class="ms-input" id="admin_full_name" name="admin_full_name" value="<?= h($admin['full_name']) ?>" required>
    </div>
    <div class="ms-field">
      <label for="admin_username">Admin Username</label>
      <input type="text" class="ms-input" id="admin_username" name="admin_username" value="<?= h($admin['username']) ?>" pattern="[a-zA-Z0-9_]{3,32}" required>
      <span class="ms-help">3–32 characters (letters, numbers, underscores)</span>
    </div>
  </div>

  <div class="ms-field">
    <label for="admin_email">Admin Email Address</label>
    <input type="email" class="ms-input" id="admin_email" name="admin_email" value="<?= h($admin['email']) ?>" required>
  </div>

  <div class="ms-grid-2">
    <div class="ms-field">
      <label for="admin_password">Admin Password</label>
      <div class="ms-input-wrap">
        <input type="password" class="ms-input" id="admin_password" name="admin_password" minlength="6" required autocomplete="new-password">
        <button type="button" class="ms-pass-toggle">Show</button>
      </div>
      <div class="ms-strength"><div class="ms-strength-bar" id="ms-pass-strength-bar"></div></div>
      <span class="ms-help" id="ms-pass-strength-text">Enter a strong password (minimum 6 characters)</span>
    </div>
    <div class="ms-field">
      <label for="admin_password_confirm">Confirm Password</label>
      <div class="ms-input-wrap">
        <input type="password" class="ms-input" id="admin_password_confirm" name="admin_password_confirm" minlength="6" required autocomplete="new-password">
        <button type="button" class="ms-pass-toggle">Show</button>
      </div>
    </div>
  </div>

  <div class="ms-actions">
    <a href="?step=4" class="ms-btn ms-btn-secondary">&larr; Back</a>
    <button type="submit" class="ms-btn ms-btn-primary">Review &amp; Install &rarr;</button>
  </div>
</form>

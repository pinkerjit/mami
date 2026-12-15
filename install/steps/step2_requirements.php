<?php
// Step 2 — Server Requirements
$req = MamiSayolInstaller::checkRequirements();
?>
<div class="ms-head">
  <h1>Server Requirements &amp; System Health</h1>
  <p>Checking PHP compatibility, required extensions, MySQL availability, and writable permissions on <strong><?= h($req['server_software']) ?></strong> (<?= h($req['os']) ?>).</p>
</div>

<?php if (!$req['all_passed']): ?>
  <div class="ms-alert ms-alert-danger">
    Some required server checks failed. Please resolve the items marked <strong>Missing</strong> or <strong>Not Writable</strong> and click <em>Re-check</em>.
  </div>
<?php else: ?>
  <div class="ms-alert ms-alert-success">
    All required PHP, MySQL/PDO, and file permission checks passed. You can proceed to database configuration.
  </div>
<?php endif; ?>

<h3 style="margin: 0 0 10px; font-size: 15px;">PHP Configuration &amp; Compatibility</h3>
<table class="ms-table">
  <thead>
    <tr><th>Setting</th><th>Requirement</th><th>Current</th><th>Status</th></tr>
  </thead>
  <tbody>
    <?php foreach ($req['configs'] as $c): ?>
      <tr>
        <td><strong><?= h($c['name']) ?></strong></td>
        <td><?= h($c['desc']) ?></td>
        <td><code><?= h($c['value']) ?></code></td>
        <td>
          <?php if ($c['ok']): ?>
            <span class="ms-pill ms-pill-ok">OK</span>
          <?php elseif ($c['required']): ?>
            <span class="ms-pill ms-pill-err">Failed</span>
          <?php else: ?>
            <span class="ms-pill ms-pill-warn">Optional</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<h3 style="margin: 18px 0 10px; font-size: 15px;">PHP Extensions</h3>
<table class="ms-table">
  <thead>
    <tr><th>Extension</th><th>Purpose</th><th>Status</th></tr>
  </thead>
  <tbody>
    <?php foreach ($req['extensions'] as $ext): ?>
      <tr>
        <td><strong><?= h($ext['name']) ?></strong></td>
        <td><?= h($ext['desc']) ?></td>
        <td>
          <?php if ($ext['ok']): ?>
            <span class="ms-pill ms-pill-ok">Enabled</span>
          <?php elseif ($ext['required']): ?>
            <span class="ms-pill ms-pill-err">Missing</span>
          <?php else: ?>
            <span class="ms-pill ms-pill-warn">Optional</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<h3 style="margin: 18px 0 10px; font-size: 15px;">Files &amp; Folder Permissions</h3>
<table class="ms-table">
  <thead>
    <tr><th>Target</th><th>Purpose</th><th>Status</th></tr>
  </thead>
  <tbody>
    <?php foreach ($req['paths'] as $p): ?>
      <tr>
        <td><code><?= h($p['name']) ?></code></td>
        <td><?= h($p['desc']) ?></td>
        <td>
          <?php if ($p['ok']): ?>
            <span class="ms-pill ms-pill-ok">Ready</span>
          <?php else: ?>
            <span class="ms-pill ms-pill-err">Not Ready</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<form method="post" action="?step=2">
  <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
  <input type="hidden" name="step_action" value="step2">
  <div class="ms-actions">
    <div style="display:flex; gap:10px;">
      <a href="?step=1" class="ms-btn ms-btn-secondary">&larr; Back</a>
      <a href="?step=2" class="ms-btn ms-btn-secondary">Re-check</a>
    </div>
    <button type="submit" class="ms-btn ms-btn-primary" <?= !$req['all_passed'] ? 'disabled' : '' ?>>Continue to Database &rarr;</button>
  </div>
</form>

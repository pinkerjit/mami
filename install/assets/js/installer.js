(function () {
  var THEME_KEY = 'ms_install_theme';

  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    var label = document.getElementById('ms-theme-label');
    if (label) {
      label.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
    }
  }

  try {
    var savedTheme = localStorage.getItem(THEME_KEY);
    if (savedTheme === 'dark' || savedTheme === 'light') {
      applyTheme(savedTheme);
    }
  } catch (e) {}

  document.addEventListener('click', function (e) {
    var themeBtn = e.target.closest('#ms-theme-toggle');
    if (themeBtn) {
      var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      var next = cur === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      try { localStorage.setItem(THEME_KEY, next); } catch (err) {}
      return;
    }

    var togglePass = e.target.closest('.ms-pass-toggle');
    if (togglePass) {
      var input = togglePass.parentElement.querySelector('input');
      if (input) {
        var isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        togglePass.textContent = isPass ? 'Hide' : 'Show';
      }
    }
  });

  // Password strength meter (Step 5)
  var adminPass = document.getElementById('admin_password');
  var strengthBar = document.getElementById('ms-pass-strength-bar');
  var strengthText = document.getElementById('ms-pass-strength-text');
  if (adminPass && strengthBar && strengthText) {
    adminPass.addEventListener('input', function () {
      var val = adminPass.value || '';
      var score = 0;
      if (val.length >= 8) score++;
      if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
      if (/\d/.test(val)) score++;
      if (/[^a-zA-Z0-9]/.test(val)) score++;
      var pct = [0, 25, 50, 75, 100][score];
      var colors = ['#94a3b8', '#dc2626', '#d97706', '#2563eb', '#16a34a'];
      var labels = ['Enter a password', 'Weak', 'Fair', 'Good', 'Strong'];
      strengthBar.style.width = pct + '%';
      strengthBar.style.background = colors[score];
      strengthText.textContent = labels[score];
    });
  }

  // Logo live preview (Step 4)
  var logoInput = document.getElementById('site_logo_input');
  var logoPreview = document.getElementById('ms-logo-preview-img');
  if (logoInput && logoPreview) {
    logoInput.addEventListener('change', function () {
      var file = logoInput.files && logoInput.files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function (ev) {
        logoPreview.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function postApi(params) {
    var body = new URLSearchParams();
    Object.keys(params).forEach(function (k) {
      body.append(k, params[k]);
    });
    var csrfMeta = document.querySelector('meta[name="ms-csrf"]');
    if (csrfMeta) {
      body.append('csrf_token', csrfMeta.getAttribute('content'));
    }
    return fetch('api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().then(function (json) {
        if (!r.ok || !json.ok) {
          throw new Error(json.error || 'Request failed');
        }
        return json;
      });
    });
  }

  // Step 3: Test Connection & Backup
  var testDbBtn = document.getElementById('ms-test-db-btn');
  var backupDbBtn = document.getElementById('ms-backup-db-btn');
  var dbStatusBox = document.getElementById('ms-db-test-result');

  function collectDbFields() {
    return {
      host: (document.getElementById('db_host') || {}).value || 'localhost',
      port: (document.getElementById('db_port') || {}).value || '3306',
      name: (document.getElementById('db_name') || {}).value || '',
      user: (document.getElementById('db_user') || {}).value || '',
      pass: (document.getElementById('db_pass') || {}).value || '',
      prefix: (document.getElementById('db_prefix') || {}).value || ''
    };
  }

  if (testDbBtn && dbStatusBox) {
    testDbBtn.addEventListener('click', function () {
      testDbBtn.disabled = true;
      dbStatusBox.style.display = 'block';
      dbStatusBox.className = 'ms-alert ms-alert-info';
      dbStatusBox.textContent = 'Testing PDO connection...';
      var fields = collectDbFields();
      fields.action = 'test_db';
      postApi(fields)
        .then(function (res) {
          var d = res.data;
          dbStatusBox.className = 'ms-alert ms-alert-success';
          dbStatusBox.innerHTML =
            '<strong>Connection successful!</strong> Server: ' + d.version +
            ' &bull; Database <code>' + d.database + '</code>: ' +
            (d.db_exists ? ('Exists (' + d.tables_count + ' tables)') : 'Will be created automatically');
          if (backupDbBtn && d.db_exists && d.tables_count > 0) {
            backupDbBtn.style.display = 'inline-flex';
          }
        })
        .catch(function (err) {
          dbStatusBox.className = 'ms-alert ms-alert-danger';
          dbStatusBox.textContent = 'Connection failed: ' + err.message;
        })
        .finally(function () {
          testDbBtn.disabled = false;
        });
    });
  }

  if (backupDbBtn && dbStatusBox) {
    backupDbBtn.addEventListener('click', function () {
      backupDbBtn.disabled = true;
      var fields = collectDbFields();
      fields.action = 'backup_db';
      postApi(fields)
        .then(function (res) {
          dbStatusBox.style.display = 'block';
          dbStatusBox.className = 'ms-alert ms-alert-success';
          dbStatusBox.innerHTML = 'Backup created: <strong>' + res.file + '</strong> &mdash; <a href="' + res.download_url + '">Download SQL Backup</a>';
        })
        .catch(function (err) {
          dbStatusBox.style.display = 'block';
          dbStatusBox.className = 'ms-alert ms-alert-danger';
          dbStatusBox.textContent = 'Backup failed: ' + err.message;
        })
        .finally(function () {
          backupDbBtn.disabled = false;
        });
    });
  }

  // Step 6: Automated Migration Runner
  var startMigrateBtn = document.getElementById('ms-start-migrate-btn');
  if (startMigrateBtn) {
    var tasks = [
      { key: 'backup', label: 'Pre-install Database Backup' },
      { key: 'prepare_db', label: 'Create / Verify Database Tables' },
      { key: 'write_config', label: 'Generate config.php & Runtime Config' },
      { key: 'seed_data', label: 'Insert Default Settings, Categories & Pages' },
      { key: 'create_admin', label: 'Create Administrator Account' },
      { key: 'finalize_lock', label: 'Record Migration & Lock Installer' }
    ];
    var bar = document.getElementById('ms-migrate-bar');
    var pctEl = document.getElementById('ms-migrate-pct');
    var logBox = document.getElementById('ms-migrate-log');
    var nextBtn = document.getElementById('ms-finish-btn');
    var errBox = document.getElementById('ms-migrate-error');

    function appendLog(msg) {
      if (!logBox) return;
      var now = new Date().toLocaleTimeString();
      logBox.textContent += '[' + now + '] ' + msg + '\n';
      logBox.scrollTop = logBox.scrollHeight;
    }

    startMigrateBtn.addEventListener('click', async function () {
      startMigrateBtn.disabled = true;
      if (errBox) errBox.style.display = 'none';
      if (logBox) logBox.textContent = '';

      for (var i = 0; i < tasks.length; i++) {
        var t = tasks[i];
        var row = document.getElementById('ms-task-' + t.key);
        var badge = row ? row.querySelector('.ms-pill') : null;
        if (row) row.className = 'ms-migrate-item running';
        if (badge) {
          badge.className = 'ms-pill ms-pill-warn';
          badge.textContent = 'Running...';
        }
        appendLog('Starting: ' + t.label + '...');

        try {
          var res = await postApi({ action: 'migrate_step', step_action: t.key });
          if (row) row.className = 'ms-migrate-item done';
          if (badge) {
            badge.className = 'ms-pill ms-pill-ok';
            badge.textContent = 'Completed';
          }
          appendLog('OK: ' + res.message);
          var pct = Math.round(((i + 1) / tasks.length) * 100);
          if (bar) bar.style.width = pct + '%';
          if (pctEl) pctEl.textContent = pct + '%';
        } catch (err) {
          if (row) row.className = 'ms-migrate-item error';
          if (badge) {
            badge.className = 'ms-pill ms-pill-err';
            badge.textContent = 'Failed';
          }
          appendLog('ERROR: ' + err.message);
          if (errBox) {
            errBox.style.display = 'block';
            errBox.textContent = 'Installation halted at "' + t.label + '": ' + err.message;
          }
          startMigrateBtn.disabled = false;
          startMigrateBtn.textContent = 'Retry Installation';
          return;
        }
      }

      if (nextBtn) {
        nextBtn.style.display = 'inline-flex';
      }
      startMigrateBtn.textContent = 'Installed Successfully';
      setTimeout(function () {
        window.location.href = '?step=7';
      }, 900);
    });
  }

  // Optional Log Viewer button (Locked / Step 7)
  var viewLogBtn = document.getElementById('ms-view-log-btn');
  var logModalBox = document.getElementById('ms-install-log-viewer');
  if (viewLogBtn && logModalBox) {
    viewLogBtn.addEventListener('click', function () {
      postApi({ action: 'view_log' })
        .then(function (res) {
          logModalBox.style.display = 'block';
          logModalBox.textContent = res.log || 'No log entries.';
        })
        .catch(function (err) {
          logModalBox.style.display = 'block';
          logModalBox.textContent = 'Unable to load log: ' + err.message;
        });
    });
  }
})();

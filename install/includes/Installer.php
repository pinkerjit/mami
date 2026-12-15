<?php
// +------------------------------------------------------------------------+
// | MamiSayol - Installer Core Service (PDO + Prepared Statements)
// | Copyright (c) 2026 Mamisayol. All rights reserved.
// +------------------------------------------------------------------------+

class MamiSayolInstaller
{
    public static function checkRequirements(): array
    {
        $phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
        $disableFuncs = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        $shellExecOk = is_callable('shell_exec') && !in_array('shell_exec', $disableFuncs, true);

        $extensions = [
            ['name' => 'PDO', 'desc' => 'PHP Data Objects for secure database access', 'ok' => extension_loaded('pdo'), 'required' => true],
            ['name' => 'PDO MySQL', 'desc' => 'PDO MySQL/MariaDB driver', 'ok' => extension_loaded('pdo_mysql'), 'required' => true],
            ['name' => 'MySQLi', 'desc' => 'MySQLi driver for application runtime', 'ok' => function_exists('mysqli_connect'), 'required' => true],
            ['name' => 'cURL', 'desc' => 'HTTP requests, social login, and API integrations', 'ok' => function_exists('curl_init'), 'required' => true],
            ['name' => 'GD Library', 'desc' => 'Image resizing, avatars, and thumbnails', 'ok' => extension_loaded('gd') && function_exists('gd_info'), 'required' => true],
            ['name' => 'Mbstring', 'desc' => 'UTF-8 multibyte string processing', 'ok' => extension_loaded('mbstring'), 'required' => true],
            ['name' => 'ZIP', 'desc' => 'Archive handling and backups', 'ok' => extension_loaded('zip'), 'required' => true],
            ['name' => 'JSON', 'desc' => 'JSON encoding/decoding support', 'ok' => extension_loaded('json'), 'required' => true],
            ['name' => 'OpenSSL', 'desc' => 'Cryptographic encryption and tokens', 'ok' => extension_loaded('openssl'), 'required' => true],
            ['name' => 'Fileinfo', 'desc' => 'MIME type verification for uploads', 'ok' => extension_loaded('fileinfo'), 'required' => true],
            ['name' => 'Calendar', 'desc' => 'Date and calendar calculations', 'ok' => extension_loaded('calendar'), 'required' => false],
        ];

        $phpConfigs = [
            ['name' => 'PHP Version', 'desc' => 'Minimum PHP 7.4+ (PHP 8.x supported)', 'value' => PHP_VERSION, 'ok' => $phpOk, 'required' => true],
            ['name' => 'allow_url_fopen', 'desc' => 'Required for remote media/assets', 'value' => ini_get('allow_url_fopen') ? 'Enabled' : 'Disabled', 'ok' => (bool)ini_get('allow_url_fopen'), 'required' => true],
            ['name' => 'memory_limit', 'desc' => 'Recommended 128M or higher', 'value' => (string)ini_get('memory_limit'), 'ok' => true, 'required' => false],
            ['name' => 'upload_max_filesize', 'desc' => 'Max single upload size', 'value' => (string)ini_get('upload_max_filesize'), 'ok' => true, 'required' => false],
            ['name' => 'post_max_size', 'desc' => 'Max POST payload size', 'value' => (string)ini_get('post_max_size'), 'ok' => true, 'required' => false],
            ['name' => 'shell_exec', 'desc' => 'Optional for FFmpeg video transcoding', 'value' => $shellExecOk ? 'Enabled' : 'Disabled', 'ok' => $shellExecOk, 'required' => false],
        ];

        $paths = [
            ['name' => 'config.php', 'desc' => 'Root database & site config file (writable)', 'path' => MAMISAYOL_ROOT . '/config.php', 'ok' => self::isPathWritable(MAMISAYOL_ROOT . '/config.php'), 'required' => true],
            ['name' => 'nodejs/config.json', 'desc' => 'Realtime server config file (writable)', 'path' => MAMISAYOL_ROOT . '/nodejs/config.json', 'ok' => self::isPathWritable(MAMISAYOL_ROOT . '/nodejs/config.json'), 'required' => true],
            ['name' => 'upload/', 'desc' => 'Media & logo uploads directory (writable)', 'path' => MAMISAYOL_ROOT . '/upload', 'ok' => is_dir(MAMISAYOL_ROOT . '/upload') && is_writable(MAMISAYOL_ROOT . '/upload'), 'required' => true],
            ['name' => 'install/storage/', 'desc' => 'Installer logs and SQL backups directory (writable)', 'path' => INSTALL_STORAGE_DIR, 'ok' => is_dir(INSTALL_STORAGE_DIR) && is_writable(INSTALL_STORAGE_DIR), 'required' => true],
            ['name' => '.htaccess', 'desc' => 'Apache URL rewrite & security rules', 'path' => MAMISAYOL_ROOT . '/.htaccess', 'ok' => file_exists(MAMISAYOL_ROOT . '/.htaccess'), 'required' => true],
            ['name' => 'mamisayol.sql', 'desc' => 'Base SQL schema file', 'path' => MAMISAYOL_ROOT . '/mamisayol.sql', 'ok' => file_exists(MAMISAYOL_ROOT . '/mamisayol.sql'), 'required' => true],
        ];

        $allPassed = true;
        foreach (array_merge($extensions, $phpConfigs, $paths) as $item) {
            if (!empty($item['required']) && empty($item['ok'])) {
                $allPassed = false;
                break;
            }
        }

        return [
            'extensions' => $extensions,
            'configs' => $phpConfigs,
            'paths' => $paths,
            'all_passed' => $allPassed,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name(),
            'os' => PHP_OS_FAMILY,
        ];
    }

    private static function isPathWritable(string $path): bool
    {
        if (file_exists($path)) {
            return is_writable($path);
        }
        return is_writable(dirname($path));
    }

    public static function validateDbInput(array $input): array
    {
        $host = trim((string)($input['host'] ?? 'localhost'));
        $port = (int)($input['port'] ?? 3306);
        $name = trim((string)($input['name'] ?? ''));
        $user = trim((string)($input['user'] ?? ''));
        $pass = (string)($input['pass'] ?? '');
        $prefix = trim((string)($input['prefix'] ?? ''));
        $mode = (($input['mode'] ?? 'safe') === 'fresh') ? 'fresh' : 'safe';
        $createDb = !empty($input['create_db']);
        $backupBefore = !empty($input['backup_before']);

        if ($host === '' || !preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $host)) {
            throw new InvalidArgumentException('Invalid database host name.');
        }
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Database port must be between 1 and 65535.');
        }
        if ($name === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            throw new InvalidArgumentException('Database name may only contain letters, numbers, and underscores.');
        }
        if ($user === '') {
            throw new InvalidArgumentException('Database username is required.');
        }
        if ($prefix !== '' && !preg_match('/^[a-zA-Z0-9_]{1,16}$/', $prefix)) {
            throw new InvalidArgumentException('Table prefix may only contain up to 16 letters, numbers, and underscores.');
        }

        return [
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => $user,
            'pass' => $pass,
            'prefix' => $prefix,
            'mode' => $mode,
            'create_db' => $createDb,
            'backup_before' => $backupBefore,
        ];
    }

    public static function createPdo(array $dbConfig, bool $selectDb = true): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d%s;charset=utf8mb4',
            $dbConfig['host'],
            (int)$dbConfig['port'],
            $selectDb ? ';dbname=' . $dbConfig['name'] : ''
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 8,
        ];
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4";
        }

        return new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $options);
    }

    public static function testConnection(array $input): array
    {
        $cfg = self::validateDbInput($input);
        $pdo = self::createPdo($cfg, false);
        $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();

        $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$cfg['name']]);
        $dbExists = (bool)$stmt->fetchColumn();

        $tablesCount = 0;
        if ($dbExists) {
            $tStmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
            $tStmt->execute([$cfg['name']]);
            $tablesCount = (int)$tStmt->fetchColumn();
        }

        return [
            'connected' => true,
            'version' => $version,
            'db_exists' => $dbExists,
            'tables_count' => $tablesCount,
            'database' => $cfg['name'],
        ];
    }

    public static function createBackup(array $dbConfig): string
    {
        $cfg = self::validateDbInput($dbConfig);
        $pdo = self::createPdo($cfg, true);

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (empty($tables)) {
            throw new RuntimeException('No tables found to backup.');
        }

        $filename = sprintf('backup_%s_%s.sql', preg_replace('/[^a-zA-Z0-9_]/', '', $cfg['name']), date('Ymd_His'));
        $fullPath = INSTALL_STORAGE_DIR . DIRECTORY_SEPARATOR . $filename;

        $fh = @fopen($fullPath, 'wb');
        if (!$fh) {
            throw new RuntimeException('Unable to write backup file in install/storage/.');
        }

        fwrite($fh, "-- MamiSayol Database Backup\n");
        fwrite($fh, "-- Database: `{$cfg['name']}`\n");
        fwrite($fh, "-- Generated: " . date('c') . "\n");
        fwrite($fh, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        foreach ($tables as $table) {
            $safeTable = str_replace('`', '``', $table);
            $createRow = $pdo->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql !== '') {
                fwrite($fh, "DROP TABLE IF EXISTS `{$safeTable}`;\n{$createSql};\n\n");
            }

            $rowsStmt = $pdo->query("SELECT * FROM `{$safeTable}`");
            while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
                $cols = array_map(function ($c) {
                    return '`' . str_replace('`', '``', $c) . '`';
                }, array_keys($row));
                $vals = array_map(function ($v) use ($pdo) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    return $pdo->quote((string)$v);
                }, array_values($row));
                fwrite($fh, sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $safeTable, implode(', ', $cols), implode(', ', $vals)));
            }
            fwrite($fh, "\n");
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fh);

        logInstall('INFO', 'Created database backup: ' . $filename);
        return $filename;
    }

    public static function runMigrationStep(string $action, array &$state): array
    {
        $dbCfg = self::validateDbInput($state['db']);

        switch ($action) {
            case 'backup':
                if (!empty($dbCfg['backup_before'])) {
                    try {
                        $test = self::testConnection($dbCfg);
                        if ($test['db_exists'] && $test['tables_count'] > 0) {
                            $file = self::createBackup($dbCfg);
                            $state['result']['backup_file'] = $file;
                            return ['message' => "Database backup saved ({$file})."];
                        }
                    } catch (Throwable $e) {
                        logInstall('WARN', 'Pre-install backup skipped: ' . $e->getMessage());
                        return ['message' => 'No existing data to backup; continuing.'];
                    }
                }
                return ['message' => 'Pre-install backup skipped (not requested).'];

            case 'prepare_db':
                $pdoServer = self::createPdo($dbCfg, false);
                $dbVersion = (string)$pdoServer->query('SELECT VERSION()')->fetchColumn();
                $state['result']['db_version'] = $dbVersion;

                if ($dbCfg['create_db']) {
                    $safeDb = str_replace('`', '``', $dbCfg['name']);
                    $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                }

                $pdo = self::createPdo($dbCfg, true);
                $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

                $importedStatements = 0;
                if ($dbCfg['mode'] === 'fresh' || count($existingTables) === 0) {
                    $sqlFile = MAMISAYOL_ROOT . DIRECTORY_SEPARATOR . 'mamisayol.sql';
                    if (!file_exists($sqlFile)) {
                        throw new RuntimeException('mamisayol.sql not found in root directory.');
                    }
                    $importedStatements = self::importSqlFile($pdo, $sqlFile);
                    logInstall('INFO', "Imported mamisayol.sql ({$importedStatements} statements).");
                }

                self::ensureInstallerMetadataTables($pdo, $dbCfg['prefix']);
                $tablesAfter = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                $state['result']['tables_count'] = count($tablesAfter);

                $msg = ($importedStatements > 0)
                    ? "Imported schema ({$importedStatements} SQL statements). Total tables: " . count($tablesAfter) . '.'
                    : "Verified existing database schema (" . count($tablesAfter) . " tables active).";
                return ['message' => $msg];

            case 'write_config':
                self::writeConfigFiles($state);
                logInstall('INFO', 'Generated config.php and nodejs/config.json.');
                return ['message' => 'Generated config.php and nodejs/config.json securely.'];

            case 'seed_data':
                $pdo = self::createPdo($dbCfg, true);
                self::seedSiteSettings($pdo, $state);
                self::seedDefaultCategories($pdo);
                self::seedDefaultPages($pdo, $state['site']);
                if (!empty($state['site']['demo_content'])) {
                    self::seedOptionalDemoContent($pdo);
                }
                logInstall('INFO', 'Seeded website settings, categories, and default pages.');
                return ['message' => 'Saved website settings, default categories, and legal/static pages.'];

            case 'create_admin':
                $pdo = self::createPdo($dbCfg, true);
                $admin = $state['admin'];
                if (empty($admin['username']) || empty($admin['email']) || empty($admin['password_hash'])) {
                    throw new RuntimeException('Administrator credentials are missing from session.');
                }
                $adminId = self::upsertAdminAccount($pdo, $admin);
                logInstall('INFO', "Configured administrator account '{$admin['username']}' (ID {$adminId}).");
                return ['message' => "Administrator account '{$admin['username']}' created with password_hash()."];

            case 'finalize_lock':
                $pdo = self::createPdo($dbCfg, true);
                $state['result']['completed_at'] = date('c');
                self::recordInstallAudit($pdo, $dbCfg['prefix'], $state);
                self::writeInstallLock($state);
                logInstall('INFO', 'Installation completed and installer locked (install.lock created).');
                return ['message' => 'Installation locked (install.lock created). Setup complete!'];

            default:
                throw new InvalidArgumentException('Unknown installation step.');
        }
    }

    private static function importSqlFile(PDO $pdo, string $sqlFile): int
    {
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            throw new RuntimeException('Unable to read mamisayol.sql.');
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $statements = self::splitSqlStatements($sql);
        $count = 0;

        foreach ($statements as $stmt) {
            $trim = ltrim($stmt);
            if ($trim === '') {
                continue;
            }
            $upper = strtoupper(substr($trim, 0, 18));
            if (strpos($upper, 'START TRANSACTION') === 0 || strpos($upper, 'COMMIT') === 0 || strpos($upper, 'SET AUTOCOMMIT') === 0) {
                continue;
            }
            // In fresh mode, make CREATE TABLE idempotent if tables already exist
            if (preg_match('/^CREATE\s+TABLE\s+`([^`]+)`/i', $trim, $m)) {
                $safe = str_replace('`', '``', $m[1]);
                $pdo->exec("DROP TABLE IF EXISTS `{$safe}`");
            }
            $pdo->exec($stmt);
            $count++;
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        return $count;
    }

    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            // Line comments outside quotes
            if (!$inSingle && !$inDouble && !$inBacktick) {
                if (($ch === '-' && $next === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) || $ch === '#') {
                    while ($i < $len && $sql[$i] !== "\n") {
                        $i++;
                    }
                    continue;
                }
                // Block comments (preserve MySQL conditional /*! ... */)
                if ($ch === '/' && $next === '*') {
                    $isConditional = ($i + 2 < $len && $sql[$i + 2] === '!');
                    $end = strpos($sql, '*/', $i + 2);
                    if ($end === false) {
                        break;
                    }
                    if ($isConditional) {
                        $buffer .= substr($sql, $i, $end - $i + 2);
                    }
                    $i = $end + 1;
                    continue;
                }
            }

            // Handle escapes inside single/double quotes
            if (($inSingle || $inDouble) && $ch === '\\') {
                $buffer .= $ch . $next;
                $i++;
                continue;
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                if ($inSingle && $next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            } elseif ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $ch;
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }
        return $statements;
    }

    private static function ensureInstallerMetadataTables(PDO $pdo, string $prefix): void
    {
        $settingsTable = $prefix . 'database_settings';
        $logsTable = $prefix . 'install_logs';

        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$settingsTable}` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `setting_key` varchar(100) NOT NULL,
            `setting_value` text NULL,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_setting_key` (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `{$logsTable}` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `action` varchar(100) NOT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'success',
            `details` text NULL,
            `ip_address` varchar(64) NOT NULL DEFAULT '',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private static function writeConfigFiles(array $state): void
    {
        $db = $state['db'];
        $site = $state['site'];
        $siteEncryptKey = bin2hex(random_bytes(20));

        $configPath = MAMISAYOL_ROOT . DIRECTORY_SEPARATOR . 'config.php';
        $phpContent = "<?php\n"
            . "// +------------------------------------------------------------------------+\n"
            . "// | @author Pinkerusham\n"
            . "// | @author_url 1: http://www.mamisayol.in\n"
            . "// | @author_url 2: http://pinkerusham.in\n"
            . "// | @author_email: pinkerusham@gmail.com\n"
            . "// +------------------------------------------------------------------------+\n"
            . "// | Mamisayol - Video Sharing Platform\n"
            . "// | Copyright (c) 2026 Mamisayol. All rights reserved.\n"
            . "// +------------------------------------------------------------------------+\n"
            . "// MySQL Hostname\n"
            . "\$sql_db_host = " . var_export($db['host'], true) . ";\n"
            . "// MySQL Port\n"
            . "\$sql_db_port = " . (int)$db['port'] . ";\n"
            . "// MySQL Database User\n"
            . "\$sql_db_user = " . var_export($db['user'], true) . ";\n"
            . "// MySQL Database Password\n"
            . "\$sql_db_pass = " . var_export($db['pass'], true) . ";\n"
            . "// MySQL Database Name\n"
            . "\$sql_db_name = " . var_export($db['name'], true) . ";\n"
            . "// Table Prefix\n"
            . "\$sql_db_prefix = " . var_export($db['prefix'], true) . ";\n\n"
            . "// Site URL\n"
            . "\$site_url = " . var_export(rtrim($site['url'], '/'), true) . ";\n\n"
            . "// Website Timezone\n"
            . "\$site_timezone = " . var_export($site['timezone'], true) . ";\n\n"
            . "// Purchase code\n"
            . "\$purchase_code = \"\";\n\n"
            . "\$auto_redirect = false;\n\n"
            . "\$siteEncryptKey = " . var_export($siteEncryptKey, true) . ";\n"
            . "?>\n";

        if (file_put_contents($configPath, $phpContent, LOCK_EX) === false) {
            throw new RuntimeException('Failed to write config.php. Check file permissions.');
        }

        $nodeJsonPath = MAMISAYOL_ROOT . DIRECTORY_SEPARATOR . 'nodejs' . DIRECTORY_SEPARATOR . 'config.json';
        $parsedUrl = parse_url($site['url']);
        $serverIp = !empty($parsedUrl['host']) ? $parsedUrl['host'] : 'localhost';
        $nodePayload = [
            'db_hostname' => $db['host'],
            'db_username' => $db['user'],
            'db_password' => $db['pass'],
            'db_dbname' => $db['name'],
            'site_url' => rtrim($site['url'], '/'),
            'server_ip' => $serverIp,
            'server_port' => 4545,
            'amazon' => false,
            'amazon_bucket' => '',
            'nodejs_message_update_interval' => 500,
            'ajax_message_update_interval' => 3000,
            'ssl' => (strpos($site['url'], 'https://') === 0),
            'ssl_privatekey_full_path' => '',
            'ssl_cert_full_path' => '',
        ];
        @file_put_contents($nodeJsonPath, json_encode($nodePayload, JSON_PRETTY_PRINT), LOCK_EX);
    }

    private static function upsertConfigKey(PDO $pdo, string $name, string $value): void
    {
        $check = $pdo->prepare('SELECT id FROM `config` WHERE `name` = ? LIMIT 1');
        $check->execute([$name]);
        $id = $check->fetchColumn();
        if ($id) {
            $upd = $pdo->prepare('UPDATE `config` SET `value` = ? WHERE `id` = ?');
            $upd->execute([$value, $id]);
        } else {
            $maxId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM `config`')->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO `config` (`id`, `name`, `value`) VALUES (?, ?, ?)');
            $ins->execute([$maxId + 1, $name, $value]);
        }
    }

    private static function seedSiteSettings(PDO $pdo, array $state): void
    {
        $site = $state['site'];
        $pairs = [
            'theme' => 'mamisayol',
            'name' => $site['name'],
            'title' => $site['title'] ?: $site['name'],
            'description' => $site['description'],
            'email' => $site['email'],
            'language' => $site['language'],
            'smtp_or_mail' => $site['smtp_or_mail'],
            'smtp_host' => $site['smtp_host'],
            'smtp_port' => $site['smtp_port'],
            'smtp_username' => $site['smtp_username'],
            'smtp_encryption' => $site['smtp_encryption'],
            'maintenance_mode' => $site['maintenance_mode'],
            'is_ok' => '1',
            'apps_api_id' => md5(uniqid('ms_app_', true)),
            'apps_api_key' => bin2hex(random_bytes(16)),
            'logo_cache' => (string)time(),
        ];

        if ($site['smtp_password'] !== '') {
            $pairs['smtp_password'] = $site['smtp_password'];
        }

        foreach ($pairs as $k => $v) {
            self::upsertConfigKey($pdo, $k, (string)$v);
        }
    }

    private static function seedDefaultCategories(PDO $pdo): void
    {
        $defaults = [
            ['lang_key' => 'film_animation', 'english' => 'Film & Animation'],
            ['lang_key' => 'music', 'english' => 'Music'],
            ['lang_key' => 'gaming', 'english' => 'Gaming'],
            ['lang_key' => 'sports', 'english' => 'Sports'],
            ['lang_key' => 'entertainment', 'english' => 'Entertainment'],
            ['lang_key' => 'news_politics', 'english' => 'News & Politics'],
            ['lang_key' => 'howto_style', 'english' => 'Howto & Style'],
            ['lang_key' => 'science_technology', 'english' => 'Science & Technology'],
            ['lang_key' => 'education', 'english' => 'Education'],
            ['lang_key' => 'other', 'english' => 'Other'],
        ];

        $check = $pdo->prepare("SELECT id FROM `langs` WHERE `lang_key` = ? AND `type` = 'category' LIMIT 1");
        $ins = $pdo->prepare("INSERT INTO `langs` (`lang_key`, `type`, `english`) VALUES (?, 'category', ?)");
        foreach ($defaults as $cat) {
            $check->execute([$cat['lang_key']]);
            if (!$check->fetchColumn()) {
                $ins->execute([$cat['lang_key'], $cat['english']]);
            }
        }
    }

    private static function seedDefaultPages(PDO $pdo, array $site): void
    {
        $siteName = h($site['name']);
        $termsDefaults = [
            'terms_of_use' => "&lt;h4&gt;Terms of Use - {$siteName}&lt;/h4&gt;&lt;p&gt;Welcome to {$siteName}. By accessing or using our video sharing platform, you agree to comply with these terms.&lt;/p&gt;",
            'privacy_policy' => "&lt;h4&gt;Privacy Policy - {$siteName}&lt;/h4&gt;&lt;p&gt;{$siteName} respects your privacy and protects your account information securely.&lt;/p&gt;",
            'about' => "&lt;h4&gt;About {$siteName}&lt;/h4&gt;&lt;p&gt;{$siteName} is a modern video sharing community built for creators and viewers.&lt;/p&gt;",
            'refund' => "&lt;h4&gt;Refund Policy&lt;/h4&gt;&lt;p&gt;Contact support at " . h($site['email']) . " for billing questions.&lt;/p&gt;",
        ];

        $checkTerm = $pdo->prepare('SELECT id, text FROM `terms` WHERE `type` = ? LIMIT 1');
        $insTerm = $pdo->prepare('INSERT INTO `terms` (`type`, `text`) VALUES (?, ?)');
        $updTerm = $pdo->prepare('UPDATE `terms` SET `text` = ? WHERE `id` = ?');

        foreach ($termsDefaults as $type => $text) {
            $checkTerm->execute([$type]);
            $row = $checkTerm->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $insTerm->execute([$type, $text]);
            } elseif (trim((string)$row['text']) === '') {
                $updTerm->execute([$text, $row['id']]);
            }
        }
    }

    private static function seedOptionalDemoContent(PDO $pdo): void
    {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM `videos`')->fetchColumn();
        if ($count > 0) {
            return;
        }
        // Keep clean if videos already exist; only insert welcome entry when empty
        $vidId = substr(bin2hex(random_bytes(6)), 0, 11);
        $stmt = $pdo->prepare("INSERT INTO `videos` (`video_id`, `user_id`, `short_id`, `title`, `description`, `thumbnail`, `video_location`, `youtube`, `time`, `time_date`, `registered`, `category_id`, `privacy`, `approved`) VALUES (?, 1, ?, ?, ?, 'upload/photos/thumbnail.jpg', '', 'dQw4w9WgXcQ', ?, ?, ?, 'music', 0, 1)");
        $stmt->execute([
            $vidId,
            substr($vidId, 0, 6),
            'Welcome to MamiSayol',
            'Sample welcome video added by the MamiSayol installation wizard.',
            time(),
            date('Y-m-d H:i:s'),
            date('n/Y'),
        ]);
    }

    private static function upsertAdminAccount(PDO $pdo, array $admin): int
    {
        $parts = preg_split('/\s+/', trim($admin['full_name']), 2);
        $firstName = $parts[0] ?? 'Admin';
        $lastName = $parts[1] ?? '';

        $check = $pdo->prepare('SELECT id FROM `users` WHERE `username` = ? OR `email` = ? LIMIT 1');
        $check->execute([$admin['username'], $admin['email']]);
        $existingId = $check->fetchColumn();

        if ($existingId) {
            $upd = $pdo->prepare('UPDATE `users` SET `username` = ?, `email` = ?, `password` = ?, `first_name` = ?, `last_name` = ?, `admin` = 1, `active` = 1, `verified` = 1 WHERE `id` = ?');
            $upd->execute([
                $admin['username'],
                $admin['email'],
                $admin['password_hash'],
                $firstName,
                $lastName,
                $existingId,
            ]);
            return (int)$existingId;
        }

        $ins = $pdo->prepare('INSERT INTO `users` (`username`, `email`, `ip_address`, `password`, `first_name`, `last_name`, `gender`, `email_code`, `language`, `active`, `admin`, `verified`, `last_active`, `registered`, `time`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, 1, ?, ?, ?)');
        $ins->execute([
            $admin['username'],
            $admin['email'],
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            $admin['password_hash'],
            $firstName,
            $lastName,
            'male',
            md5(uniqid('admin_', true)),
            'english',
            time(),
            date('n/Y'),
            time(),
        ]);
        return (int)$pdo->lastInsertId();
    }

    private static function recordInstallAudit(PDO $pdo, string $prefix, array $state): void
    {
        $settingsTable = $prefix . 'database_settings';
        $logsTable = $prefix . 'install_logs';

        $meta = [
            'app_version' => MAMISAYOL_VERSION,
            'schema_version' => '4.3.0',
            'db_version' => $state['result']['db_version'] ?? '',
            'table_prefix' => $prefix,
            'tables_count' => (string)($state['result']['tables_count'] ?? 0),
            'site_url' => $state['site']['url'] ?? '',
            'timezone' => $state['site']['timezone'] ?? 'UTC',
            'installed_at' => $state['result']['completed_at'] ?? date('c'),
        ];

        $stmt = $pdo->prepare("INSERT INTO `{$settingsTable}` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
        foreach ($meta as $k => $v) {
            $stmt->execute([$k, $v]);
        }

        $logStmt = $pdo->prepare("INSERT INTO `{$logsTable}` (`action`, `status`, `details`, `ip_address`) VALUES (?, ?, ?, ?)");
        $logStmt->execute([
            'wizard_install_complete',
            'success',
            json_encode([
                'version' => MAMISAYOL_VERSION,
                'mode' => $state['db']['mode'] ?? 'safe',
                'admin_username' => $state['admin']['username'] ?? '',
                'tables_count' => $state['result']['tables_count'] ?? 0,
            ]),
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }

    private static function writeInstallLock(array $state): void
    {
        $payload = [
            'locked' => true,
            'version' => MAMISAYOL_VERSION,
            'installed_at' => $state['result']['completed_at'] ?? date('c'),
            'site_url' => $state['site']['url'] ?? '',
            'database' => $state['db']['name'] ?? '',
            'tables_count' => $state['result']['tables_count'] ?? 0,
            'admin_username' => $state['admin']['username'] ?? '',
        ];
        file_put_contents(INSTALL_LOCK_FILE, json_encode($payload, JSON_PRETTY_PRINT), LOCK_EX);
    }
}

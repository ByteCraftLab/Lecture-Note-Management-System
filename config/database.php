<?php
// config/database.php

if (session_status() === PHP_SESSION_NONE) {
    // Start session with hardened cookie & strict mode options
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_strict_mode', 1);
    // If running over HTTPS, enable secure cookie flag
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// Dynamically detect the project's base path and full BASE_URL (works in htdocs root or any subfolder)
if (!defined('BASE_PATH')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: (__DIR__ . '/..'));
    $detectedPath = '';

    $scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $resolvedScript = $scriptFilename ? str_replace('\\', '/', realpath($scriptFilename) ?: $scriptFilename) : '';
    $scriptName     = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($resolvedScript !== '' && $scriptName !== '' && strpos($resolvedScript, $projectRoot) === 0) {
        $relativeScript = substr($resolvedScript, strlen($projectRoot));
        if ($relativeScript !== '' && substr($scriptName, -strlen($relativeScript)) === $relativeScript) {
            $detectedPath = substr($scriptName, 0, -strlen($relativeScript));
        }
    } elseif (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']), '/');
        if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
            $detectedPath = substr($projectRoot, strlen($docRoot));
        }
    }

    define('BASE_PATH', rtrim($detectedPath, '/'));
}

if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $protocol = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', $protocol . $host . BASE_PATH);
}


define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lecture_notes_db');
define('DB_PORT', '3306');

try {
    // Connect to MySQL server (without specifying DB name initially, to ensure we can create it if missing)
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
    
    // Dynamically check and construct tables if not exists (Zero-Config setup)
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'users'")->rowCount();
    if ($tableCheck === 0) {
        $sqlPath = __DIR__ . '/../database/schema.sql';
        if (file_exists($sqlPath)) {
            // Read schema file
            $sql = file_get_contents($sqlPath);
            // Execute schema SQL commands
            $pdo->exec($sql);
        }
    }

    // Idempotent schema migration: ensure extended profile columns exist on `users`
    $existingUserColumns = $pdo->query("SHOW COLUMNS FROM `users`")->fetchAll(PDO::FETCH_COLUMN);
    $profileColumns = [
        'first_name'    => 'VARCHAR(60) NULL',
        'last_name'     => 'VARCHAR(60) NULL',
        'phone'         => 'VARCHAR(30) NULL',
        'date_of_birth' => 'DATE NULL',
        'department'    => 'VARCHAR(120) NULL',
        'country'       => 'VARCHAR(100) NULL',
        'city'          => 'VARCHAR(100) NULL',
        'postal_code'   => 'VARCHAR(30) NULL',
        'bio'           => 'TEXT NULL',
    ];
    foreach ($profileColumns as $colName => $colDefinition) {
        if (!in_array($colName, $existingUserColumns, true)) {
            $pdo->exec("ALTER TABLE `users` ADD COLUMN `{$colName}` {$colDefinition}");
        }
    }
    
    // Auto-seed admin user if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $adminName = 'System Administrator';
        $adminEmail = 'admin@university.edu';
        $adminPassword = password_hash('AdminPassword123', PASSWORD_DEFAULT);
        $insertAdmin = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $insertAdmin->execute([$adminName, $adminEmail, $adminPassword]);
    }
    
    // Create uploads folders and secure with .htaccess
    $notesDir = __DIR__ . '/../uploads/notes';
    if (!is_dir($notesDir)) {
        mkdir($notesDir, 0777, true);
    }
    $profilesDir = __DIR__ . '/../uploads/profiles';
    if (!is_dir($profilesDir)) {
        mkdir($profilesDir, 0777, true);
    }
    
    // Place .htaccess in uploads directory to prevent execution of php/html scripts
    $htaccessNotes = $notesDir . '/.htaccess';
    if (!file_exists($htaccessNotes)) {
        file_put_contents($htaccessNotes, "ForceType application/octet-stream\n<Files *>\n  Header set Content-Disposition attachment\n  Header set X-Content-Type-Options nosniff\n</Files>\nRemoveHandler .php .phtml .php3 .php4 .php5 .php6 .php7 .php8 .phtml .pl .py .jsp .asp .sh .cgi\nRemoveType .php .phtml .php3 .php4 .php5 .php6 .php7 .php8 .phtml .pl .py .jsp .asp .sh .cgi\nphp_flag engine off\n");
    }
    $htaccessProfiles = $profilesDir . '/.htaccess';
    if (!file_exists($htaccessProfiles)) {
        file_put_contents($htaccessProfiles, "RemoveHandler .php .phtml .php3 .php4 .php5 .php6 .php7 .php8 .phtml .pl .py .jsp .asp .sh .cgi\nRemoveType .php .phtml .php3 .php4 .php5 .php6 .php7 .php8 .phtml .pl .py .jsp .asp .sh .cgi\nphp_flag engine off\n");
    }
    
} catch (PDOException $e) {
    error_log("EduNotes Database Connection Failure: " . $e->getMessage());
    http_response_code(503);
    die("Service temporarily unavailable. Please try again later.");
}

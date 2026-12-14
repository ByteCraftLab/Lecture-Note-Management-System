<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\config\database.php

if (session_status() === PHP_SESSION_NONE) {
    // Start session with secure options
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Strict');
    // If running over HTTPS, enable this:
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

// Determine the base URL path dynamically (supports subdirectories like /lecture_notes_portal)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$projectPath = '';
if (strpos($scriptName, '/lecture_notes_portal') !== false) {
    $projectPath = '/lecture_notes_portal';
}
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (!defined('BASE_URL')) {
    define('BASE_URL', $protocol . $host . $projectPath);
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
    die("Database Setup / Connection Failure: " . $e->getMessage());
}

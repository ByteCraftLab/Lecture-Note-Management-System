<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\auth\logout.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Log the logout action if user is authenticated
if (isset($_SESSION['user_id'])) {
    log_activity($pdo, $_SESSION['user_id'], 'Logout', 'User signed out manually.');
}

// Reset session variables
$_SESSION = [];

// Overwrite session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Terminate PHP session
session_destroy();

// Start fresh session to pass the logout alert feedback message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION['flash_success'] = "You have been successfully signed out.";

header("Location: " . BASE_URL . "/auth/login.php");
exit;

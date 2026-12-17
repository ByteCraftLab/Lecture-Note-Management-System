<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\index.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

check_session_timeout();

// Ensure route safety for main landing URL
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

// Redirect logged-in user to the matching folder dashboard
switch ($_SESSION['user_role']) {
    case 'admin':
        header("Location: " . BASE_URL . "/admin/dashboard.php");
        break;
    case 'lecturer':
        header("Location: " . BASE_URL . "/lecturer/dashboard.php");
        break;
    case 'student':
        header("Location: " . BASE_URL . "/student/dashboard.php");
        break;
    default:
        // Fallback for unconfigured roles
        header("Location: " . BASE_URL . "/auth/login.php");
}
exit;

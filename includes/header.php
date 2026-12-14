<?php
// includes/header.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Enforce session check and inactivity timeout
check_session_timeout();

// Retrieve logged-in user record if session active
$loggedInUser = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $loggedInUser = $stmt->fetch();

    // Fallback if user was deleted from database but session is still alive
    if (!$loggedInUser) {
        session_unset();
        session_destroy();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_error'] = "User account no longer exists. Session terminated.";
        header("Location: " . BASE_URL . "/auth/login.php");
        exit;
    }
}

$pageTitle = isset($pageTitle) ? $pageTitle : "EduNotes Portal";
// Use BASE_URL which correctly handles project subdirectory (e.g. /lecture_notes_portal)
$basePath = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="EduNotes Portal — University lecture notes management system for students, lecturers, and administrators.">

    <!-- Preconnect to Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?= $basePath ?>/assets/css/style.css">

    <!-- Apply saved theme immediately to prevent flash -->
    <script>
        (function() {
            var t = localStorage.getItem('edu-theme') ||
                    (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
    <div class="app-wrapper">
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Sidebar Navigation -->
            <?php include __DIR__ . '/sidebar.php'; ?>

            <div class="main-content">
                <!-- Top Navbar -->
                <header class="top-navbar">
                    <div class="container-fluid d-flex justify-content-between align-items-center px-0">
                        <!-- Mobile hamburger -->
                        <button class="btn btn-sm d-lg-none" id="sidebar-toggle" style="color: var(--text-secondary); border: 1px solid var(--border-color);" aria-label="Toggle Sidebar">
                            <i class="bi bi-list fs-5"></i>
                        </button>

                        <!-- Workspace label (desktop) -->
                        <div class="workspace-label d-none d-lg-flex">
                            <i class="bi bi-shield-check text-primary"></i>
                            <span class="text-capitalize"><?= e($_SESSION['user_role']) ?> Workspace</span>
                        </div>

                        <div class="d-flex align-items-center gap-3">
                            <!-- Dark mode toggle -->
                            <div class="theme-switch-wrapper">
                                <label class="theme-switch" for="theme-toggle" aria-label="Toggle Dark Mode">
                                    <input type="checkbox" id="theme-toggle">
                                    <span class="slider"></span>
                                </label>
                                <i class="bi bi-moon-stars-fill" style="font-size: 0.85rem; color: var(--text-muted);"></i>
                            </div>

                            <!-- Profile Dropdown -->
                            <div class="dropdown">
                                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle"
                                   id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                                   style="color: var(--text-primary);">
                                    <?php if ($loggedInUser && $loggedInUser['profile_picture'] && file_exists(__DIR__ . '/../uploads/profiles/' . $loggedInUser['profile_picture'])): ?>
                                        <img src="<?= $basePath ?>/uploads/profiles/<?= e($loggedInUser['profile_picture']) ?>"
                                             alt="Profile Photo" class="profile-avatar">
                                    <?php else: ?>
                                        <div class="avatar-initials">
                                            <?= strtoupper(substr($loggedInUser['name'] ?? 'U', 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="d-none d-md-inline fw-semibold" style="font-size: 0.875rem;">
                                        <?= e($loggedInUser['name'] ?? 'User') ?>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="profileDropdown">
                                    <li class="px-3 py-2 border-bottom mb-1" style="border-color: var(--border-color) !important;">
                                        <p class="mb-0 fw-semibold" style="font-size: 0.875rem;"><?= e($loggedInUser['name'] ?? '') ?></p>
                                        <p class="mb-0" style="font-size: 0.75rem; color: var(--text-muted);"><?= e($loggedInUser['email'] ?? '') ?></p>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?= $basePath ?>/profile.php">
                                            <i class="bi bi-person-circle"></i> My Profile
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="<?= $basePath ?>/auth/logout.php">
                                            <i class="bi bi-box-arrow-right"></i> Sign Out
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="content-body">
                    <!-- Flash Messages -->
                    <?= display_flash_messages() ?>
        <?php endif; ?>

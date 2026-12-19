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
$basePath = BASE_URL;
$currentRole = $_SESSION['user_role'] ?? '';
$isLecturerTopNav = ($currentRole === 'lecturer');
$topSearchAction = $currentRole === 'student' ? ($basePath . '/student/notes.php') : ($isLecturerTopNav ? ($basePath . '/lecturer/notes.php') : '');
$topSearchPlaceholder = ($currentRole === 'student' || $isLecturerTopNav) ? 'Search notes, courses...' : 'Search...';
$topAvatarUrl = (!empty($loggedInUser['profile_picture']) && is_file(__DIR__ . '/../uploads/profiles/' . $loggedInUser['profile_picture']))
    ? $basePath . '/uploads/profiles/' . rawurlencode($loggedInUser['profile_picture'])
    : '';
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
    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssFile): ?>
            <link rel="stylesheet" href="<?= $basePath ?>/<?= e(ltrim($cssFile, '/')) ?>">
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Default to light theme matching the clean Account Settings design -->
    <script>
        (function() {
            var t = localStorage.getItem('edu-theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
</head>
<body>
    <div class="app-wrapper">
        <?php if (isset($_SESSION['user_id'])): ?>
            <!-- Floating White Sidebar Navigation -->
            <?php include __DIR__ . '/sidebar.php'; ?>

            <div class="main-content">
                <!-- Top Bar -->
                <header class="top-navbar">
                    <div class="top-navbar-inner">
                        <div class="top-navbar-left">
                            <!-- Mobile hamburger -->
                            <button class="top-icon-btn d-lg-none" id="sidebar-toggle" aria-label="Toggle Sidebar">
                                <i class="bi bi-list fs-5"></i>
                            </button>

                            <?php if ($isLecturerTopNav): ?>
                                <a href="<?= e($basePath) ?>/index.php" class="top-brand" aria-label="EduNotes Portal home">
                                    <span class="top-brand-icon"><i class="bi bi-book-half" aria-hidden="true"></i></span>
                                    <span class="top-brand-text"><span class="brand-edu">Edu</span><span class="brand-notes">Notes</span> <small>Portal</small></span>
                                </a>
                                <nav class="top-nav-links" aria-label="Lecturer navigation">
                                    <a href="<?= e($basePath) ?>/lecturer/dashboard.php" class="top-nav-link <?= is_active_page('lecturer/dashboard.php') ?>">Dashboard</a>
                                    <a href="<?= e($basePath) ?>/lecturer/notes.php" class="top-nav-link <?= is_active_page('lecturer/notes.php') ?>">Lecture Notes</a>
                                    <a href="<?= e($basePath) ?>/profile.php" class="top-nav-link <?= is_active_page('profile.php') ?>">My Profile</a>
                                    <a href="<?= e($basePath) ?>/profile.php#securityCard" class="top-nav-link" id="topSecurityLink">Security</a>
                                </nav>
                            <?php endif; ?>

                            <!-- Pill Search Input -->
                            <?php if ($topSearchAction !== ''): ?>
                                <form action="<?= e($topSearchAction) ?>" method="GET" class="top-search-wrap">
                                    <input type="search" name="search" id="global-search-input" class="top-search-input"
                                           placeholder="<?= e($topSearchPlaceholder) ?>"
                                           value="<?= e($_GET['search'] ?? '') ?>" autocomplete="off">
                                    <button type="submit" class="top-search-btn" aria-label="Search">
                                        <i class="bi bi-search"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="top-search-wrap">
                                    <input type="search" id="global-search-input" class="top-search-input"
                                           placeholder="<?= e($topSearchPlaceholder) ?>" autocomplete="off">
                                    <span class="top-search-btn" aria-hidden="true">
                                        <i class="bi bi-search"></i>
                                    </span>
                                </div>
                            <?php endif; ?>

                            <!-- Date Display -->
                            <div class="top-date-label d-none d-md-block">
                                <?= e(date('l, j F')) ?>
                            </div>
                        </div>

                        <div class="top-navbar-right">
                            <?php if ($isLecturerTopNav): ?>
                                <a href="<?= e($basePath) ?>/profile.php" class="top-avatar-link" title="My Profile" aria-label="Open my profile">
                                    <?php if ($topAvatarUrl !== ''): ?>
                                        <img src="<?= e($topAvatarUrl) ?>" alt="<?= e($loggedInUser['name'] ?? '') ?>">
                                    <?php else: ?>
                                        <span><?= e(mb_strtoupper(mb_substr((string) ($loggedInUser['name'] ?? 'L'), 0, 1))) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endif; ?>

                            <!-- Hidden checkbox kept for main.js compatibility + visual button -->
                            <input type="checkbox" id="theme-toggle" class="visually-hidden" aria-label="Toggle Dark Mode">
                            <button type="button" class="top-icon-btn" id="theme-toggle-btn" title="Toggle Light / Dark Theme" aria-label="Toggle Light or Dark Theme">
                                <i class="bi bi-moon-stars" id="theme-toggle-icon"></i>
                            </button>

                            <!-- Quick Account / Notifications Dropdown -->
                            <div class="dropdown">
                                <button type="button" class="top-icon-btn position-relative" id="profileDropdown"
                                        data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account Menu">
                                    <i class="bi bi-bell"></i>
                                    <span class="top-icon-dot" aria-hidden="true"></span>
                                </button>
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
                                    <li>
                                        <a class="dropdown-item" href="<?= $basePath ?>/profile.php#securityCard">
                                            <i class="bi bi-shield-lock"></i> Change Password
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

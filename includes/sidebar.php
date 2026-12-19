<?php
// includes/sidebar.php

$userRole = $_SESSION['user_role'] ?? '';
$base = BASE_URL;
$sidebarUserName  = $loggedInUser['name'] ?? ($_SESSION['user_name'] ?? 'User');
$sidebarUserEmail = $loggedInUser['email'] ?? ($_SESSION['user_email'] ?? '');
$sidebarAvatar    = (!empty($loggedInUser['profile_picture']) && is_file(__DIR__ . '/../uploads/profiles/' . $loggedInUser['profile_picture']))
    ? $base . '/uploads/profiles/' . rawurlencode($loggedInUser['profile_picture'])
    : '';
$sidebarInitial   = strtoupper(substr($sidebarUserName, 0, 1));
$isProfileActive  = is_active_page('profile.php') !== '';
?>
<aside class="sidebar d-flex flex-column" id="sidebar">
    <!-- Brand -->
    <a href="<?= $base ?>/index.php" class="brand text-decoration-none">
        <div class="brand-icon"><i class="bi bi-book-half"></i></div>
        <div class="brand-text">
            <span class="brand-name"><span class="brand-edu">Edu</span><span class="brand-notes">Notes</span></span>
            <span class="brand-subtitle">Portal</span>
        </div>
        <span class="brand-chevron d-none d-lg-inline-flex" aria-hidden="true">
            <i class="bi bi-chevron-left"></i>
        </span>
    </a>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu flex-grow-1">

        <?php if ($userRole === 'admin'): ?>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/dashboard.php"
                   class="sidebar-link <?= is_active_page('admin/dashboard.php') ?>">
                    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/users.php"
                   class="sidebar-link <?= is_active_page('admin/users.php') ?>">
                    <i class="bi bi-people"></i><span>Manage Users</span>
                    <i class="bi bi-plus sidebar-trail" aria-hidden="true"></i>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/courses.php"
                   class="sidebar-link <?= is_active_page('admin/courses.php') ?>">
                    <i class="bi bi-journal-bookmark"></i><span>Manage Courses</span>
                    <i class="bi bi-plus sidebar-trail" aria-hidden="true"></i>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/assignments.php"
                   class="sidebar-link <?= is_active_page('admin/assignments.php') ?>">
                    <i class="bi bi-diagram-3"></i><span>Assign &amp; Register</span>
                </a>
            </li>

        <?php elseif ($userRole === 'lecturer'): ?>
            <li class="sidebar-item">
                <a href="<?= $base ?>/lecturer/dashboard.php"
                   class="sidebar-link <?= is_active_page('lecturer/dashboard.php') ?>">
                    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/lecturer/notes.php"
                   class="sidebar-link <?= is_active_page('lecturer/notes.php') ?>">
                    <i class="bi bi-file-earmark-pdf"></i><span>Manage Notes</span>
                    <i class="bi bi-plus sidebar-trail" aria-hidden="true"></i>
                </a>
            </li>

        <?php elseif ($userRole === 'student'): ?>
            <li class="sidebar-item">
                <a href="<?= $base ?>/student/dashboard.php"
                   class="sidebar-link <?= is_active_page('student/dashboard.php') ?>">
                    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/student/notes.php"
                   class="sidebar-link <?= is_active_page('student/notes.php') ?>">
                    <i class="bi bi-journal-text"></i><span>Lecture Notes</span>
                    <i class="bi bi-plus sidebar-trail" aria-hidden="true"></i>
                </a>
            </li>
        <?php endif; ?>

        <li class="sidebar-item">
            <a href="<?= $base ?>/profile.php"
               class="sidebar-link <?= is_active_page('profile.php') ?>">
                <i class="bi bi-person-circle"></i><span>My Profile</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= $base ?>/profile.php#securityCard" class="sidebar-link">
                <i class="bi bi-shield-lock"></i><span>Security</span>
            </a>
        </li>
    </ul>

    <!-- Bottom Account Menu & Profile Card -->
    <div class="sidebar-account" id="sidebarAccount">
        <div class="sidebar-account-menu <?= $isProfileActive ? 'is-open' : '' ?>" id="sidebarAccountMenu" role="menu">
            <div class="sidebar-account-menu-head">
                <?php if ($sidebarAvatar): ?>
                    <img src="<?= e($sidebarAvatar) ?>" alt="<?= e($sidebarUserName) ?>" class="sidebar-mini-avatar">
                <?php else: ?>
                    <div class="sidebar-mini-avatar sidebar-mini-initials"><?= e($sidebarInitial) ?></div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="sidebar-mini-name text-truncate"><?= e($sidebarUserName) ?></div>
                    <div class="sidebar-mini-email text-truncate"><?= e($sidebarUserEmail) ?></div>
                </div>
            </div>
            <a href="<?= $base ?>/profile.php" class="sidebar-account-link <?= $isProfileActive ? 'active' : '' ?>" role="menuitem">My Profile</a>
            <a href="<?= $base ?>/profile.php#securityCard" class="sidebar-account-link" role="menuitem">Change Password</a>
            <a href="<?= $base ?>/auth/logout.php" class="sidebar-account-link sidebar-account-logout" role="menuitem">Sign Out</a>
        </div>

        <button type="button" class="sidebar-user-pill" id="sidebarAccountToggle" aria-expanded="<?= $isProfileActive ? 'true' : 'false' ?>" aria-controls="sidebarAccountMenu">
            <?php if ($sidebarAvatar): ?>
                <img src="<?= e($sidebarAvatar) ?>" alt="<?= e($sidebarUserName) ?>" class="sidebar-pill-avatar">
            <?php else: ?>
                <div class="sidebar-pill-avatar sidebar-pill-initials"><?= e($sidebarInitial) ?></div>
            <?php endif; ?>
            <div class="sidebar-pill-info min-w-0">
                <div class="sidebar-pill-name text-truncate"><?= e($sidebarUserName) ?></div>
                <div class="sidebar-pill-email text-truncate"><?= e($sidebarUserEmail) ?></div>
            </div>
            <i class="bi bi-plus-lg sidebar-pill-plus" aria-hidden="true"></i>
        </button>
    </div>
</aside>

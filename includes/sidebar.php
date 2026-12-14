<?php
// includes/sidebar.php

$userRole = $_SESSION['user_role'] ?? '';
$base = BASE_URL;
?>
<aside class="sidebar d-flex flex-column" id="sidebar">
    <!-- Brand -->
    <div class="brand">
        <div class="brand-icon"><i class="bi bi-book-half"></i></div>
        <div class="brand-text">
            <span class="brand-name">EduNotes</span>
            <span class="brand-subtitle">Portal</span>
        </div>
    </div>

    <!-- Navigation Menu -->
    <ul class="sidebar-menu flex-grow-1">

        <?php if ($userRole === 'admin'): ?>
            <li><span class="sidebar-section-label">Management</span></li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/dashboard.php"
                   class="sidebar-link <?= is_active_page('admin/dashboard.php') ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/users.php"
                   class="sidebar-link <?= is_active_page('admin/users.php') ?>">
                    <i class="bi bi-people-fill"></i><span>Manage Users</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/courses.php"
                   class="sidebar-link <?= is_active_page('admin/courses.php') ?>">
                    <i class="bi bi-journal-bookmark-fill"></i><span>Manage Courses</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/admin/assignments.php"
                   class="sidebar-link <?= is_active_page('admin/assignments.php') ?>">
                    <i class="bi bi-link-45deg"></i><span>Assign &amp; Register</span>
                </a>
            </li>

        <?php elseif ($userRole === 'lecturer'): ?>
            <li><span class="sidebar-section-label">Lecturer Tools</span></li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/lecturer/dashboard.php"
                   class="sidebar-link <?= is_active_page('lecturer/dashboard.php') ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/lecturer/notes.php"
                   class="sidebar-link <?= is_active_page('lecturer/notes.php') ?>">
                    <i class="bi bi-file-earmark-pdf-fill"></i><span>Manage Notes</span>
                </a>
            </li>

        <?php elseif ($userRole === 'student'): ?>
            <li><span class="sidebar-section-label">Student Portal</span></li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/student/dashboard.php"
                   class="sidebar-link <?= is_active_page('student/dashboard.php') ?>">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-item">
                <a href="<?= $base ?>/student/notes.php"
                   class="sidebar-link <?= is_active_page('student/notes.php') ?>">
                    <i class="bi bi-journal-text"></i><span>Lecture Notes</span>
                </a>
            </li>
        <?php endif; ?>

        <!-- Shared Settings -->
        <li><span class="sidebar-section-label" style="margin-top: 0.5rem;">Account</span></li>
        <li class="sidebar-item">
            <a href="<?= $base ?>/profile.php"
               class="sidebar-link <?= is_active_page('profile.php') ?>">
                <i class="bi bi-person-gear"></i><span>My Profile</span>
            </a>
        </li>
        <li class="sidebar-item">
            <a href="<?= $base ?>/auth/logout.php" class="sidebar-link text-danger">
                <i class="bi bi-box-arrow-left"></i><span>Sign Out</span>
            </a>
        </li>
    </ul>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        &copy; <?= date('Y') ?> EduNotes Portal
    </div>
</aside>

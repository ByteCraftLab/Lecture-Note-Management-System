<?php
// auth/register.php

$pageTitle = "Student Registration — EduNotes Portal";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

check_session_timeout();

// Redirect if already logged in
if (isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':    header("Location: " . BASE_URL . "/admin/dashboard.php");    exit;
        case 'lecturer': header("Location: " . BASE_URL . "/lecturer/dashboard.php"); exit;
        case 'student':  header("Location: " . BASE_URL . "/student/dashboard.php");  exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'Security validation failed. Please try again.');
    } else {
        $name             = trim($_POST['name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $password         = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
            set_flash_message('danger', 'All fields are required.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash_message('danger', 'Please enter a valid email address.');
        } elseif ($password !== $confirm_password) {
            set_flash_message('danger', 'Passwords do not match.');
        } elseif (strlen($password) < 8) {
            set_flash_message('danger', 'Password must be at least 8 characters long.');
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                set_flash_message('danger', 'This email is already registered. Please sign in instead.');
            } else {
                try {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt   = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'student')");
                    $stmt->execute([$name, $email, $hashed]);
                    $userId = $pdo->lastInsertId();

                    log_activity($pdo, $userId, 'Registration', 'New student registered.');

                    session_regenerate_id(true);
                    $_SESSION['user_id']       = $userId;
                    $_SESSION['user_name']     = $name;
                    $_SESSION['user_email']    = $email;
                    $_SESSION['user_role']     = 'student';
                    $_SESSION['last_activity'] = time();

                    log_activity($pdo, $userId, 'Login', 'Auto-logged in after registration.');
                    set_flash_message('success', 'Welcome to EduNotes Portal! Your account has been created.');
                    header("Location: " . BASE_URL . "/student/dashboard.php");
                    exit;
                } catch (PDOException $e) {
                    set_flash_message('danger', 'Registration failed due to a server error. Please try again.');
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">

    <!-- Left Decorative Panel -->
    <div class="auth-panel-left">
        <div class="blob-1"></div>
        <div class="blob-2"></div>
        <div class="blob-3"></div>

        <div class="auth-branding">
            <div class="auth-logo"><i class="bi bi-book-half"></i></div>
            <h1>Join EduNotes</h1>
            <p>Create your student account and access lecture notes from all your enrolled courses instantly.</p>

            <div class="auth-features">
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                    </div>
                    <span>PDF notes for every course</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-phone-fill" style="color:#10b981"></i>
                    </div>
                    <span>Access on any device, anytime</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-bell-fill" style="color:#f59e0b"></i>
                    </div>
                    <span>Stay updated with new uploads</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-people-fill" style="color:#8b5cf6"></i>
                    </div>
                    <span>Connect with your courses and lecturers</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="auth-panel-right">
        <!-- Theme Toggle -->
        <div class="auth-theme-toggle">
            <div class="theme-switch-wrapper">
                <label class="theme-switch" for="theme-toggle" aria-label="Toggle Dark Mode">
                    <input type="checkbox" id="theme-toggle">
                    <span class="slider"></span>
                </label>
                <i class="bi bi-moon-stars-fill" style="font-size: 0.85rem; color: var(--text-muted);"></i>
            </div>
        </div>

        <div class="auth-card">
            <!-- Header -->
            <div class="auth-card-header">
                <div class="logo-icon"><i class="bi bi-person-plus-fill"></i></div>
                <h2>Create Account</h2>
                <p>Fill in your details below to get started as a student</p>
            </div>

            <!-- Flash Messages -->
            <?= display_flash_messages() ?>

            <!-- Admin/Lecturer Notice -->
            <div class="auth-notice" style="background: rgba(245,158,11,0.08); border-color: rgba(245,158,11,0.2); color: #92400e;">
                <i class="bi bi-exclamation-triangle-fill" style="color: var(--accent-amber);"></i>
                <span>
                    <strong>Lecturer &amp; Admin accounts</strong> can only be created by an administrator.
                    Contact <a href="mailto:admin@university.edu" style="color:inherit;font-weight:600;">admin@university.edu</a> for access.
                </span>
            </div>

            <!-- Registration Form -->
            <form action="<?= BASE_URL ?>/auth/register.php" method="POST" id="registration-form" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text"
                           id="name"
                           name="name"
                           class="form-control-custom"
                           autocomplete="name"
                           enterkeyhint="next"
                           placeholder="e.g. John Doe"
                           value="<?= e($_POST['name'] ?? '') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-control-custom"
                           autocomplete="username"
                           enterkeyhint="next"
                           placeholder="e.g. student@university.edu"
                           value="<?= e($_POST['email'] ?? '') ?>"
                           required>
                </div>

                <div class="form-group">
                    <label for="reg-password" class="form-label">Password</label>
                    <div class="password-field">
                        <input type="password"
                               id="reg-password"
                               name="password"
                               class="form-control-custom"
                               autocomplete="new-password"
                               enterkeyhint="next"
                               minlength="8"
                               placeholder="Minimum 8 characters"
                               required>
                        <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.4rem;">
                    <label for="reg-confirm-password" class="form-label">Confirm Password</label>
                    <div class="password-field">
                        <input type="password"
                               id="reg-confirm-password"
                               name="confirm_password"
                               class="form-control-custom"
                               autocomplete="new-password"
                               enterkeyhint="done"
                               placeholder="Re-enter your password"
                               required>
                        <button type="button" class="password-toggle" aria-label="Show confirm password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary-custom w-100">
                    <i class="bi bi-person-check-fill"></i>
                    Create My Account
                </button>
            </form>

            <!-- Login Link -->
            <div class="auth-footer-link">
                Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign in</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

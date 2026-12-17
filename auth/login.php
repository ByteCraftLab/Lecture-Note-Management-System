<?php
// auth/login.php

$pageTitle = "Sign In — EduNotes Portal";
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
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            set_flash_message('danger', 'Please enter both email and password.');
        } else {
            // Brute-force protection: limit to 5 failed attempts per IP in 15 minutes
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $rateStmt = $pdo->prepare("
                SELECT COUNT(*) FROM activity_logs
                WHERE action = 'Failed Login'
                  AND ip_address = :ip
                  AND created_at >= (NOW() - INTERVAL 15 MINUTE)
            ");
            $rateStmt->execute([':ip' => $clientIp]);
            if ((int) $rateStmt->fetchColumn() >= 5) {
                set_flash_message('danger', 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.');
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id']       = $user['id'];
                    $_SESSION['user_name']     = $user['name'];
                    $_SESSION['user_email']    = $user['email'];
                    $_SESSION['user_role']     = $user['role'];
                    $_SESSION['last_activity'] = time();

                    log_activity($pdo, $user['id'], 'Login', 'Logged in successfully.');

                    switch ($user['role']) {
                        case 'admin':    header("Location: " . BASE_URL . "/admin/dashboard.php");    break;
                        case 'lecturer': header("Location: " . BASE_URL . "/lecturer/dashboard.php"); break;
                        case 'student':  header("Location: " . BASE_URL . "/student/dashboard.php");  break;
                        default:         header("Location: " . BASE_URL . "/auth/login.php");         break;
                    }
                    exit;
                } else {
                    log_activity($pdo, null, 'Failed Login', 'Failed login attempt: ' . $email);
                    set_flash_message('danger', 'Invalid email or password. Please try again.');
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- AUTH PAGE LAYOUT -->
<div class="auth-page">

    <!-- Left Decorative Panel -->
    <div class="auth-panel-left">
        <div class="blob-1"></div>
        <div class="blob-2"></div>
        <div class="blob-3"></div>

        <div class="auth-branding">
            <div class="auth-logo"><i class="bi bi-book-half"></i></div>
            <h1>EduNotes Portal</h1>
            <p>Your centralized platform for lecture notes, course materials, and academic resources.</p>

            <div class="auth-features">
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                    </div>
                    <span>Instant access to course materials</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-shield-lock-fill" style="color:#06b6d4"></i>
                    </div>
                    <span>Secure, role-based access control</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-cloud-arrow-down-fill" style="color:#10b981"></i>
                    </div>
                    <span>Download PDF notes anytime</span>
                </div>
                <div class="auth-feature-item">
                    <div class="d-flex align-items-center justify-content-center" style="width:34px;height:34px;border-radius:8px;background:rgba(255,255,255,0.1)">
                        <i class="bi bi-bar-chart-line-fill" style="color:#8b5cf6"></i>
                    </div>
                    <span>Track uploads and engagement</span>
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
                <div class="logo-icon"><i class="bi bi-box-arrow-in-right"></i></div>
                <h2>Welcome back</h2>
                <p>Sign in to your account to continue</p>
            </div>

            <!-- Flash Messages -->
            <?= display_flash_messages() ?>

            <!-- Role Selector Tabs -->
            <div class="role-tabs" role="tablist" aria-label="Select your account type">
                <button class="role-tab active" data-role="student" role="tab" aria-selected="true" type="button">
                    <i class="bi bi-mortarboard-fill"></i> Student
                </button>
                <button class="role-tab" data-role="lecturer" role="tab" aria-selected="false" type="button">
                    <i class="bi bi-person-workspace"></i> Lecturer
                </button>
                <button class="role-tab" data-role="admin" role="tab" aria-selected="false" type="button">
                    <i class="bi bi-shield-fill"></i> Admin
                </button>
            </div>

            <!-- Role-specific notices -->
            <div id="notice-student" class="role-notice auth-notice" style="display:none;">
                <i class="bi bi-info-circle-fill"></i>
                <span>Use your university student email to sign in.</span>
            </div>
            <div id="notice-lecturer" class="role-notice auth-notice" style="display:none;">
                <i class="bi bi-info-circle-fill"></i>
                <span>Lecturer accounts are created by administrators. Contact admin if you need access.</span>
            </div>
            <div id="notice-admin" class="role-notice auth-notice" style="display:none;">
                <i class="bi bi-info-circle-fill"></i>
                <span>Administrator login. Sign in with your administrator credentials.</span>
            </div>

            <!-- Sign In Form -->
            <form action="<?= BASE_URL ?>/auth/login.php" method="POST" id="login-form" novalidate>
                <?= csrf_field() ?>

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
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label mb-0">Password</label>
                        <a href="#" class="text-decoration-none"
                           style="font-size: 0.8rem; color: var(--primary); font-weight: 500;"
                           onclick="alert('Password resets are handled by your administrator. Contact admin@university.edu for help.'); return false;">
                            Forgot password?
                        </a>
                    </div>
                    <div class="password-field">
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control-custom"
                               autocomplete="current-password"
                               enterkeyhint="done"
                               placeholder="••••••••••"
                               required>
                        <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary-custom w-100 mt-1" id="login-btn">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Sign In
                </button>
            </form>

            <!-- Register Link -->
            <div class="auth-footer-link">
                New student? <a href="<?= BASE_URL ?>/auth/register.php">Create an account</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

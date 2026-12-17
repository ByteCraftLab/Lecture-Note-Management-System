<?php
// config/helpers.php

// Ensure session is started and security headers sent
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 0. Global HTTP Security Headers
function send_security_headers() {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com data:; img-src 'self' data: blob:; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
    if (isset($_SESSION['user_id'])) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}
send_security_headers();

// 1. Output escaping for XSS prevention
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// 2. Logging helper
function log_activity($pdo, $userId, $action, $details) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $ip]);
    } catch (Exception $e) {
        // Silently ignore to prevent app crash if logging fails
    }
}

// 3. CSRF Protection
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(generate_csrf_token()) . '">';
}

// 4. Session Validation and Timeout Enforcer
function check_session_timeout() {
    if (isset($_SESSION['user_id'])) {
        $timeout = 900; // 15 minutes (900 seconds)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
            require_once __DIR__ . '/database.php';
            global $pdo;
            log_activity($pdo, $_SESSION['user_id'], 'Timeout', 'Session timed out due to inactivity.');
            
            // Clean up session details
            session_unset();
            session_destroy();
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['flash_error'] = "Your session has expired due to inactivity. Please log in again.";
            
            header("Location: " . BASE_URL . "/auth/login.php");
            exit;
        }
        $_SESSION['last_activity'] = time();
    }
}

function require_role($roles) {
    check_session_timeout();
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
        $_SESSION['flash_error'] = "Please log in to access this page.";
        header("Location: " . BASE_URL . "/auth/login.php");
        exit;
    }
    
    if (!in_array($_SESSION['user_role'], $roles)) {
        $_SESSION['flash_error'] = "Unauthorized access. You do not have permissions to view that page.";
        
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
                header("Location: " . BASE_URL . "/auth/login.php");
        }
        exit;
    }
}

// 5. Flash Message Management
function set_flash_message($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

function display_flash_messages() {
    $types = ['success', 'danger', 'info', 'warning', 'error'];
    $html = '';
    foreach ($types as $type) {
        $key = 'flash_' . $type;
        if (isset($_SESSION[$key])) {
            $class = ($type === 'error' || $type === 'danger') ? 'danger' : $type;
            $html .= '<div class="alert alert-' . $class . ' alert-dismissible fade show shadow-sm" role="alert">';
            $html .= '<div class="d-flex align-items-center">';
            if ($class === 'success') {
                $html .= '<i class="bi bi-check-circle-fill me-2 fs-5"></i>';
            } else if ($class === 'danger') {
                $html .= '<i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>';
            } else {
                $html .= '<i class="bi bi-info-circle-fill me-2 fs-5"></i>';
            }
            $html .= '<div>' . e($_SESSION[$key]) . '</div>';
            $html .= '</div>';
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            $html .= '</div>';
            unset($_SESSION[$key]);
        }
    }
    return $html;
}

// 6. Navigation Active Utility
function is_active_page($page_name) {
    $current_uri = $_SERVER['REQUEST_URI'];
    return (strpos($current_uri, $page_name) !== false) ? 'active' : '';
}

// 7. File Upload Validation (PDF files only, max size 20MB)
function handle_pdf_upload($file, &$error_msg) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $upload_errors = [
            UPLOAD_ERR_INI_SIZE   => "The uploaded file exceeds the upload_max_filesize directive in php.ini.",
            UPLOAD_ERR_FORM_SIZE  => "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.",
            UPLOAD_ERR_PARTIAL    => "The uploaded file was only partially uploaded.",
            UPLOAD_ERR_NO_FILE    => "No file was uploaded.",
            UPLOAD_ERR_NO_TMP_DIR => "Missing a temporary folder.",
            UPLOAD_ERR_CANT_WRITE => "Failed to write file to disk.",
            UPLOAD_ERR_EXTENSION  => "A PHP extension stopped the file upload."
        ];
        $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $error_msg = $upload_errors[$error_code] ?? "Unknown file upload error.";
        return false;
    }
    
    // Check size limit: 20MB (20 * 1024 * 1024)
    $maxSize = 20 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        $error_msg = "File size exceeds the maximum limit of 20MB.";
        return false;
    }
    
    // Validate MIME type & file extension
    $allowedMime = ['application/pdf'];
    if (!function_exists('mime_content_type')) {
        $error_msg = "Server PHP configuration is missing mime_content_type validation support.";
        return false;
    }
    $fileMime = mime_content_type($file['tmp_name']);
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf' || !in_array($fileMime, $allowedMime) || !in_array($realMime, $allowedMime)) {
        $error_msg = "Invalid file format. Only PDF files are allowed.";
        return false;
    }
    
    // Generate unique name to prevent directory traversal and file collisions
    $uniqueName = bin2hex(random_bytes(16)) . '_' . time() . '.pdf';
    $destPath = __DIR__ . '/../uploads/notes/' . $uniqueName;
    
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return $uniqueName;
    } else {
        $error_msg = "Failed to save file on the server. Please verify uploads directory permissions.";
        return false;
    }
}

// 8. Profile Picture Upload Helper (Image files only, max 2MB)
function handle_profile_pic_upload($file, &$error_msg) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_msg = "Error uploading profile picture.";
        return false;
    }
    
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxSize) {
        $error_msg = "Profile image exceeds maximum size limit of 2MB.";
        return false;
    }
    
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }
    $imageInfo = @getimagesize($file['tmp_name']);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)
        || !$realMime || !in_array($realMime, $allowedMimes, true)
        || $imageInfo === false || !in_array($imageInfo['mime'] ?? '', $allowedMimes, true)) {
        $error_msg = "Invalid format. Only genuine JPG, PNG, GIF, and WEBP image files are supported.";
        return false;
    }
    
    $uniqueName = 'profile_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
    $destPath = __DIR__ . '/../uploads/profiles/' . $uniqueName;
    
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return $uniqueName;
    } else {
        $error_msg = "Failed to write profile image to uploads folder.";
        return false;
    }
}

// 9. Prevent Double Form Submission Token & CSRF Security Validation
function validate_post_request() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF verification failed. Form submission rejected.');
        $fallback = defined('BASE_URL') ? BASE_URL . '/index.php' : '/index.php';
        header("Location: " . $fallback);
        exit;
    }
    return true;
}

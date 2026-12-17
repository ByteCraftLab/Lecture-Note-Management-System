<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\profile.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Safe for all authenticated roles
require_role(['admin', 'lecturer', 'student']);

$pageTitle = "My Profile - EduNotes Portal";
$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

// Handle POST submissions (profile update / password change / profile pic upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF verification failed. Action rejected.');
        header("Location: " . BASE_URL . "/profile.php");
        exit;
    }
    
    $actionType = $_POST['action_type'] ?? '';
    
    // 1. Handle Details and Picture Upload
    if ($actionType === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        
        if (empty($name)) {
            $error = "Name cannot be empty.";
        } else {
            try {
                $profilePicName = null;
                
                // Process image file if uploaded
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $uploadResult = handle_profile_pic_upload($_FILES['profile_pic'], $error);
                    if ($uploadResult) {
                        $profilePicName = $uploadResult;
                        
                        // Delete old profile picture if exists
                        $oldPicStmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
                        $oldPicStmt->execute([$userId]);
                        $oldPic = $oldPicStmt->fetchColumn();
                        if ($oldPic) {
                            $oldPath = __DIR__ . '/uploads/profiles/' . $oldPic;
                            if (file_exists($oldPath) && !is_dir($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                    }
                }
                
                if (empty($error)) {
                    if ($profilePicName) {
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, profile_picture = ? WHERE id = ?");
                        $stmt->execute([$name, $profilePicName, $userId]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
                        $stmt->execute([$name, $userId]);
                    }
                    
                    $_SESSION['user_name'] = $name; // Update active session name
                    log_activity($pdo, $userId, 'Update Profile', 'Updated personal profile details.');
                    set_flash_message('success', 'Profile details updated successfully.');
                    header("Location: " . BASE_URL . "/profile.php");
                    exit;
                }
            } catch (PDOException $e) {
                $error = "Database error. Failed to save profile details.";
            }
        }
    } 
    // 2. Handle Password Modification
    elseif ($actionType === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = "All password fields are required.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "New passwords do not match.";
        } elseif (strlen($newPassword) < 6) {
            $error = "New password must be at least 6 characters long.";
        } else {
            // Verify current password first
            $checkStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $checkStmt->execute([$userId]);
            $hash = $checkStmt->fetchColumn();
            
            if ($hash && password_verify($currentPassword, $hash)) {
                try {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $updateStmt->execute([$newHash, $userId]);
                    
                    log_activity($pdo, $userId, 'Change Password', 'Changed account password.');
                    set_flash_message('success', 'Password updated successfully.');
                    header("Location: " . BASE_URL . "/profile.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Failed to update password in database.";
                }
            } else {
                $error = "Incorrect current password. Verification failed.";
            }
        }
    }
    
    if (!empty($error)) {
        set_flash_message('danger', $error);
    }
}

// Fetch fresh details for profile rendering
$profileStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$profileStmt->execute([$userId]);
$user = $profileStmt->fetch();

// Fetch this user's history logs
$logsStmt = $pdo->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$logsStmt->execute([$userId]);
$myLogs = $logsStmt->fetchAll();

// Student-only metadata for the redesigned student profile view
$isStudentProfile = (($_SESSION['user_role'] ?? '') === 'student');
$studentCourses = [];
if ($isStudentProfile) {
    $courseStmt = $pdo->prepare("
        SELECT c.course_code, c.course_name
        FROM student_courses sc
        JOIN courses c ON sc.course_id = c.id
        WHERE sc.student_id = ?
        ORDER BY c.course_code ASC
    ");
    $courseStmt->execute([$userId]);
    $studentCourses = $courseStmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($isStudentProfile): ?>
    <?php
    $hasProfilePic = !empty($user['profile_picture']) && file_exists(__DIR__ . '/uploads/profiles/' . $user['profile_picture']);
    $courseSummary = count($studentCourses) > 0
        ? implode(', ', array_column($studentCourses, 'course_code'))
        : 'No courses enrolled';
    $memberSince = !empty($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : 'N/A';
    ?>
    <div class="container-fluid px-0 student-profile-view">
        <!-- Page Header & Breadcrumb -->
        <div class="sp-page-header">
            <div>
                <nav aria-label="breadcrumb" class="mb-2">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/dashboard.php" class="text-decoration-none">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Profile Settings</li>
                    </ol>
                </nav>
                <h3 class="sp-page-title">My Profile</h3>
            </div>
            <div class="text-secondary small">
                <i class="bi bi-calendar3 me-1"></i>Member since <?= e($memberSince) ?>
            </div>
        </div>

        <!-- Profile Summary Card -->
        <div class="sp-card mb-4">
            <div class="sp-summary-card">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div class="sp-avatar-wrap">
                        <?php if ($hasProfilePic): ?>
                            <img src="<?= BASE_URL ?>/uploads/profiles/<?= e($user['profile_picture']) ?>" alt="Profile Avatar" class="sp-avatar">
                        <?php else: ?>
                            <div class="sp-avatar-initials">
                                <?= strtoupper(substr($user['name'] ?? 'S', 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <label for="profile_pic" class="sp-avatar-badge" title="Change Profile Photo">
                            <i class="bi bi-camera-fill"></i>
                        </label>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h4 class="fw-bold mb-0"><?= e($user['name']) ?></h4>
                            <span class="sp-role-pill"><i class="bi bi-mortarboard-fill"></i> Student</span>
                        </div>
                        <div class="text-secondary small mb-1">
                            <i class="bi bi-envelope me-1"></i><?= e($user['email']) ?>
                        </div>
                        <div class="text-muted small">
                            <i class="bi bi-journal-bookmark me-1"></i><?= count($studentCourses) ?> Enrolled Course<?= count($studentCourses) === 1 ? '' : 's' ?>
                            <?php if (count($studentCourses) > 0): ?>
                                &middot; <?= e($courseSummary) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <a href="#edit-account-card" class="sp-edit-btn">
                    <i class="bi bi-pencil-square"></i> Edit Profile
                </a>
            </div>
        </div>

        <div class="row g-4">
            <!-- Main Column: Personal Information, Account Update & Security -->
            <div class="col-12 col-lg-8">
                <!-- Personal Information Card -->
                <div class="sp-card mb-4">
                    <div class="sp-card-header">
                        <h5 class="sp-card-title">
                            <i class="bi bi-person-vcard text-primary"></i> Personal Information
                        </h5>
                        <a href="#edit-account-card" class="sp-edit-btn">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                    </div>
                    <div class="row g-4">
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">Full Name</div>
                            <div class="sp-info-value"><?= e($user['name']) ?></div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">Email Address</div>
                            <div class="sp-info-value"><?= e($user['email']) ?></div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">User Role</div>
                            <div class="sp-info-value text-capitalize"><?= e($user['role']) ?></div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">Student ID</div>
                            <div class="sp-info-value font-monospace">#STU-<?= str_pad((string)(int)$user['id'], 4, '0', STR_PAD_LEFT) ?></div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">Enrolled Courses</div>
                            <div class="sp-info-value"><?= e($courseSummary) ?></div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-4">
                            <div class="sp-info-label">Account Created</div>
                            <div class="sp-info-value"><?= e($memberSince) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Profile Photo & Account Update Card -->
                <div class="sp-card mb-4" id="edit-account-card">
                    <div class="sp-card-header">
                        <h5 class="sp-card-title">
                            <i class="bi bi-person-gear text-primary"></i> Profile Photo &amp; Account Update
                        </h5>
                    </div>
                    <form action="<?= BASE_URL ?>/profile.php" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_type" value="update_profile">

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="name" class="form-label small fw-semibold text-secondary">Full Name</label>
                                <input type="text" class="form-control form-control-custom" id="name" name="name" required value="<?= e($user['name']) ?>">
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="profile_pic" class="form-label small fw-semibold text-secondary">Upload Profile Photo</label>
                                <input type="file" class="form-control form-control-custom" id="profile_pic" name="profile_pic" accept="image/*">
                                <div class="form-text text-muted small" style="font-size: 0.75rem;">Allowed: JPG, PNG, GIF, WEBP. Max size: 2MB.</div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary-custom px-4 py-2">
                                <i class="bi bi-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security & Password Card -->
                <div class="sp-card">
                    <div class="sp-card-header">
                        <h5 class="sp-card-title">
                            <i class="bi bi-shield-lock text-primary"></i> Security &amp; Password
                        </h5>
                    </div>
                    <form action="<?= BASE_URL ?>/profile.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_type" value="change_password">

                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label for="current_password" class="form-label small fw-semibold text-secondary">Current Password</label>
                                <input type="password" class="form-control form-control-custom" id="current_password" name="current_password" required placeholder="••••••••">
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="new_password" class="form-label small fw-semibold text-secondary">New Password</label>
                                <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" required placeholder="Minimum 6 characters">
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm New Password</label>
                                <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-outline-danger rounded-3 px-4 py-2">
                                <i class="bi bi-key-fill me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column: Session History / Account Activity -->
            <div class="col-12 col-lg-4">
                <div class="sp-card h-100">
                    <div class="sp-card-header">
                        <h5 class="sp-card-title">
                            <i class="bi bi-journal-text text-primary"></i> My Session History
                        </h5>
                    </div>
                    <p class="text-secondary small mb-3">Review recent logins and updates executed on your account details.</p>

                    <?php if (count($myLogs) > 0): ?>
                        <div>
                            <?php foreach ($myLogs as $log): ?>
                                <div class="sp-activity-item">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="sp-activity-dot"></span>
                                        <div>
                                            <div class="fw-semibold" style="font-size: 0.86rem; color: var(--text-primary);"><?= e($log['action']) ?></div>
                                            <small class="text-secondary d-block"><?= e($log['details']) ?></small>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="text-muted small d-block"><?= date('M d, Y', strtotime($log['created_at'])) ?></span>
                                        <span class="text-muted font-monospace" style="font-size: 0.7rem;"><?= e($log['ip_address']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clock-history fs-3 mb-2 d-block"></i>
                            No activity logged yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
<div class="container-fluid px-0">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Profile Settings</li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Left Column: User details, Avatar, Passwords -->
        <div class="col-12 col-lg-6">
            <!-- Details Update Card -->
            <div class="glass-card p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-circle text-primary me-2"></i>Personal Profile</h5>
                
                <form action="<?= BASE_URL ?>/profile.php" method="POST" enctype="multipart/form-data" class="mt-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="update_profile">
                    
                    <div class="text-center mb-4">
                        <?php if ($user['profile_picture'] && file_exists(__DIR__ . '/uploads/profiles/' . $user['profile_picture'])): ?>
                            <img src="<?= BASE_URL ?>/uploads/profiles/<?= e($user['profile_picture']) ?>" alt="Avatar" class="profile-avatar-lg mb-3">
                        <?php else: ?>
                            <div class="profile-avatar-lg bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fw-bold" style="font-size: 3rem;">
                                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div>
                            <span class="badge bg-secondary badge-custom text-uppercase mb-2"><?= e($user['role']) ?> Account</span>
                            <p class="text-muted small">Registered email: <?= e($user['email']) ?></p>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold text-secondary">Full Name</label>
                        <input type="text" class="form-control form-control-custom" id="name" name="name" required value="<?= e($user['name']) ?>">
                    </div>
                    
                    <div class="mb-4">
                        <label for="profile_pic" class="form-label small fw-semibold text-secondary">Upload Profile Photo</label>
                        <input type="file" class="form-control form-control-custom" id="profile_pic" name="profile_pic" accept="image/*">
                        <div class="form-text text-muted small" style="font-size: 0.75rem;">Allowed: JPG, PNG, GIF, WEBP. Max size: 2MB.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-custom w-100 py-2"><i class="bi bi-save me-1"></i>Save Changes</button>
                </form>
            </div>

            <!-- Password Card -->
            <div class="glass-card p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-shield-lock text-primary me-2"></i>Security & Password</h5>
                
                <form action="<?= BASE_URL ?>/profile.php" method="POST" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action_type" value="change_password">
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold text-secondary">Current Password</label>
                        <input type="password" class="form-control form-control-custom" id="current_password" name="current_password" required placeholder="••••••••">
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold text-secondary">New Password</label>
                        <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" required placeholder="Minimum 6 characters">
                    </div>
                    
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm New Password</label>
                        <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                    </div>
                    
                    <button type="submit" class="btn btn-outline-danger rounded-3 w-100 py-2"><i class="bi bi-key-fill me-1"></i>Update Password</button>
                </form>
            </div>
        </div>

        <!-- Right Column: User Activity Audit Trails -->
        <div class="col-12 col-lg-6">
            <div class="glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-journal-text text-primary me-2"></i>My Session History</h5>
                <p class="text-secondary small mb-4">Review recent logins and updates executed on your account details.</p>
                
                <div class="list-group list-group-flush" style="font-size: 0.85rem;">
                    <?php if (count($myLogs) > 0): ?>
                        <?php foreach ($myLogs as $log): ?>
                            <div class="list-group-item px-0 py-3 border-0 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="fw-semibold text-dark d-block"><?= e($log['action']) ?></span>
                                    <small class="text-secondary"><?= e($log['details']) ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block"><?= date('M d, Y', strtotime($log['created_at'])) ?></span>
                                    <span class="text-muted font-monospace" style="font-size: 0.7rem;"><?= e($log['ip_address']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-clock-history fs-3 mb-2 d-block"></i>
                            No activity logged yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

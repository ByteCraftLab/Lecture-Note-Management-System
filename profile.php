<?php
// profile.php — Account Profile & Settings (Admin, Lecturer, Student)

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Safe for all authenticated roles
require_role(['admin', 'lecturer', 'student']);

$pageTitle = "My Profile - EduNotes Portal";
$extraCss  = ['assets/css/profile.css', 'assets/css/lecturer-profile.css'];
$userId    = (int) $_SESSION['user_id'];

$fieldErrors = [
    'personal' => [],
    'address'  => [],
    'avatar'   => [],
    'password' => [],
];
$formValues = [
    'personal' => [],
    'address'  => [],
];
$activeEditSection = '';

/**
 * Validate personal information inputs.
 * Returns array of field => error message.
 */
function validate_personal_info_input(array $input, PDO $pdo, int $userId): array
{
    $errors = [];

    $firstName = trim((string) ($input['first_name'] ?? ''));
    $lastName  = trim((string) ($input['last_name'] ?? ''));
    $email     = trim((string) ($input['email'] ?? ''));
    $phone     = trim((string) ($input['phone'] ?? ''));
    $dob       = trim((string) ($input['date_of_birth'] ?? ''));

    // First Name
    if ($firstName === '') {
        $errors['first_name'] = 'First name is required.';
    } elseif (mb_strlen($firstName) > 60) {
        $errors['first_name'] = 'First name must be 60 characters or fewer.';
    } elseif (!preg_match("/^[\p{L}\p{M}\s'.-]+$/u", $firstName)) {
        $errors['first_name'] = 'First name contains invalid characters.';
    }

    // Last Name
    if ($lastName === '') {
        $errors['last_name'] = 'Last name is required.';
    } elseif (mb_strlen($lastName) > 60) {
        $errors['last_name'] = 'Last name must be 60 characters or fewer.';
    } elseif (!preg_match("/^[\p{L}\p{M}\s'.-]+$/u", $lastName)) {
        $errors['last_name'] = 'Last name contains invalid characters.';
    }

    // Email Address
    if ($email === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Email address must be 150 characters or fewer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :uid LIMIT 1");
        $dupStmt->execute([':email' => $email, ':uid' => $userId]);
        if ($dupStmt->fetchColumn()) {
            $errors['email'] = 'This email address is already registered to another account.';
        }
    }

    // Phone Number (optional)
    if ($phone !== '') {
        $digitsOnly = preg_replace('/\D+/', '', $phone);
        if (mb_strlen($phone) > 30 || !preg_match('/^\+?[\d\s().-]{7,25}$/', $phone) || strlen($digitsOnly) < 7 || strlen($digitsOnly) > 15) {
            $errors['phone'] = 'Enter a valid phone number (7–15 digits, e.g. +1 555 234 5678).';
        }
    }

    // Date of Birth (optional)
    if ($dob !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $dob);
        $validFormat = $dt && $dt->format('Y-m-d') === $dob;
        if (!$validFormat) {
            $errors['date_of_birth'] = 'Date of birth must be a valid date (YYYY-MM-DD).';
        } else {
            $today = new DateTime('today');
            $minDate = new DateTime('1900-01-01');
            if ($dt > $today) {
                $errors['date_of_birth'] = 'Date of birth cannot be in the future.';
            } elseif ($dt < $minDate) {
                $errors['date_of_birth'] = 'Date of birth must be on or after 1900-01-01.';
            }
        }
    }

    return $errors;
}

/**
 * Validate address & department inputs.
 * Returns array of field => error message.
 */
function validate_address_input(array $input): array
{
    $errors = [];

    $country    = trim((string) ($input['country'] ?? ''));
    $city       = trim((string) ($input['city'] ?? ''));
    $postalCode = trim((string) ($input['postal_code'] ?? ''));
    $department = trim((string) ($input['department'] ?? ''));
    $bio        = trim((string) ($input['bio'] ?? ''));

    if ($country !== '') {
        if (mb_strlen($country) > 100) {
            $errors['country'] = 'Country must be 100 characters or fewer.';
        } elseif (!preg_match("/^[\p{L}\p{M}\s'.\-(),&]+$/u", $country)) {
            $errors['country'] = 'Country contains invalid characters.';
        }
    }

    if ($city !== '') {
        if (mb_strlen($city) > 100) {
            $errors['city'] = 'City must be 100 characters or fewer.';
        } elseif (!preg_match("/^[\p{L}\p{M}\s'.\-(),]+$/u", $city)) {
            $errors['city'] = 'City contains invalid characters.';
        }
    }

    if ($postalCode !== '') {
        if (mb_strlen($postalCode) > 30 || !preg_match('/^[A-Za-z0-9\s\-]{2,30}$/', $postalCode)) {
            $errors['postal_code'] = 'Postal code must be 2–30 letters, numbers, spaces, or hyphens.';
        }
    }

    if ($department !== '' && mb_strlen($department) > 120) {
        $errors['department'] = 'Department must be 120 characters or fewer.';
    }

    if ($bio !== '' && mb_strlen($bio) > 500) {
        $errors['bio'] = 'Bio must be 500 characters or fewer.';
    }

    return $errors;
}

/**
 * Map an existing activity-log action to a consistent outline icon.
 */
function lecturer_activity_icon(string $action): string
{
    $action = strtolower($action);
    if (strpos($action, 'login') !== false || strpos($action, 'logout') !== false || strpos($action, 'timeout') !== false) {
        return 'bi-box-arrow-in-right';
    }
    if (strpos($action, 'photo') !== false) {
        return 'bi-image';
    }
    if (strpos($action, 'password') !== false) {
        return 'bi-shield-lock';
    }
    if (strpos($action, 'note') !== false) {
        return 'bi-file-earmark-pdf';
    }
    if (strpos($action, 'course') !== false) {
        return 'bi-journal-bookmark';
    }
    return 'bi-pencil-square';
}

// Handle POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF verification failed. Action rejected.');
        header("Location: " . BASE_URL . "/profile.php");
        exit;
    }

    $actionType = $_POST['action_type'] ?? '';

    // 1. Update Personal Information
    if ($actionType === 'update_personal_info') {
        $submitted = [
            'first_name'    => trim((string) ($_POST['first_name'] ?? '')),
            'last_name'     => trim((string) ($_POST['last_name'] ?? '')),
            'email'         => trim((string) ($_POST['email'] ?? '')),
            'phone'         => trim((string) ($_POST['phone'] ?? '')),
            'date_of_birth' => trim((string) ($_POST['date_of_birth'] ?? '')),
        ];

        $errors = validate_personal_info_input($submitted, $pdo, $userId);

        if (empty($errors)) {
            try {
                $fullName = trim($submitted['first_name'] . ' ' . $submitted['last_name']);
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET first_name = :first_name,
                        last_name = :last_name,
                        name = :full_name,
                        email = :email,
                        phone = :phone,
                        date_of_birth = :dob
                    WHERE id = :uid
                ");
                $stmt->execute([
                    ':first_name' => $submitted['first_name'],
                    ':last_name'  => $submitted['last_name'],
                    ':full_name'  => $fullName,
                    ':email'      => $submitted['email'],
                    ':phone'      => $submitted['phone'] !== '' ? $submitted['phone'] : null,
                    ':dob'        => $submitted['date_of_birth'] !== '' ? $submitted['date_of_birth'] : null,
                    ':uid'        => $userId,
                ]);

                $_SESSION['user_name']  = $fullName;
                $_SESSION['user_email'] = $submitted['email'];

                log_activity($pdo, $userId, 'Update Profile', 'Updated personal information.');
                set_flash_message('success', 'Personal information updated successfully.');
                header("Location: " . BASE_URL . "/profile.php");
                exit;
            } catch (PDOException $e) {
                $fieldErrors['personal']['_form'] = 'Database error while saving personal information.';
                $formValues['personal'] = $submitted;
                $activeEditSection = 'personal';
            }
        } else {
            $fieldErrors['personal'] = $errors;
            $formValues['personal']  = $submitted;
            $activeEditSection       = 'personal';
            set_flash_message('danger', 'Please correct the highlighted errors in Personal Information.');
        }
    }

    // 2. Update Address & Department
    elseif ($actionType === 'update_address') {
        $submitted = [
            'country'     => trim((string) ($_POST['country'] ?? '')),
            'city'        => trim((string) ($_POST['city'] ?? '')),
            'postal_code' => trim((string) ($_POST['postal_code'] ?? '')),
            'department'  => trim((string) ($_POST['department'] ?? '')),
            'bio'         => trim((string) ($_POST['bio'] ?? '')),
        ];

        $errors = validate_address_input($submitted);

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET country = :country,
                        city = :city,
                        postal_code = :postal_code,
                        department = :department,
                        bio = :bio
                    WHERE id = :uid
                ");
                $stmt->execute([
                    ':country'     => $submitted['country'] !== '' ? $submitted['country'] : null,
                    ':city'        => $submitted['city'] !== '' ? $submitted['city'] : null,
                    ':postal_code' => $submitted['postal_code'] !== '' ? $submitted['postal_code'] : null,
                    ':department'  => $submitted['department'] !== '' ? $submitted['department'] : null,
                    ':bio'         => $submitted['bio'] !== '' ? $submitted['bio'] : null,
                    ':uid'         => $userId,
                ]);

                log_activity($pdo, $userId, 'Update Address', 'Updated address and department details.');
                set_flash_message('success', 'Address & department details updated successfully.');
                header("Location: " . BASE_URL . "/profile.php");
                exit;
            } catch (PDOException $e) {
                $fieldErrors['address']['_form'] = 'Database error while saving address details.';
                $formValues['address'] = $submitted;
                $activeEditSection = 'address';
            }
        } else {
            $fieldErrors['address'] = $errors;
            $formValues['address']  = $submitted;
            $activeEditSection      = 'address';
            set_flash_message('danger', 'Please correct the highlighted errors in Address & Department.');
        }
    }

    // 3. Update Profile Photo
    elseif ($actionType === 'update_avatar') {
        $uploadError = '';
        if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] === UPLOAD_ERR_NO_FILE) {
            $uploadError = 'Please select an image file to upload.';
        } else {
            $newFileName = handle_profile_pic_upload($_FILES['profile_pic'], $uploadError);
            if ($newFileName) {
                try {
                    // Remove old profile picture if present
                    $oldStmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = :uid");
                    $oldStmt->execute([':uid' => $userId]);
                    $oldPic = $oldStmt->fetchColumn();

                    $updStmt = $pdo->prepare("UPDATE users SET profile_picture = :pic WHERE id = :uid");
                    $updStmt->execute([':pic' => $newFileName, ':uid' => $userId]);

                    if ($oldPic) {
                        $oldPath = __DIR__ . '/uploads/profiles/' . $oldPic;
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }

                    log_activity($pdo, $userId, 'Update Profile Photo', 'Updated account profile photo.');
                    set_flash_message('success', 'Profile photo updated successfully.');
                    header("Location: " . BASE_URL . "/profile.php");
                    exit;
                } catch (PDOException $e) {
                    $uploadError = 'Database error while saving profile photo.';
                }
            }
        }

        if ($uploadError !== '') {
            $fieldErrors['avatar']['profile_pic'] = $uploadError;
            set_flash_message('danger', $uploadError);
        }
    }

    // 4. Change Password
    elseif ($actionType === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPassword === '') {
            $fieldErrors['password']['current_password'] = 'Current password is required.';
        }
        if ($newPassword === '') {
            $fieldErrors['password']['new_password'] = 'New password is required.';
        } elseif (strlen($newPassword) < 8) {
            $fieldErrors['password']['new_password'] = 'New password must be at least 8 characters long.';
        }
        if ($confirmPassword === '') {
            $fieldErrors['password']['confirm_password'] = 'Please confirm your new password.';
        } elseif ($newPassword !== $confirmPassword) {
            $fieldErrors['password']['confirm_password'] = 'New passwords do not match.';
        }

        if (empty($fieldErrors['password'])) {
            $checkStmt = $pdo->prepare("SELECT password FROM users WHERE id = :uid");
            $checkStmt->execute([':uid' => $userId]);
            $hash = $checkStmt->fetchColumn();

            if (!$hash || !password_verify($currentPassword, $hash)) {
                $fieldErrors['password']['current_password'] = 'Incorrect current password. Verification failed.';
            } elseif (password_verify($newPassword, $hash)) {
                $fieldErrors['password']['new_password'] = 'New password must be different from your current password.';
            } else {
                try {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare("UPDATE users SET password = :pw WHERE id = :uid");
                    $updateStmt->execute([':pw' => $newHash, ':uid' => $userId]);

                    log_activity($pdo, $userId, 'Change Password', 'Changed account password.');
                    set_flash_message('success', 'Password updated successfully.');
                    header("Location: " . BASE_URL . "/profile.php");
                    exit;
                } catch (PDOException $e) {
                    $fieldErrors['password']['_form'] = 'Failed to update password in database.';
                }
            }
        }

        if (!empty($fieldErrors['password'])) {
            set_flash_message('danger', 'Password could not be updated. Please check the errors below.');
        }
    }
    // 5. Legacy Student Profile Update (preserves PR #12 student profile form)
    elseif ($actionType === 'update_profile') {
        $fullName = trim((string) ($_POST['name'] ?? ''));
        $uploadError = '';
        if ($fullName === '') {
            set_flash_message('danger', 'Name cannot be empty.');
        } else {
            try {
                $newFileName = null;
                if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $newFileName = handle_profile_pic_upload($_FILES['profile_pic'], $uploadError);
                }
                if ($uploadError !== '') {
                    set_flash_message('danger', $uploadError);
                } else {
                    $parts = preg_split('/\s+/', $fullName, 2);
                    $fName = $parts[0] ?? $fullName;
                    $lName = $parts[1] ?? '';
                    if ($newFileName) {
                        $oldStmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = :uid");
                        $oldStmt->execute([':uid' => $userId]);
                        $oldPic = $oldStmt->fetchColumn();
                        $upd = $pdo->prepare("UPDATE users SET name = :name, first_name = :fn, last_name = :ln, profile_picture = :pic WHERE id = :uid");
                        $upd->execute([':name' => $fullName, ':fn' => $fName, ':ln' => $lName, ':pic' => $newFileName, ':uid' => $userId]);
                        if ($oldPic && is_file(__DIR__ . '/uploads/profiles/' . $oldPic)) {
                            @unlink(__DIR__ . '/uploads/profiles/' . $oldPic);
                        }
                    } else {
                        $upd = $pdo->prepare("UPDATE users SET name = :name, first_name = :fn, last_name = :ln WHERE id = :uid");
                        $upd->execute([':name' => $fullName, ':fn' => $fName, ':ln' => $lName, ':uid' => $userId]);
                    }
                    $_SESSION['user_name'] = $fullName;
                    log_activity($pdo, $userId, 'Update Profile', 'Updated personal profile details.');
                    set_flash_message('success', 'Profile details updated successfully.');
                    header("Location: " . BASE_URL . "/profile.php");
                    exit;
                }
            } catch (PDOException $e) {
                set_flash_message('danger', 'Database error. Failed to save profile details.');
            }
        }
    }
}

// Fetch fresh user details
$profileStmt = $pdo->prepare("SELECT * FROM users WHERE id = :uid");
$profileStmt->execute([':uid' => $userId]);
$user = $profileStmt->fetch();

// Derive first_name and last_name cleanly if not yet stored
$derivedFirst = trim((string) ($user['first_name'] ?? ''));
$derivedLast  = trim((string) ($user['last_name'] ?? ''));
if ($derivedFirst === '' && $derivedLast === '' && !empty($user['name'])) {
    $nameParts    = preg_split('/\s+/', trim((string) $user['name']), 2);
    $derivedFirst = $nameParts[0] ?? '';
    $derivedLast  = $nameParts[1] ?? '';
}

$displayName = trim($derivedFirst . ' ' . $derivedLast) ?: ($user['name'] ?? 'User');

// Friendly role label
$roleLabels = [
    'admin'    => 'Administrator',
    'lecturer' => 'Lecturer',
    'student'  => 'Student',
];
$roleDisplay = $roleLabels[$user['role'] ?? ''] ?? ucfirst((string) ($user['role'] ?? 'User'));

// Location / Department subtitle for Summary Card
$locationParts = array_filter([
    trim((string) ($user['city'] ?? '')),
    trim((string) ($user['country'] ?? '')),
]);
$locationText   = implode(', ', $locationParts);
$departmentText = trim((string) ($user['department'] ?? ''));
if ($locationText !== '' && $departmentText !== '') {
    $summarySubtitle = $locationText . ' · ' . $departmentText;
} elseif ($locationText !== '') {
    $summarySubtitle = $locationText;
} elseif ($departmentText !== '') {
    $summarySubtitle = $departmentText;
} else {
    $summarySubtitle = 'Location not set';
}

// Format DOB for view display
$dobRaw       = (string) ($user['date_of_birth'] ?? '');
$dobFormatted = '';
if ($dobRaw !== '') {
    $dobObj = DateTime::createFromFormat('Y-m-d', $dobRaw);
    if ($dobObj) {
        $dobFormatted = $dobObj->format('d-m-Y');
    }
}

// Prepare form values (prefer submitted values on validation error, else DB values)
$personalForm = [
    'first_name'    => $formValues['personal']['first_name']    ?? $derivedFirst,
    'last_name'     => $formValues['personal']['last_name']     ?? $derivedLast,
    'email'         => $formValues['personal']['email']         ?? ($user['email'] ?? ''),
    'phone'         => $formValues['personal']['phone']         ?? ($user['phone'] ?? ''),
    'date_of_birth' => $formValues['personal']['date_of_birth'] ?? $dobRaw,
];

$addressForm = [
    'country'     => $formValues['address']['country']     ?? ($user['country'] ?? ''),
    'city'        => $formValues['address']['city']        ?? ($user['city'] ?? ''),
    'postal_code' => $formValues['address']['postal_code'] ?? ($user['postal_code'] ?? ''),
    'department'  => $formValues['address']['department']  ?? ($user['department'] ?? ''),
    'bio'         => $formValues['address']['bio']         ?? ($user['bio'] ?? ''),
];

// Avatar path check
$hasAvatar = !empty($user['profile_picture']) && is_file(__DIR__ . '/uploads/profiles/' . $user['profile_picture']);
$avatarUrl = $hasAvatar ? (BASE_URL . '/uploads/profiles/' . $user['profile_picture']) : '';
$initials  = strtoupper(mb_substr($derivedFirst !== '' ? $derivedFirst : $displayName, 0, 1) . ($derivedLast !== '' ? mb_substr($derivedLast, 0, 1) : ''));

// Fetch recent account activity logs
$logsStmt = $pdo->prepare("
    SELECT id, action, details, ip_address, created_at
    FROM activity_logs
    WHERE user_id = :uid
    ORDER BY created_at DESC
    LIMIT 10
");
$logsStmt->execute([':uid' => $userId]);
$myLogs = $logsStmt->fetchAll();

// Lecturer-only metadata for the redesigned lecturer profile view.
// Everything below is read from the existing tables — no static/demo data.
$isLecturerProfile = (($_SESSION['user_role'] ?? '') === 'lecturer') && (($user['role'] ?? '') === 'lecturer');
$lecturerCourses   = [];
$lecturerNotesCount = 0;
$lecturerActiveDays = 0;

if ($isLecturerProfile) {
    $lcStmt = $pdo->prepare("
        SELECT c.id, c.course_code, c.course_name,
               (SELECT COUNT(*) FROM lecture_notes n
                 WHERE n.course_id = c.id AND n.lecturer_id = :note_uid) AS notes_count
        FROM lecturer_courses lc
        JOIN courses c ON lc.course_id = c.id
        WHERE lc.lecturer_id = :uid
        ORDER BY c.course_code ASC
    ");
    $lcStmt->execute([':uid' => $userId, ':note_uid' => $userId]);
    $lecturerCourses = $lcStmt->fetchAll();

    $lnStmt = $pdo->prepare("SELECT COUNT(*) FROM lecture_notes WHERE lecturer_id = :uid");
    $lnStmt->execute([':uid' => $userId]);
    $lecturerNotesCount = (int) $lnStmt->fetchColumn();

    $laStmt = $pdo->prepare("SELECT COUNT(DISTINCT DATE(created_at)) FROM activity_logs WHERE user_id = :uid");
    $laStmt->execute([':uid' => $userId]);
    $lecturerActiveDays = (int) $laStmt->fetchColumn();
}

$lecturerStaffId = 'LEC-' . str_pad((string) (int) $userId, 4, '0', STR_PAD_LEFT);
$memberSinceFull = !empty($user['created_at']) ? date('M d, Y', strtotime((string) $user['created_at'])) : 'N/A';

// Selected tab (deep-linkable and safe from validation redirects)
$validTabs = ['overview', 'courses', 'edit', 'activity'];
$requestedTab = strtolower((string) ($_GET['tab'] ?? ''));
$activeTab = in_array($requestedTab, $validTabs, true) ? $requestedTab : 'overview';
if ($activeEditSection !== '') {
    $activeTab = 'edit';
}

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

// Dashboard back link based on role
$dashboardPath = match ($user['role'] ?? '') {
    'admin'    => BASE_URL . '/admin/dashboard.php',
    'lecturer' => BASE_URL . '/lecturer/dashboard.php',
    'student'  => BASE_URL . '/student/dashboard.php',
    default    => BASE_URL . '/index.php',
};

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($isLecturerProfile): ?>
<?php
    $courseCount   = count($lecturerCourses);
    $courseSummary = $courseCount > 0
        ? implode(', ', array_column($lecturerCourses, 'course_code'))
        : 'No courses assigned';
?>
<div class="lecturer-profile" id="lecturerProfile" data-active-tab="<?= e($activeTab) ?>">

    <!-- Page heading + member-since information -->
    <div class="lp-page-head">
        <nav aria-label="breadcrumb" class="lp-breadcrumb">
            <a href="<?= e(BASE_URL) ?>/lecturer/dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span>My Profile</span>
        </nav>
        <div class="lp-head-row">
            <div>
                <p class="lp-eyebrow">Faculty Workspace</p>
                <h1 class="lp-page-title">My Profile</h1>
            </div>
            <div class="lp-member-since">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <span>Member since <?= e($memberSinceFull) ?></span>
            </div>
        </div>
    </div>

    <!-- Profile header: banner + overlapping avatar -->
    <section class="lp-card lp-profile-card" aria-label="Lecturer profile summary">
        <div class="lp-banner">
            <span class="lp-banner-label"><i class="bi bi-mortarboard" aria-hidden="true"></i> Faculty Profile</span>
            <span class="lp-banner-code"><?= e($lecturerStaffId) ?></span>
        </div>
        <div class="lp-profile-body">
            <div class="lp-avatar-wrap">
                <?php if ($hasAvatar): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="<?= e($displayName) ?>" class="lp-avatar-img">
                <?php else: ?>
                    <div class="lp-avatar-initials"><?= e($initials) ?></div>
                <?php endif; ?>
            </div>

            <div class="lp-profile-identity">
                <h2><?= e($displayName) ?></h2>
                <span class="lp-role-badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i><?= e($roleDisplay) ?></span>
                <div class="lp-profile-meta">
                    <span><i class="bi bi-envelope" aria-hidden="true"></i><?= e($user['email'] ?? '') ?></span>
                    <span><i class="bi bi-journal-bookmark" aria-hidden="true"></i><?= $courseCount ?> Assigned Course<?= $courseCount === 1 ? '' : 's' ?></span>
                </div>
            </div>

            <button type="button" class="lp-btn-orange lp-edit-profile" data-lp-tab="edit">
                <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Profile
            </button>
        </div>
    </section>

    <!-- Profile navigation tabs -->
    <div class="lp-tabs" role="tablist" aria-label="Profile sections">
        <button type="button" role="tab" class="lp-tab-btn" data-lp-tab="overview" aria-selected="false"><i class="bi bi-grid-1x2" aria-hidden="true"></i> Overview</button>
        <button type="button" role="tab" class="lp-tab-btn" data-lp-tab="courses" aria-selected="false"><i class="bi bi-journal-bookmark" aria-hidden="true"></i> Courses</button>
        <button type="button" role="tab" class="lp-tab-btn" data-lp-tab="edit" aria-selected="false"><i class="bi bi-person-gear" aria-hidden="true"></i> Edit Account</button>
        <button type="button" role="tab" class="lp-tab-btn" data-lp-tab="activity" aria-selected="false"><i class="bi bi-clock-history" aria-hidden="true"></i> Activity Log</button>
    </div>

    <!-- ==================== OVERVIEW ==================== -->
    <section class="lp-tab-panel" id="lp-tab-overview" role="tabpanel" aria-label="Overview">
        <div class="lp-grid">

            <div class="lp-column">
                <!-- Academic & Personal Details -->
                <section class="lp-card lp-section-card">
                    <div class="lp-section-head">
                        <h3 class="lp-section-title"><i class="bi bi-person-vcard" aria-hidden="true"></i> Academic &amp; Personal Details</h3>
                    </div>
                    <div class="lp-info-grid">
                        <div class="lp-info-tile">
                            <span class="lp-info-icon"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                            <span class="lp-info-label">Staff ID</span>
                            <span class="lp-info-value lp-mono"><?= e($lecturerStaffId) ?></span>
                        </div>
                        <div class="lp-info-tile">
                            <span class="lp-info-icon"><i class="bi bi-building" aria-hidden="true"></i></span>
                            <span class="lp-info-label">Department</span>
                            <span class="lp-info-value"><?= !empty($user['department']) ? e($user['department']) : 'Not set' ?></span>
                        </div>
                        <div class="lp-info-tile">
                            <span class="lp-info-icon"><i class="bi bi-mortarboard" aria-hidden="true"></i></span>
                            <span class="lp-info-label">Academic Rank</span>
                            <span class="lp-info-value"><?= e($roleDisplay) ?></span>
                        </div>
                        <div class="lp-info-tile">
                            <span class="lp-info-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                            <span class="lp-info-label">Account Created</span>
                            <span class="lp-info-value"><?= e($memberSinceFull) ?></span>
                        </div>
                        <div class="lp-info-tile lp-info-wide">
                            <span class="lp-info-icon"><i class="bi bi-journal-bookmark" aria-hidden="true"></i></span>
                            <span class="lp-info-label">Assigned Courses</span>
                            <span class="lp-info-value"><?= e($courseSummary) ?></span>
                        </div>
                    </div>
                </section>

                <!-- Academic Statistics -->
                <section class="lp-card lp-section-card">
                    <div class="lp-section-head">
                        <h3 class="lp-section-title"><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Academic Statistics</h3>
                        <span class="lp-section-note">Live from your account</span>
                    </div>
                    <div class="lp-stat-grid">
                        <div class="lp-stat-box">
                            <span class="lp-stat-icon is-green"><i class="bi bi-journal-bookmark" aria-hidden="true"></i></span>
                            <span class="lp-stat-value"><?= $courseCount ?></span>
                            <span class="lp-stat-label">Total Assigned Courses</span>
                        </div>
                        <div class="lp-stat-box">
                            <span class="lp-stat-icon is-orange"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></span>
                            <span class="lp-stat-value"><?= $lecturerNotesCount ?></span>
                            <span class="lp-stat-label">Lecture Notes Uploaded</span>
                        </div>
                        <div class="lp-stat-box">
                            <span class="lp-stat-icon is-neutral"><i class="bi bi-calendar2-check" aria-hidden="true"></i></span>
                            <span class="lp-stat-value"><?= $lecturerActiveDays ?></span>
                            <span class="lp-stat-label">Active Days</span>
                        </div>
                    </div>
                </section>
            </div>

            <div class="lp-column">
                <!-- Quick Photo Upload -->
                <section class="lp-card lp-section-card">
                    <div class="lp-section-head">
                        <h3 class="lp-section-title"><i class="bi bi-image" aria-hidden="true"></i> Quick Photo Upload</h3>
                    </div>
                    <form action="<?= e(BASE_URL) ?>/profile.php" method="POST" enctype="multipart/form-data" id="lpPhotoForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_type" value="update_avatar">
                        <label class="lp-dropzone" id="lpDropzone" for="lpPhotoInput">
                            <span class="lp-drop-icon"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i></span>
                            <span class="lp-drop-title">Drag &amp; drop your photo here or <span class="lp-browse">Browse files</span></span>
                            <span class="lp-drop-hint">JPG, PNG, GIF or WEBP &middot; Maximum 2MB</span>
                            <input type="file" id="lpPhotoInput" name="profile_pic" accept="image/jpeg,image/png,image/gif,image/webp" class="visually-hidden">
                        </label>
                        <div class="lp-file-preview" id="lpFilePreview" hidden>
                            <img src="" alt="Selected profile photo preview" id="lpPreviewImage">
                            <div class="lp-file-meta">
                                <span id="lpFileName"></span>
                                <button type="button" class="lp-clear-file" id="lpClearFile" aria-label="Remove selected photo"><i class="bi bi-x" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <?php if (!empty($fieldErrors['avatar']['profile_pic'])): ?>
                            <div class="lp-inline-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= e($fieldErrors['avatar']['profile_pic']) ?></div>
                        <?php endif; ?>
                        <div class="lp-inline-error d-none" id="lpClientPhotoError"></div>
                        <button type="submit" class="lp-btn-forest lp-upload-btn" id="lpUploadBtn" disabled>
                            <i class="bi bi-upload" aria-hidden="true"></i> Upload Photo
                        </button>
                    </form>
                </section>

                <!-- Recent Activity -->
                <section class="lp-card lp-section-card">
                    <div class="lp-section-head">
                        <h3 class="lp-section-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Recent Activity</h3>
                        <button type="button" class="lp-text-link" data-lp-tab="activity">View all</button>
                    </div>
                    <?php if (count($myLogs) > 0): ?>
                        <div class="lp-timeline">
                            <?php foreach (array_slice($myLogs, 0, 5) as $log): ?>
                                <div class="lp-timeline-item">
                                    <span class="lp-timeline-icon"><i class="bi <?= e(lecturer_activity_icon($log['action'])) ?>" aria-hidden="true"></i></span>
                                    <div class="lp-timeline-content">
                                        <div class="lp-timeline-top">
                                            <span class="lp-timeline-action"><?= e($log['action']) ?></span>
                                            <time><?= e(date('M d, H:i', strtotime((string) $log['created_at']))) ?></time>
                                        </div>
                                        <p><?= e($log['details']) ?></p>
                                        <span class="lp-timeline-device"><i class="bi bi-laptop" aria-hidden="true"></i> Web Portal &middot; <?= e($log['ip_address']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="lp-empty"><i class="bi bi-clock-history" aria-hidden="true"></i><span>No activity recorded yet.</span></div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </section>

    <!-- ==================== COURSES ==================== -->
    <section class="lp-tab-panel" id="lp-tab-courses" role="tabpanel" aria-label="Courses" hidden>
        <div class="lp-card lp-section-card">
            <div class="lp-section-head">
                <h3 class="lp-section-title"><i class="bi bi-journal-bookmark" aria-hidden="true"></i> Assigned Courses</h3>
                <span class="lp-section-note"><?= $courseCount ?> course<?= $courseCount === 1 ? '' : 's' ?></span>
            </div>
            <?php if ($courseCount > 0): ?>
                <div class="lp-course-list">
                    <?php foreach ($lecturerCourses as $course): ?>
                        <div class="lp-course-item">
                            <span class="lp-course-icon"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
                            <div class="lp-course-info">
                                <span class="lp-course-code"><?= e($course['course_code']) ?></span>
                                <span class="lp-course-name"><?= e($course['course_name']) ?></span>
                            </div>
                            <span class="lp-course-count"><?= (int) $course['notes_count'] ?> note<?= (int) $course['notes_count'] === 1 ? '' : 's' ?></span>
                            <a class="lp-btn-outline" href="<?= e(BASE_URL) ?>/lecturer/notes.php?course_id=<?= (int) $course['id'] ?>">
                                <i class="bi bi-folder2-open" aria-hidden="true"></i> Manage Notes
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="lp-empty"><i class="bi bi-journal-x" aria-hidden="true"></i><span>You are not assigned to any courses yet.</span></div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ==================== EDIT ACCOUNT (existing forms, reused) ==================== -->
    <section class="lp-tab-panel lp-edit-panel" id="lp-tab-edit" role="tabpanel" aria-label="Edit Account" hidden>
        <div class="lp-stack">
            <?php require __DIR__ . '/includes/profile_account_forms.php'; ?>
        </div>
    </section>

    <!-- ==================== ACTIVITY LOG ==================== -->
    <section class="lp-tab-panel" id="lp-tab-activity" role="tabpanel" aria-label="Activity Log" hidden>
        <div class="lp-card lp-section-card">
            <div class="lp-section-head">
                <h3 class="lp-section-title"><i class="bi bi-clock-history" aria-hidden="true"></i> Activity Log</h3>
                <span class="lp-section-note"><?= count($myLogs) ?> recent events</span>
            </div>
            <?php if (count($myLogs) > 0): ?>
                <div class="lp-timeline lp-timeline-full">
                    <?php foreach ($myLogs as $log): ?>
                        <div class="lp-timeline-item">
                            <span class="lp-timeline-icon"><i class="bi <?= e(lecturer_activity_icon($log['action'])) ?>" aria-hidden="true"></i></span>
                            <div class="lp-timeline-content">
                                <div class="lp-timeline-top">
                                    <span class="lp-timeline-action"><?= e($log['action']) ?></span>
                                    <time><?= e(date('M d, Y · H:i', strtotime((string) $log['created_at']))) ?></time>
                                </div>
                                <p><?= e($log['details']) ?></p>
                                <span class="lp-timeline-device"><i class="bi bi-laptop" aria-hidden="true"></i> Web Portal &middot; <?= e($log['ip_address']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="lp-empty"><i class="bi bi-clock-history" aria-hidden="true"></i><span>No activity recorded yet.</span></div>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php elseif ($isStudentProfile): ?>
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
<div class="profile-page" id="profilePage">

    <!-- Page Heading -->
    <div class="pf-page-header">
        <h1 class="pf-page-title">My Profile</h1>
        <div class="pf-page-meta">
            <span><i class="bi bi-clock me-1" aria-hidden="true"></i>Member since <?= e(date('M Y', strtotime((string) ($user['created_at'] ?? 'now')))) ?></span>
        </div>
    </div>

    <!-- Card 1: Profile Summary Card -->
    <section class="pf-card pf-summary-card" id="summaryCard" data-search-keywords="profile photo avatar picture name role summary">
        <form action="<?= e(BASE_URL) ?>/profile.php" method="POST" enctype="multipart/form-data" id="avatarForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action_type" value="update_avatar">
            <input type="file" id="avatarFileInput" name="profile_pic" accept="image/jpeg,image/png,image/gif,image/webp" class="visually-hidden">

            <div class="pf-summary-row">
                <div class="pf-summary-identity">
                    <div class="pf-avatar-wrap">
                        <?php if ($hasAvatar): ?>
                            <img src="<?= e($avatarUrl) ?>" alt="<?= e($displayName) ?>" class="pf-avatar-img" id="avatarPreviewImg" data-original-src="<?= e($avatarUrl) ?>">
                        <?php else: ?>
                            <div class="pf-avatar-initials" id="avatarInitialsBox"><?= e($initials) ?></div>
                            <img src="" alt="<?= e($displayName) ?>" class="pf-avatar-img d-none" id="avatarPreviewImg" data-original-src="">
                        <?php endif; ?>

                        <button type="button" class="pf-avatar-cam-btn" id="avatarTriggerBtn" title="Change profile photo" aria-label="Change profile photo">
                            <i class="bi bi-camera-fill" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="pf-identity-text">
                        <h2><?= e($displayName) ?></h2>
                        <p class="pf-identity-role"><?= e($roleDisplay) ?></p>
                        <p class="pf-identity-location">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span><?= e($summarySubtitle) ?></span>
                        </p>
                    </div>
                </div>

                <div>
                    <button type="button" class="pf-btn-outline" id="changePhotoBtn">
                        <i class="bi bi-upload" aria-hidden="true"></i>
                        <span>Change Photo</span>
                    </button>
                </div>
            </div>

            <!-- Inline Avatar Preview & Save Bar -->
            <div class="pf-avatar-upload-bar" id="avatarUploadBar">
                <div class="pf-avatar-file-meta">
                    <i class="bi bi-image" aria-hidden="true"></i>
                    <span id="avatarFileLabel">No file selected</span>
                    <span class="pf-field-hint">(JPG, PNG, GIF, WEBP · Max 2MB)</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="pf-btn-outline" id="avatarCancelBtn">Cancel</button>
                    <button type="submit" class="pf-btn-forest" id="avatarSaveBtn">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        <span>Save Photo</span>
                    </button>
                </div>
            </div>

            <?php if (!empty($fieldErrors['avatar']['profile_pic'])): ?>
                <div class="pf-field-error mt-2">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span><?= e($fieldErrors['avatar']['profile_pic']) ?></span>
                </div>
            <?php endif; ?>
            <div class="pf-field-error mt-2 d-none" id="avatarClientError"></div>
        </form>
    </section>

        <?php require __DIR__ . '/includes/profile_account_forms.php'; ?>

        <!-- Right Card: Recent Account Activity -->
        <section class="pf-card" id="activityCard" data-search-keywords="recent account activity logs audit history login ip">
            <div class="pf-card-header">
                <h2 class="pf-card-title">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>Recent Account Activity</span>
                </h2>
                <span class="pf-activity-count"><?= count($myLogs) ?> recent</span>
            </div>

            <div class="pf-activity-list" id="activityList">
                <?php if (count($myLogs) > 0): ?>
                    <?php foreach ($myLogs as $log): ?>
                        <div class="pf-activity-item" data-activity-text="<?= e(strtolower(($log['action'] ?? '') . ' ' . ($log['details'] ?? '') . ' ' . ($log['ip_address'] ?? ''))) ?>">
                            <div class="pf-activity-main">
                                <span class="pf-activity-dot" aria-hidden="true"></span>
                                <div>
                                    <div class="pf-activity-action"><?= e($log['action']) ?></div>
                                    <div class="pf-activity-details"><?= e($log['details']) ?></div>
                                </div>
                            </div>
                            <div class="pf-activity-meta">
                                <span class="pf-activity-time"><?= e(date('M d, Y · H:i', strtotime((string) $log['created_at']))) ?></span>
                                <span class="pf-activity-ip"><?= e($log['ip_address']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="pf-empty-state">
                        <i class="bi bi-journal-check" aria-hidden="true"></i>
                        <p class="mb-0">No account activity recorded yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

</div>
<?php endif; ?>

<script>
(function () {
    'use strict';

    // 1. Toggle inline edit sections (Personal Info & Address)
    function bindSectionToggle(cardId, editBtnId, cancelBtnId, focusInputId) {
        var card = document.getElementById(cardId);
        var editBtn = document.getElementById(editBtnId);
        var cancelBtn = document.getElementById(cancelBtnId);
        if (!card || !editBtn || !cancelBtn) return;

        var setEditing = function (editing) {
            card.classList.toggle('is-editing', editing);
            editBtn.setAttribute('aria-expanded', editing ? 'true' : 'false');
            var labelSpan = editBtn.querySelector('span');
            if (labelSpan) {
                labelSpan.textContent = editing ? 'Editing' : 'Edit';
            }
            if (editing && focusInputId) {
                var el = document.getElementById(focusInputId);
                if (el) el.focus();
            }
        };

        editBtn.addEventListener('click', function () {
            setEditing(!card.classList.contains('is-editing'));
        });

        cancelBtn.addEventListener('click', function () {
            setEditing(false);
        });
    }

    bindSectionToggle('personalInfoCard', 'editPersonalBtn', 'cancelPersonalBtn', 'first_name');
    bindSectionToggle('addressCard', 'editAddressBtn', 'cancelAddressBtn', 'country');

    // 2. Avatar Picker & Instant Preview
    var avatarInput = document.getElementById('avatarFileInput');
    var avatarTrigger = document.getElementById('avatarTriggerBtn');
    var changePhotoBtn = document.getElementById('changePhotoBtn');
    var avatarUploadBar = document.getElementById('avatarUploadBar');
    var avatarFileLabel = document.getElementById('avatarFileLabel');
    var avatarCancelBtn = document.getElementById('avatarCancelBtn');
    var avatarPreviewImg = document.getElementById('avatarPreviewImg');
    var avatarInitialsBox = document.getElementById('avatarInitialsBox');
    var avatarClientError = document.getElementById('avatarClientError');

    var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var maxAvatarBytes = 2 * 1024 * 1024;

    function openAvatarPicker() {
        if (avatarInput) avatarInput.click();
    }

    if (avatarTrigger) avatarTrigger.addEventListener('click', openAvatarPicker);
    if (changePhotoBtn) changePhotoBtn.addEventListener('click', openAvatarPicker);

    function resetAvatarPreview() {
        if (avatarInput) avatarInput.value = '';
        if (avatarUploadBar) avatarUploadBar.classList.remove('is-visible');
        if (avatarClientError) {
            avatarClientError.textContent = '';
            avatarClientError.classList.add('d-none');
        }
        if (avatarPreviewImg) {
            var origSrc = avatarPreviewImg.getAttribute('data-original-src') || '';
            if (origSrc) {
                avatarPreviewImg.src = origSrc;
                avatarPreviewImg.classList.remove('d-none');
                if (avatarInitialsBox) avatarInitialsBox.classList.add('d-none');
            } else {
                avatarPreviewImg.src = '';
                avatarPreviewImg.classList.add('d-none');
                if (avatarInitialsBox) avatarInitialsBox.classList.remove('d-none');
            }
        }
    }

    if (avatarCancelBtn) {
        avatarCancelBtn.addEventListener('click', resetAvatarPreview);
    }

    if (avatarInput) {
        avatarInput.addEventListener('change', function () {
            var file = avatarInput.files && avatarInput.files[0];
            if (!file) {
                resetAvatarPreview();
                return;
            }

            if (allowedTypes.indexOf(file.type) === -1) {
                resetAvatarPreview();
                if (avatarClientError) {
                    avatarClientError.innerHTML = '<i class="bi bi-exclamation-circle"></i><span>Invalid format. Please choose a JPG, PNG, GIF, or WEBP image.</span>';
                    avatarClientError.classList.remove('d-none');
                }
                return;
            }

            if (file.size > maxAvatarBytes) {
                resetAvatarPreview();
                if (avatarClientError) {
                    avatarClientError.innerHTML = '<i class="bi bi-exclamation-circle"></i><span>Image exceeds the 2MB size limit.</span>';
                    avatarClientError.classList.remove('d-none');
                }
                return;
            }

            if (avatarClientError) {
                avatarClientError.textContent = '';
                avatarClientError.classList.add('d-none');
            }

            var reader = new FileReader();
            reader.onload = function (ev) {
                if (avatarPreviewImg) {
                    avatarPreviewImg.src = ev.target.result;
                    avatarPreviewImg.classList.remove('d-none');
                }
                if (avatarInitialsBox) {
                    avatarInitialsBox.classList.add('d-none');
                }
                if (avatarFileLabel) {
                    var kb = Math.max(1, Math.round(file.size / 1024));
                    avatarFileLabel.textContent = file.name + ' (' + kb + ' KB)';
                }
                if (avatarUploadBar) {
                    avatarUploadBar.classList.add('is-visible');
                }
            };
            reader.readAsDataURL(file);
        });
    }

    // 3. Password visibility toggles
    document.querySelectorAll('.pf-pw-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-target');
            var input = document.getElementById(targetId);
            if (!input) return;
            var isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            var icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // 4. Live Password Strength Meter
    var newPwInput = document.getElementById('new_password');
    var pwBar = document.getElementById('pwStrengthBar');
    var pwLabel = document.getElementById('pwStrengthLabel');

    if (newPwInput && pwBar && pwLabel) {
        newPwInput.addEventListener('input', function () {
            var val = newPwInput.value;
            if (!val) {
                pwBar.style.width = '0%';
                pwLabel.textContent = 'Use at least 8 characters with letters, numbers, or symbols.';
                return;
            }
            var score = 0;
            if (val.length >= 8) score++;
            if (val.length >= 12) score++;
            if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
            if (/\d/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            var levels = [
                { pct: '20%', color: '#dc2626', text: 'Weak — add more characters' },
                { pct: '40%', color: '#ea580c', text: 'Fair — mix letters, numbers, and symbols' },
                { pct: '65%', color: '#d97706', text: 'Good — strong enough for everyday use' },
                { pct: '85%', color: '#059669', text: 'Strong password' },
                { pct: '100%', color: '#134e3a', text: 'Very strong password' }
            ];
            var idx = Math.min(Math.max(score - 1, 0), levels.length - 1);
            pwBar.style.width = levels[idx].pct;
            pwBar.style.backgroundColor = levels[idx].color;
            pwLabel.textContent = levels[idx].text;
        });
    }

    // 5. Bio live character counter
    var bioInput = document.getElementById('bio');
    var bioCounter = document.getElementById('bioCharCount');
    if (bioInput && bioCounter) {
        bioInput.addEventListener('input', function () {
            bioCounter.textContent = bioInput.value.length + ' / 500';
        });
    }

    // 6. Client-side validation helpers
    function setFieldError(input, message) {
        if (!input) return;
        var group = input.closest('.pf-form-group');
        if (!group) return;
        var existing = group.querySelector('.pf-field-error.pf-client-err');
        if (message) {
            input.classList.add('is-invalid');
            if (!existing) {
                existing = document.createElement('div');
                existing.className = 'pf-field-error pf-client-err';
                group.appendChild(existing);
            }
            existing.innerHTML = '<i class="bi bi-exclamation-circle"></i><span></span>';
            existing.querySelector('span').textContent = message;
        } else {
            input.classList.remove('is-invalid');
            if (existing) existing.remove();
        }
    }

    var personalForm = document.getElementById('personalEditForm');
    if (personalForm) {
        personalForm.addEventListener('submit', function (e) {
            var valid = true;
            var fn = document.getElementById('first_name');
            var ln = document.getElementById('last_name');
            var em = document.getElementById('email');
            var ph = document.getElementById('phone');
            var dob = document.getElementById('date_of_birth');

            setFieldError(fn, '');
            setFieldError(ln, '');
            setFieldError(em, '');
            setFieldError(ph, '');
            setFieldError(dob, '');

            if (!fn.value.trim()) {
                setFieldError(fn, 'First name is required.');
                valid = false;
            }
            if (!ln.value.trim()) {
                setFieldError(ln, 'Last name is required.');
                valid = false;
            }
            var emailVal = em.value.trim();
            if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
                setFieldError(em, 'Please enter a valid email address.');
                valid = false;
            }
            var phoneVal = ph.value.trim();
            if (phoneVal) {
                var digits = phoneVal.replace(/\D/g, '');
                if (!/^\+?[\d\s().-]{7,25}$/.test(phoneVal) || digits.length < 7 || digits.length > 15) {
                    setFieldError(ph, 'Enter a valid phone number (7–15 digits).');
                    valid = false;
                }
            }
            var dobVal = dob.value.trim();
            if (dobVal) {
                var todayStr = new Date().toISOString().slice(0, 10);
                if (dobVal > todayStr) {
                    setFieldError(dob, 'Date of birth cannot be in the future.');
                    valid = false;
                }
            }

            if (!valid) e.preventDefault();
        });
    }

    var passwordForm = document.getElementById('passwordForm');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function (e) {
            var valid = true;
            var cur = document.getElementById('current_password');
            var nw  = document.getElementById('new_password');
            var cf  = document.getElementById('confirm_password');

            setFieldError(cur, '');
            setFieldError(nw, '');
            setFieldError(cf, '');

            if (!cur.value) {
                setFieldError(cur, 'Current password is required.');
                valid = false;
            }
            if (!nw.value || nw.value.length < 8) {
                setFieldError(nw, 'New password must be at least 8 characters long.');
                valid = false;
            }
            if (cf.value !== nw.value) {
                setFieldError(cf, 'New passwords do not match.');
                valid = false;
            }
            if (!valid) e.preventDefault();
        });
    }

    // 7. Topbar quick-jump & activity filter
    var quickSearch = document.getElementById('pfQuickSearch') || document.getElementById('global-search-input');
    if (quickSearch) {
        var sections = Array.from(document.querySelectorAll('.pf-card[data-search-keywords]'));
        var activityItems = Array.from(document.querySelectorAll('.pf-activity-item'));

        quickSearch.addEventListener('input', function () {
            var q = quickSearch.value.trim().toLowerCase();
            sections.forEach(function (sec) {
                var kw = (sec.getAttribute('data-search-keywords') || '').toLowerCase();
                sec.classList.toggle('pf-card-highlight', q.length > 1 && kw.indexOf(q) !== -1);
            });
            activityItems.forEach(function (item) {
                var txt = item.getAttribute('data-activity-text') || '';
                item.style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
            });
        });

        quickSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var matched = document.querySelector('.pf-card.pf-card-highlight');
                if (matched) {
                    matched.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }
})();
</script>

<?php if ($isLecturerProfile): ?>
<script>
(function () {
    'use strict';

    var root = document.getElementById('lecturerProfile');
    if (!root) return;

    // ---- Profile tabs -------------------------------------------------
    var buttons = Array.prototype.slice.call(root.querySelectorAll('.lp-tab-btn'));
    var panels = {
        overview: document.getElementById('lp-tab-overview'),
        courses: document.getElementById('lp-tab-courses'),
        edit: document.getElementById('lp-tab-edit'),
        activity: document.getElementById('lp-tab-activity')
    };

    var securityLink = document.getElementById('topSecurityLink');
    var profileLink = root.ownerDocument.querySelector('.top-nav-link[href$="/profile.php"]');

    function syncTopNav(tab) {
        if (profileLink) profileLink.classList.toggle('active', tab !== 'security');
        if (securityLink) securityLink.classList.toggle('active', tab === 'security');
    }

    function activateTab(tab, updateUrl) {
        if (!Object.prototype.hasOwnProperty.call(panels, tab)) tab = 'overview';
        var navTab = tab === 'edit' && window.location.hash === '#securityCard' ? 'security' : tab;
        syncTopNav(navTab);
        buttons.forEach(function (btn) {
            var active = btn.getAttribute('data-lp-tab') === tab;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        Object.keys(panels).forEach(function (key) {
            if (panels[key]) panels[key].hidden = key !== tab;
        });
        if (updateUrl) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState(null, '', url.toString());
            } catch (err) {
                /* History updates are optional. */
            }
        }
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-lp-tab'), true);
        });
    });

    if (securityLink) {
        securityLink.addEventListener('click', function () {
            activateTab('edit', true);
            syncTopNav('security');
            window.setTimeout(function () {
                var target = document.getElementById('securityCard');
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 80);
        });
    }

    root.querySelectorAll('[data-lp-tab]').forEach(function (trigger) {
        if (trigger.classList.contains('lp-tab-btn')) return;
        trigger.addEventListener('click', function () {
            activateTab(trigger.getAttribute('data-lp-tab'), true);
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    var initialTab = root.getAttribute('data-active-tab') || 'overview';
    var hash = window.location.hash;
    if (hash === '#securityCard' || hash === '#edit-account-card') initialTab = 'edit';
    activateTab(initialTab, false);

    if ((hash === '#securityCard' || hash === '#edit-account-card') && document.querySelector(hash)) {
        window.setTimeout(function () {
            var target = document.querySelector(hash);
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 80);
    }

    // ---- Quick photo upload (drag & drop + preview) -------------------
    var form = document.getElementById('lpPhotoForm');
    if (!form) return;

    var dropzone = document.getElementById('lpDropzone');
    var input = document.getElementById('lpPhotoInput');
    var preview = document.getElementById('lpFilePreview');
    var previewImage = document.getElementById('lpPreviewImage');
    var fileName = document.getElementById('lpFileName');
    var clearBtn = document.getElementById('lpClearFile');
    var uploadBtn = document.getElementById('lpUploadBtn');
    var clientError = document.getElementById('lpClientPhotoError');
    var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var maxBytes = 2 * 1024 * 1024;
    var objectUrl = null;

    function showError(message) {
        if (!clientError) return;
        clientError.textContent = message;
        clientError.classList.remove('d-none');
    }

    function resetFile() {
        if (input) input.value = '';
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (preview) preview.hidden = true;
        if (uploadBtn) uploadBtn.disabled = true;
        if (dropzone) dropzone.classList.remove('is-dragover');
        if (clientError) {
            clientError.textContent = '';
            clientError.classList.add('d-none');
        }
    }

    function acceptFile(file) {
        if (!file) return;
        resetFile();
        if (allowedTypes.indexOf(file.type) === -1) {
            showError('Invalid format. Please choose a JPG, PNG, GIF or WEBP image.');
            return;
        }
        if (file.size > maxBytes) {
            showError('Image exceeds the 2MB size limit.');
            return;
        }
        objectUrl = URL.createObjectURL(file);
        if (previewImage) previewImage.src = objectUrl;
        if (fileName) fileName.textContent = file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';
        if (preview) preview.hidden = false;
        if (uploadBtn) uploadBtn.disabled = false;
    }

    if (input) {
        input.addEventListener('change', function () {
            acceptFile(input.files && input.files[0]);
        });
    }

    if (dropzone) {
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            var files = event.dataTransfer && event.dataTransfer.files;
            if (files && files.length) {
                acceptFile(files[0]);
            }
        });
    }

    if (clearBtn) clearBtn.addEventListener('click', resetFile);
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
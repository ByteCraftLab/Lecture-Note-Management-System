<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\admin\users.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction - admin only
require_role('admin');

$pageTitle = "User Management - EduNotes Portal";

// Handle Actions (Create / Edit / Delete)
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Delete Operation
if ($action === 'delete') {
    $deleteId = (int) ($_GET['id'] ?? 0);
    $urlToken = $_GET['csrf_token'] ?? '';
    
    if (!validate_csrf_token($urlToken)) {
        set_flash_message('danger', 'CSRF verification failed. Deletion rejected.');
    } elseif ($deleteId === (int) $_SESSION['user_id']) {
        set_flash_message('danger', 'You cannot delete your own account while logged in.');
    } else {
        // Fetch user name for logging
        $stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE id = ?");
        $stmt->execute([$deleteId]);
        $user = $stmt->fetch();
        
        if ($user) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$deleteId]);
            log_activity($pdo, $_SESSION['user_id'], 'Delete User', "Deleted user: {$user['name']} ({$user['email']}), Role: {$user['role']}");
            set_flash_message('success', "User '{$user['name']}' deleted successfully.");
        } else {
            set_flash_message('danger', 'User record not found.');
        }
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

// Create & Edit Submission Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF validation mismatch.');
        header("Location: " . BASE_URL . "/admin/users.php");
        exit;
    }
    
    $userId = (int) ($_POST['user_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'student';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validations
    if (empty($name) || empty($email)) {
        $error = "Name and email are required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!in_array($role, ['admin', 'lecturer', 'student'])) {
        $error = "Invalid role selection.";
    } else {
        // Verify unique email (excluding current user ID if editing)
        if ($userId > 0) {
            $emailCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
            $emailCheck->execute([$email, $userId]);
        } else {
            $emailCheck = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $emailCheck->execute([$email]);
        }
        
        if ($emailCheck->fetchColumn() > 0) {
            $error = "The email address '{$email}' is already registered.";
        } else {
            if ($userId > 0) {
                // Edit / Update Action
                try {
                    if (!empty($password)) {
                        if ($password !== $confirm_password) {
                            $error = "Passwords do not match.";
                        } elseif (strlen($password) < 6) {
                            $error = "Password must be at least 6 characters.";
                        } else {
                            $hashed = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ? WHERE id = ?");
                            $stmt->execute([$name, $email, $hashed, $role, $userId]);
                        }
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                        $stmt->execute([$name, $email, $role, $userId]);
                    }
                    
                    if (empty($error)) {
                        log_activity($pdo, $_SESSION['user_id'], 'Update User', "Updated user info: {$name} ({$email})");
                        set_flash_message('success', "User '{$name}' updated successfully.");
                        header("Location: " . BASE_URL . "/admin/users.php");
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = "Failed to update user database records.";
                }
            } else {
                // Create Action
                if (empty($password)) {
                    $error = "Password is required for new accounts.";
                } elseif ($password !== $confirm_password) {
                    $error = "Passwords do not match.";
                } elseif (strlen($password) < 6) {
                    $error = "Password must be at least 6 characters.";
                } else {
                    try {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $hashed, $role]);
                        
                        log_activity($pdo, $_SESSION['user_id'], 'Create User', "Created user: {$name} ({$email}), Role: {$role}");
                        set_flash_message('success', "User '{$name}' created successfully.");
                        header("Location: " . BASE_URL . "/admin/users.php");
                        exit;
                    } catch (PDOException $e) {
                        $error = "Failed to create user record. Please try again.";
                    }
                }
            }
        }
    }
    
    // Keep form data on error
    if (!empty($error)) {
        set_flash_message('danger', $error);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Users</li>
        </ol>
    </nav>

    <!-- View Mode Selector -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <?php
        $editUser = null;
        if ($action === 'edit') {
            $editId = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$editId]);
            $editUser = $stmt->fetch();
            if (!$editUser) {
                set_flash_message('danger', 'User not found.');
                header("Location: " . BASE_URL . "/admin/users.php");
                exit;
            }
        }
        ?>
        <!-- Create / Edit User Form -->
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="glass-card p-4">
                    <h4 class="fw-bold mb-3">
                        <i class="bi bi-person-gear text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit User details' : 'Register New User' ?>
                    </h4>
                    <p class="text-secondary small mb-4">Complete the fields below to add or update credentials.</p>
                    
                    <form action="<?= BASE_URL ?>/admin/users.php?action=<?= $action ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $editUser ? (int)$editUser['id'] : 0 ?>">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold text-secondary">Full Name</label>
                            <input type="text" class="form-control form-control-custom" id="name" name="name" required placeholder="John Doe" value="<?= e($_POST['name'] ?? ($editUser['name'] ?? '')) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                            <input type="email" class="form-control form-control-custom" id="email" name="email" required placeholder="john.doe@university.edu" value="<?= e($_POST['email'] ?? ($editUser['email'] ?? '')) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="role" class="form-label small fw-semibold text-secondary">System Role</label>
                            <select class="form-select form-select-custom" id="role" name="role" required>
                                <option value="student" <?= ($_POST['role'] ?? ($editUser['role'] ?? '')) === 'student' ? 'selected' : '' ?>>Student</option>
                                <option value="lecturer" <?= ($_POST['role'] ?? ($editUser['role'] ?? '')) === 'lecturer' ? 'selected' : '' ?>>Lecturer</option>
                                <option value="admin" <?= ($_POST['role'] ?? ($editUser['role'] ?? '')) === 'admin' ? 'selected' : '' ?>>Administrator</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold text-secondary">
                                Password <?= $action === 'edit' ? '<small class="text-muted">(Leave empty to keep current password)</small>' : '' ?>
                            </label>
                            <input type="password" class="form-control form-control-custom" id="password" name="password" <?= $action === 'create' ? 'required' : '' ?> placeholder="••••••••">
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm Password</label>
                            <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" <?= $action === 'create' ? 'required' : '' ?> placeholder="••••••••">
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-custom px-4">Save Changes</button>
                            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary rounded-3 px-4">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- List Mode with Search and Pagination -->
        <?php
        $search = trim($_GET['search'] ?? '');
        $roleFilter = trim($_GET['role'] ?? '');
        
        // Pagination logic
        $limit = 10;
        $page = (int) ($_GET['page'] ?? 1);
        if ($page < 1) $page = 1;
        $offset = ($page - 1) * $limit;
        
        // Base Query builder
        $queryStr = "SELECT * FROM users WHERE 1=1";
        $countQueryStr = "SELECT COUNT(*) FROM users WHERE 1=1";
        $params = [];
        
        if ($search !== '') {
            $queryStr .= " AND (name LIKE :search OR email LIKE :search)";
            $countQueryStr .= " AND (name LIKE :search OR email LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }
        
        if ($roleFilter !== '') {
            $queryStr .= " AND role = :role";
            $countQueryStr .= " AND role = :role";
            $params['role'] = $roleFilter;
        }
        
        // Count total matching users
        $countStmt = $pdo->prepare($countQueryStr);
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $limit);
        if ($totalPages < 1) $totalPages = 1;
        
        // Get user records
        $queryStr .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($queryStr);
        
        // Bind params manually for pagination compatibility
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $usersList = $stmt->fetchAll();
        ?>

        <!-- Search / Actions Header -->
        <div class="glass-card p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-12 col-md-4">
                    <h4 class="fw-bold mb-0"><i class="bi bi-people-fill text-primary me-2"></i>User Registry</h4>
                    <p class="text-secondary small mb-0">Search, edit, delete, and view student & staff accounts.</p>
                </div>
                <div class="col-12 col-md-5">
                    <form action="<?= BASE_URL ?>/admin/users.php" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" id="live-search-input" class="form-control form-control-custom" placeholder="Search by name or email..." value="<?= e($search) ?>">
                        <select name="role" class="form-select form-select-custom w-auto" onchange="this.form.submit()">
                            <option value="">All Roles</option>
                            <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Students</option>
                            <option value="lecturer" <?= $roleFilter === 'lecturer' ? 'selected' : '' ?>>Lecturers</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
                        </select>
                        <?php if ($search !== '' || $roleFilter !== ''): ?>
                            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary rounded-3"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    <a href="<?= BASE_URL ?>/admin/users.php?action=create" class="btn btn-primary-custom w-100 w-md-auto">
                        <i class="bi bi-person-plus-fill me-2"></i>Add User
                    </a>
                </div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="glass-card p-0 mb-4">
            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle mb-0" id="searchable-table">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Email Address</th>
                            <th>Role Status</th>
                            <th>Registered Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usersList) > 0): ?>
                            <?php foreach ($usersList as $user): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($user['profile_picture'] && file_exists(__DIR__ . '/../uploads/profiles/' . $user['profile_picture'])): ?>
                                                <img src="<?= BASE_URL ?>/uploads/profiles/<?= e($user['profile_picture']) ?>" alt="Avatar" class="profile-avatar me-3">
                                            <?php else: ?>
                                                <div class="profile-avatar bg-primary text-white d-flex align-items-center justify-content-center me-3 fw-semibold">
                                                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="fw-bold d-block"><?= e($user['name']) ?></span>
                                                <small class="text-muted text-uppercase" style="font-size: 0.65rem;">ID: #<?= (int)$user['id'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?= e($user['email']) ?>" class="text-decoration-none text-secondary">
                                            <i class="bi bi-envelope me-1"></i><?= e($user['email']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php
                                        $role = $user['role'];
                                        $badge = 'bg-secondary';
                                        if ($role === 'admin') $badge = 'bg-danger';
                                        elseif ($role === 'lecturer') $badge = 'bg-info';
                                        elseif ($role === 'student') $badge = 'bg-success';
                                        ?>
                                        <span class="badge <?= $badge ?> badge-custom text-uppercase" style="font-size: 0.7rem;"><?= e($role) ?></span>
                                    </td>
                                    <td class="text-secondary small">
                                        <?= date('M d, Y H:i', strtotime($user['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= BASE_URL ?>/admin/users.php?action=edit&id=<?= (int)$user['id'] ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Edit Profile Details">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/admin/users.php?action=delete&id=<?= (int)$user['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-3" 
                                               onclick="return confirmDelete('Are you sure you want to delete user <?= e($user['name']) ?>? All notes and course assignments mapped to this user will be removed.');"
                                               title="Delete User Account">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-people fs-2 mb-2 d-block"></i>
                                    No registered users found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination Controls Footer -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer border-top bg-light bg-opacity-25 px-4 py-3">
                    <nav aria-label="Users pagination">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                            <!-- Prev page -->
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/admin/users.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <!-- Numeric pages -->
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/admin/users.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <!-- Next page -->
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/admin/users.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($roleFilter) ?>"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

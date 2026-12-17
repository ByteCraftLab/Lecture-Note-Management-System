<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\admin\courses.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction - admin only
require_role('admin');

$pageTitle = "Course Management - EduNotes Portal";

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Delete Operation
if ($action === 'delete') {
    $deleteId = (int) ($_GET['id'] ?? 0);
    $urlToken = $_GET['csrf_token'] ?? '';
    
    if (!validate_csrf_token($urlToken)) {
        set_flash_message('danger', 'CSRF verification failed. Deletion rejected.');
    } else {
        $stmt = $pdo->prepare("SELECT course_code, course_name FROM courses WHERE id = ?");
        $stmt->execute([$deleteId]);
        $course = $stmt->fetch();
        
        if ($course) {
            $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$deleteId]);
            log_activity($pdo, $_SESSION['user_id'], 'Delete Course', "Deleted course: {$course['course_code']} - {$course['course_name']}");
            set_flash_message('success', "Course '{$course['course_code']}' deleted successfully.");
        } else {
            set_flash_message('danger', 'Course record not found.');
        }
    }
    header("Location: " . BASE_URL . "/admin/courses.php");
    exit;
}

// Create & Edit Submission Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF validation mismatch.');
        header("Location: " . BASE_URL . "/admin/courses.php");
        exit;
    }
    
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
    $course_name = trim($_POST['course_name'] ?? '');
    
    if (empty($course_code) || empty($course_name)) {
        $error = "Both Course Code and Course Name are required fields.";
    } else {
        // Verify unique course code
        if ($courseId > 0) {
            $codeCheck = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_code = ? AND id != ?");
            $codeCheck->execute([$course_code, $courseId]);
        } else {
            $codeCheck = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE course_code = ?");
            $codeCheck->execute([$course_code]);
        }
        
        if ($codeCheck->fetchColumn() > 0) {
            $error = "The course code '{$course_code}' is already registered.";
        } else {
            if ($courseId > 0) {
                // Edit Action
                try {
                    $stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ? WHERE id = ?");
                    $stmt->execute([$course_code, $course_name, $courseId]);
                    log_activity($pdo, $_SESSION['user_id'], 'Update Course', "Updated course: {$course_code} - {$course_name}");
                    set_flash_message('success', "Course '{$course_code}' updated successfully.");
                    header("Location: " . BASE_URL . "/admin/courses.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Failed to update course database record.";
                }
            } else {
                // Create Action
                try {
                    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name) VALUES (?, ?)");
                    $stmt->execute([$course_code, $course_name]);
                    log_activity($pdo, $_SESSION['user_id'], 'Create Course', "Created course: {$course_code} - {$course_name}");
                    set_flash_message('success', "Course '{$course_code}' created successfully.");
                    header("Location: " . BASE_URL . "/admin/courses.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Failed to insert course record into database.";
                }
            }
        }
    }
    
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
            <li class="breadcrumb-item active" aria-current="page">Courses</li>
        </ol>
    </nav>

    <!-- View Mode Selector -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <?php
        $editCourse = null;
        if ($action === 'edit') {
            $editId = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
            $stmt->execute([$editId]);
            $editCourse = $stmt->fetch();
            if (!$editCourse) {
                set_flash_message('danger', 'Course record not found.');
                header("Location: " . BASE_URL . "/admin/courses.php");
                exit;
            }
        }
        ?>
        <!-- Create / Edit Course Form -->
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="glass-card p-4">
                    <h4 class="fw-bold mb-3">
                        <i class="bi bi-journal-bookmark text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Course details' : 'Create Academic Course' ?>
                    </h4>
                    <p class="text-secondary small mb-4">Complete the fields below to add or update academic modules.</p>
                    
                    <form action="<?= BASE_URL ?>/admin/courses.php?action=<?= $action ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="course_id" value="<?= $editCourse ? (int)$editCourse['id'] : 0 ?>">
                        
                        <div class="mb-3">
                            <label for="course_code" class="form-label small fw-semibold text-secondary">Course Code</label>
                            <input type="text" class="form-control form-control-custom text-uppercase" id="course_code" name="course_code" required placeholder="e.g. CSC203" value="<?= e($_POST['course_code'] ?? ($editCourse['course_code'] ?? '')) ?>">
                            <div class="form-text text-muted" style="font-size: 0.75rem;">Must be unique. Capitalized automatically on save (e.g. CSC101).</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="course_name" class="form-label small fw-semibold text-secondary">Course Name</label>
                            <input type="text" class="form-control form-control-custom" id="course_name" name="course_name" required placeholder="e.g. Database Systems" value="<?= e($_POST['course_name'] ?? ($editCourse['course_name'] ?? '')) ?>">
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-custom px-4">Save Course</button>
                            <a href="<?= BASE_URL ?>/admin/courses.php" class="btn btn-outline-secondary rounded-3 px-4">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- List Mode with Search and Pagination -->
        <?php
        $search = trim($_GET['search'] ?? '');
        
        // Pagination logic
        $limit = 10;
        $page = (int) ($_GET['page'] ?? 1);
        if ($page < 1) $page = 1;
        $offset = ($page - 1) * $limit;
        
        // Base Query builder
        $queryStr = "SELECT * FROM courses WHERE 1=1";
        $countQueryStr = "SELECT COUNT(*) FROM courses WHERE 1=1";
        $params = [];
        
        if ($search !== '') {
            $queryStr .= " AND (course_code LIKE :search OR course_name LIKE :search)";
            $countQueryStr .= " AND (course_code LIKE :search OR course_name LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }
        
        // Count total matching records
        $countStmt = $pdo->prepare($countQueryStr);
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $limit);
        if ($totalPages < 1) $totalPages = 1;
        
        // Fetch courses list
        $queryStr .= " ORDER BY course_code ASC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($queryStr);
        
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $coursesList = $stmt->fetchAll();
        ?>

        <!-- Search / Actions Header -->
        <div class="glass-card p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-12 col-md-5">
                    <h4 class="fw-bold mb-0"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Academic Courses</h4>
                    <p class="text-secondary small mb-0">Create, modify and search active system courses.</p>
                </div>
                <div class="col-12 col-md-4">
                    <form action="<?= BASE_URL ?>/admin/courses.php" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" id="live-search-input" class="form-control form-control-custom" placeholder="Search code or title..." value="<?= e($search) ?>">
                        <?php if ($search !== ''): ?>
                            <a href="<?= BASE_URL ?>/admin/courses.php" class="btn btn-outline-secondary rounded-3"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    <a href="<?= BASE_URL ?>/admin/courses.php?action=create" class="btn btn-primary-custom w-100 w-md-auto">
                        <i class="bi bi-file-earmark-plus-fill me-2"></i>New Course
                    </a>
                </div>
            </div>
        </div>

        <!-- Courses Table Card -->
        <div class="glass-card p-0 mb-4">
            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle mb-0" id="searchable-table">
                    <thead>
                        <tr>
                            <th style="width: 200px;">Course Code</th>
                            <th>Course Name</th>
                            <th>Created Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($coursesList) > 0): ?>
                            <?php foreach ($coursesList as $course): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary-light text-primary badge-custom text-uppercase px-3 py-2 font-monospace" style="font-size: 0.85rem;">
                                            <?= e($course['course_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block"><?= e($course['course_name']) ?></span>
                                    </td>
                                    <td class="text-secondary small">
                                        <?= date('M d, Y', strtotime($course['created_at'])) ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= BASE_URL ?>/admin/courses.php?action=edit&id=<?= (int)$course['id'] ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Edit Course Info">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/admin/courses.php?action=delete&id=<?= (int)$course['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-3" 
                                               onclick="return confirmDelete('Are you sure you want to delete course <?= e($course['course_code']) ?>? All associated lecture notes and student registration links will be deleted permanent.');"
                                               title="Delete Course">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-secondary">
                                    <i class="bi bi-journal-x fs-2 mb-2 d-block"></i>
                                    No active courses found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination Controls Footer -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer border-top bg-light bg-opacity-25 px-4 py-3">
                    <nav aria-label="Courses pagination">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/admin/courses.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/admin/courses.php?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/admin/courses.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\lecturer\notes.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction - lecturer only
require_role('lecturer');

$pageTitle = "Lecture Notes Registry - EduNotes Portal";

$lecturerId = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

// Retrieve list of courses assigned to this lecturer (to restrict uploads/filtering)
$assignedCoursesStmt = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name 
    FROM lecturer_courses lc
    JOIN courses c ON lc.course_id = c.id
    WHERE lc.lecturer_id = ?
    ORDER BY c.course_code ASC
");
$assignedCoursesStmt->execute([$lecturerId]);
$assignedCourses = $assignedCoursesStmt->fetchAll();
$assignedCourseIds = array_column($assignedCourses, 'id');

// Delete Operation
if ($action === 'delete') {
    $deleteId = (int) ($_GET['id'] ?? 0);
    $urlToken = $_GET['csrf_token'] ?? '';
    
    if (!validate_csrf_token($urlToken)) {
        set_flash_message('danger', 'CSRF verification failed. Deletion rejected.');
    } else {
        // Enforce ownership: Lecturer can only delete their own notes
        $stmt = $pdo->prepare("SELECT filename, title FROM lecture_notes WHERE id = ? AND lecturer_id = ?");
        $stmt->execute([$deleteId, $lecturerId]);
        $note = $stmt->fetch();
        
        if ($note) {
            $filePath = __DIR__ . '/../uploads/notes/' . $note['filename'];
            
            // Delete record from DB first (relying on transaction/standard logic)
            $deleteStmt = $pdo->prepare("DELETE FROM lecture_notes WHERE id = ?");
            $deleteStmt->execute([$deleteId]);
            
            // Unlink physically from local filesystem
            if (file_exists($filePath) && !is_dir($filePath)) {
                @unlink($filePath);
            }
            
            log_activity($pdo, $lecturerId, 'Delete Note', "Deleted note '{$note['title']}' and removed file {$note['filename']}");
            set_flash_message('success', "Note '{$note['title']}' deleted successfully.");
        } else {
            set_flash_message('danger', 'Note not found or unauthorized deletion attempt.');
        }
    }
    header("Location: " . BASE_URL . "/lecturer/notes.php");
    exit;
}

// Create / Edit POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF verification mismatch.');
        header("Location: " . BASE_URL . "/lecturer/notes.php");
        exit;
    }
    
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    // Core Form Validation
    if ($courseId <= 0 || empty($title) || empty($description)) {
        $error = "Course, Title, and Description are required fields.";
    } elseif (!in_array($courseId, $assignedCourseIds)) {
        $error = "Unauthorized. You are not assigned to teach the selected course.";
    } else {
        // Edit flow
        if ($noteId > 0) {
            // Verify ownership
            $checkStmt = $pdo->prepare("SELECT filename, title FROM lecture_notes WHERE id = ? AND lecturer_id = ?");
            $checkStmt->execute([$noteId, $lecturerId]);
            $existingNote = $checkStmt->fetch();
            
            if (!$existingNote) {
                $error = "Lecture note record not found or access denied.";
            } else {
                try {
                    $newFilename = null;
                    // Check if a new file is uploaded
                    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $uploadResult = handle_pdf_upload($_FILES['pdf_file'], $error);
                        if ($uploadResult) {
                            $newFilename = $uploadResult;
                            
                            // Delete old PDF from server
                            $oldPath = __DIR__ . '/../uploads/notes/' . $existingNote['filename'];
                            if (file_exists($oldPath) && !is_dir($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                    }
                    
                    if (empty($error)) {
                        if ($newFilename) {
                            $stmt = $pdo->prepare("UPDATE lecture_notes SET course_id = ?, title = ?, description = ?, filename = ? WHERE id = ?");
                            $stmt->execute([$courseId, $title, $description, $newFilename, $noteId]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE lecture_notes SET course_id = ?, title = ?, description = ? WHERE id = ?");
                            $stmt->execute([$courseId, $title, $description, $noteId]);
                        }
                        
                        log_activity($pdo, $lecturerId, 'Update Note', "Updated note details for '{$title}'");
                        set_flash_message('success', "Note '{$title}' updated successfully.");
                        header("Location: " . BASE_URL . "/lecturer/notes.php");
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = "Failed to update lecture note records.";
                }
            }
        } 
        // Create flow
        else {
            if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] === UPLOAD_ERR_NO_FILE) {
                $error = "Please select a PDF document to upload.";
            } else {
                $uploadResult = handle_pdf_upload($_FILES['pdf_file'], $error);
                if ($uploadResult) {
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO lecture_notes (course_id, lecturer_id, title, description, filename) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$courseId, $lecturerId, $title, $description, $uploadResult]);
                        
                        log_activity($pdo, $lecturerId, 'Upload Note', "Uploaded note '{$title}' for course ID {$courseId}");
                        set_flash_message('success', "Note '{$title}' uploaded and published successfully.");
                        header("Location: " . BASE_URL . "/lecturer/notes.php");
                        exit;
                    } catch (PDOException $e) {
                        // Delete uploaded file if insert query fails to avoid orphaned files
                        $uploadedPath = __DIR__ . '/../uploads/notes/' . $uploadResult;
                        if (file_exists($uploadedPath)) {
                            @unlink($uploadedPath);
                        }
                        $error = "Database error. Failed to save notes entry.";
                    }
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
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/lecturer/dashboard.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Notes</li>
        </ol>
    </nav>

    <!-- Create / Edit Form Action views -->
    <?php if ($action === 'create' || $action === 'edit'): ?>
        <?php
        $editNote = null;
        if ($action === 'edit') {
            $editId = (int) ($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM lecture_notes WHERE id = ? AND lecturer_id = ?");
            $stmt->execute([$editId, $lecturerId]);
            $editNote = $stmt->fetch();
            if (!$editNote) {
                set_flash_message('danger', 'Note record not found or access restricted.');
                header("Location: " . BASE_URL . "/lecturer/notes.php");
                exit;
            }
        }
        ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-7">
                <div class="glass-card p-4">
                    <h4 class="fw-bold mb-3">
                        <i class="bi bi-file-earmark-arrow-up text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Lecture Note' : 'Upload Lecture Material' ?>
                    </h4>
                    <p class="text-secondary small mb-4">Upload PDF slides, notes or guides. Students will only be able to view notes of courses they are enrolled in.</p>
                    
                    <form action="<?= BASE_URL ?>/lecturer/notes.php?action=<?= $action ?>" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="note_id" value="<?= $editNote ? (int)$editNote['id'] : 0 ?>">
                        
                        <div class="mb-3">
                            <label for="course_id" class="form-label small fw-semibold text-secondary">Course Code</label>
                            <select class="form-select form-select-custom" id="course_id" name="course_id" required>
                                <option value="">-- Select Course --</option>
                                <?php foreach ($assignedCourses as $crs): ?>
                                    <option value="<?= (int)$crs['id'] ?>" <?= ($_POST['course_id'] ?? ($editNote['course_id'] ?? 0)) == $crs['id'] ? 'selected' : '' ?>>
                                        <?= e($crs['course_code']) ?> - <?= e($crs['course_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label small fw-semibold text-secondary">Note Title</label>
                            <input type="text" class="form-control form-control-custom" id="title" name="title" required placeholder="e.g. Week 3: SQL SELECT Queries" value="<?= e($_POST['title'] ?? ($editNote['title'] ?? '')) ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold text-secondary">Note Description Summary</label>
                            <textarea class="form-control form-control-custom" id="description" name="description" rows="3" required placeholder="Describe the topics covered in this document..."><?= e($_POST['description'] ?? ($editNote['description'] ?? '')) ?></textarea>
                        </div>
                        
                        <div class="mb-4">
                            <label for="pdf_file" class="form-label small fw-semibold text-secondary">
                                PDF Document Upload <?= $action === 'edit' ? '<small class="text-muted">(Leave empty to keep existing file)</small>' : '<span class="text-danger">*</span>' ?>
                            </label>
                            <input type="file" class="form-control form-control-custom" id="pdf_file" name="pdf_file" accept=".pdf" <?= $action === 'create' ? 'required' : '' ?>>
                            <div class="form-text text-muted small" style="font-size: 0.75rem;">Only PDF files accepted. Max upload limit: 20MB.</div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-custom px-4"><i class="bi bi-cloud-arrow-up-fill me-1"></i>Publish Note</button>
                            <a href="<?= BASE_URL ?>/lecturer/notes.php" class="btn btn-outline-secondary rounded-3 px-4">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- List Mode with Search, Filter & Pagination -->
        <?php
        $search = trim($_GET['search'] ?? '');
        $courseFilter = (int) ($_GET['course_filter'] ?? 0);
        
        $limit = 10;
        $page = (int) ($_GET['page'] ?? 1);
        if ($page < 1) $page = 1;
        $offset = ($page - 1) * $limit;
        
        $queryStr = "SELECT n.*, c.course_code, c.course_name FROM lecture_notes n JOIN courses c ON n.course_id = c.id WHERE n.lecturer_id = :lecturer_id";
        $countQueryStr = "SELECT COUNT(*) FROM lecture_notes n JOIN courses c ON n.course_id = c.id WHERE n.lecturer_id = :lecturer_id";
        $params = ['lecturer_id' => $lecturerId];
        
        if ($search !== '') {
            $queryStr .= " AND (n.title LIKE :search OR n.description LIKE :search)";
            $countQueryStr .= " AND (n.title LIKE :search OR n.description LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }
        
        if ($courseFilter > 0) {
            $queryStr .= " AND n.course_id = :course_id";
            $countQueryStr .= " AND n.course_id = :course_id";
            $params['course_id'] = $courseFilter;
        }
        
        // Count records
        $countStmt = $pdo->prepare($countQueryStr);
        $countStmt->execute($params);
        $totalRecords = (int) $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $limit);
        if ($totalPages < 1) $totalPages = 1;
        
        // Fetch notes
        $queryStr .= " ORDER BY n.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($queryStr);
        
        foreach ($params as $key => $val) {
            if ($key === 'lecturer_id' || $key === 'course_id') {
                $stmt->bindValue(':' . $key, $val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':' . $key, $val);
            }
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $notesList = $stmt->fetchAll();
        ?>

        <!-- Search and Filter Header -->
        <div class="glass-card p-4 mb-4">
            <div class="row align-items-center g-3">
                <div class="col-12 col-md-4">
                    <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-pdf-fill text-primary me-2"></i>My Lecture Notes</h4>
                    <p class="text-secondary small mb-0">Publish and manage lesson PDF materials for students.</p>
                </div>
                <div class="col-12 col-md-5">
                    <form action="<?= BASE_URL ?>/lecturer/notes.php" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" id="live-search-input" class="form-control form-control-custom" placeholder="Search by title or topic..." value="<?= e($search) ?>">
                        <select name="course_filter" class="form-select form-select-custom w-auto" onchange="this.form.submit()">
                            <option value="">All Courses</option>
                            <?php foreach ($assignedCourses as $crs): ?>
                                <option value="<?= (int)$crs['id'] ?>" <?= $courseFilter === $crs['id'] ? 'selected' : '' ?>>
                                    <?= e($crs['course_code']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($search !== '' || $courseFilter > 0): ?>
                            <a href="<?= BASE_URL ?>/lecturer/notes.php" class="btn btn-outline-secondary rounded-3"><i class="bi bi-x-lg"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="col-12 col-md-3 text-md-end">
                    <a href="<?= BASE_URL ?>/lecturer/notes.php?action=create" class="btn btn-primary-custom w-100 w-md-auto">
                        <i class="bi bi-cloud-upload-fill me-2"></i>Upload File
                    </a>
                </div>
            </div>
        </div>

        <!-- Notes List Table -->
        <div class="glass-card p-0 mb-4">
            <div class="table-responsive">
                <table class="table custom-table table-hover align-middle mb-0" id="searchable-table">
                    <thead>
                        <tr>
                            <th style="width: 150px;">Course</th>
                            <th>Note Title & Details</th>
                            <th>Uploaded Date</th>
                            <th class="text-center">Downloads</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($notesList) > 0): ?>
                            <?php foreach ($notesList as $note): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary-light text-primary badge-custom text-uppercase font-monospace d-block text-center py-2" style="font-size: 0.8rem;">
                                            <?= e($note['course_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block"><?= e($note['title']) ?></span>
                                        <small class="text-secondary text-truncate d-block" style="max-width: 320px;" title="<?= e($note['description']) ?>">
                                            <?= e($note['description']) ?>
                                        </small>
                                    </td>
                                    <td class="text-secondary small">
                                        <?= date('M d, Y H:i', strtotime($note['created_at'])) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success badge-custom font-monospace">
                                            <?= (int)$note['download_count'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= BASE_URL ?>/download.php?file=<?= urlencode($note['filename']) ?>" class="btn btn-sm btn-outline-success rounded-3" title="Download & Verify PDF">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/lecturer/notes.php?action=edit&id=<?= (int)$note['id'] ?>" class="btn btn-sm btn-outline-primary rounded-3" title="Edit Note Details">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/lecturer/notes.php?action=delete&id=<?= (int)$note['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-3" 
                                               onclick="return confirmDelete('Are you sure you want to delete notes item: <?= e($note['title']) ?>? This deletes the PDF file from the server permanently.');"
                                               title="Delete Note">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-secondary">
                                    <i class="bi bi-file-earmark-pdf fs-2 mb-2 d-block"></i>
                                    No lecture notes published yet. Click 'Upload File' to add notes.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer border-top bg-light bg-opacity-25 px-4 py-3">
                    <nav aria-label="Notes pagination">
                        <ul class="pagination pagination-sm justify-content-end mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/lecturer/notes.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= BASE_URL ?>/lecturer/notes.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/lecturer/notes.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

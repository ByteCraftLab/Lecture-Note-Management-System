<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\admin\assignments.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction - admin only
require_role('admin');

$pageTitle = "Course Assignments & Registrations - EduNotes Portal";

$error = '';
$success = '';

// Handle removal of assignments
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $removeId = (int) $_GET['id'];
    $urlToken = $_GET['csrf_token'] ?? '';
    
    if (!validate_csrf_token($urlToken)) {
        set_flash_message('danger', 'CSRF verification failed. Deletion rejected.');
    } else {
        if ($action === 'remove_lecturer') {
            // Retrieve details for logs
            $stmt = $pdo->prepare("
                SELECT u.name, c.course_code 
                FROM lecturer_courses lc 
                JOIN users u ON lc.lecturer_id = u.id 
                JOIN courses c ON lc.course_id = c.id 
                WHERE lc.id = ?
            ");
            $stmt->execute([$removeId]);
            $assign = $stmt->fetch();
            
            if ($assign) {
                $stmt = $pdo->prepare("DELETE FROM lecturer_courses WHERE id = ?");
                $stmt->execute([$removeId]);
                log_activity($pdo, $_SESSION['user_id'], 'Remove Lecturer Assignment', "Removed course {$assign['course_code']} assignment from lecturer {$assign['name']}");
                set_flash_message('success', "Removed course {$assign['course_code']} from lecturer {$assign['name']}.");
            }
        } elseif ($action === 'remove_student') {
            // Retrieve details for logs
            $stmt = $pdo->prepare("
                SELECT u.name, c.course_code 
                FROM student_courses sc 
                JOIN users u ON sc.student_id = u.id 
                JOIN courses c ON sc.course_id = c.id 
                WHERE sc.id = ?
            ");
            $stmt->execute([$removeId]);
            $reg = $stmt->fetch();
            
            if ($reg) {
                $stmt = $pdo->prepare("DELETE FROM student_courses WHERE id = ?");
                $stmt->execute([$removeId]);
                log_activity($pdo, $_SESSION['user_id'], 'Remove Student Registration', "Unregistered student {$reg['name']} from course {$reg['course_code']}");
                set_flash_message('success', "Unregistered student {$reg['name']} from course {$reg['course_code']}.");
            }
        }
    }
    header("Location: " . BASE_URL . "/admin/assignments.php");
    exit;
}

// Handle Forms POST Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        set_flash_message('danger', 'CSRF verification mismatch.');
        header("Location: " . BASE_URL . "/admin/assignments.php");
        exit;
    }
    
    $formType = $_POST['form_type'] ?? '';
    
    if ($formType === 'assign_lecturer') {
        $lecturerId = (int) ($_POST['lecturer_id'] ?? 0);
        $courseId = (int) ($_POST['course_id'] ?? 0);
        
        if ($lecturerId <= 0 || $courseId <= 0) {
            $error = "Please select both a lecturer and a course.";
        } else {
            // Verify if already assigned
            $check = $pdo->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ? AND course_id = ?");
            $check->execute([$lecturerId, $courseId]);
            
            if ($check->fetchColumn() > 0) {
                $error = "This course is already assigned to the selected lecturer.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO lecturer_courses (lecturer_id, course_id) VALUES (?, ?)");
                    $stmt->execute([$lecturerId, $courseId]);
                    
                    // Fetch metadata for logs
                    $uStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                    $uStmt->execute([$lecturerId]);
                    $lecturerName = $uStmt->fetchColumn();
                    
                    $cStmt = $pdo->prepare("SELECT course_code FROM courses WHERE id = ?");
                    $cStmt->execute([$courseId]);
                    $courseCode = $cStmt->fetchColumn();
                    
                    log_activity($pdo, $_SESSION['user_id'], 'Assign Lecturer', "Assigned course {$courseCode} to lecturer {$lecturerName}");
                    set_flash_message('success', "Successfully assigned course {$courseCode} to lecturer {$lecturerName}.");
                    header("Location: " . BASE_URL . "/admin/assignments.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error while storing lecturer assignment.";
                }
            }
        }
    } elseif ($formType === 'register_student') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $courseId = (int) ($_POST['course_id'] ?? 0);
        
        if ($studentId <= 0 || $courseId <= 0) {
            $error = "Please select both a student and a course.";
        } else {
            // Verify if already registered
            $check = $pdo->prepare("SELECT COUNT(*) FROM student_courses WHERE student_id = ? AND course_id = ?");
            $check->execute([$studentId, $courseId]);
            
            if ($check->fetchColumn() > 0) {
                $error = "This student is already registered for this course.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO student_courses (student_id, course_id) VALUES (?, ?)");
                    $stmt->execute([$studentId, $courseId]);
                    
                    // Fetch metadata for logs
                    $uStmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                    $uStmt->execute([$studentId]);
                    $studentName = $uStmt->fetchColumn();
                    
                    $cStmt = $pdo->prepare("SELECT course_code FROM courses WHERE id = ?");
                    $cStmt->execute([$courseId]);
                    $courseCode = $cStmt->fetchColumn();
                    
                    log_activity($pdo, $_SESSION['user_id'], 'Register Student', "Registered student {$studentName} to course {$courseCode}");
                    set_flash_message('success', "Successfully registered student {$studentName} for course {$courseCode}.");
                    header("Location: " . BASE_URL . "/admin/assignments.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error while registering student.";
                }
            }
        }
    }
    
    if (!empty($error)) {
        set_flash_message('danger', $error);
    }
}

// Fetch Lecturers, Students, and Courses for dropdowns
$lecturers = $pdo->query("SELECT id, name, email FROM users WHERE role = 'lecturer' ORDER BY name ASC")->fetchAll();
$students = $pdo->query("SELECT id, name, email FROM users WHERE role = 'student' ORDER BY name ASC")->fetchAll();
$courses = $pdo->query("SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC")->fetchAll();

// Fetch lecturer assignments
$lecturerAssignments = $pdo->query("
    SELECT lc.id, u.name as lecturer_name, u.email as lecturer_email, c.course_code, c.course_name 
    FROM lecturer_courses lc
    JOIN users u ON lc.lecturer_id = u.id
    JOIN courses c ON lc.course_id = c.id
    ORDER BY u.name ASC, c.course_code ASC
")->fetchAll();

// Fetch student registrations
$studentRegistrations = $pdo->query("
    SELECT sc.id, u.name as student_name, u.email as student_email, c.course_code, c.course_name 
    FROM student_courses sc
    JOIN users u ON sc.student_id = u.id
    JOIN courses c ON sc.course_id = c.id
    ORDER BY u.name ASC, c.course_code ASC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Assignments</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Course Mappings</h3>
            <p class="text-secondary small mb-0">Assign course modules to lecturers and register student course groups.</p>
        </div>
    </div>

    <!-- Forms Row -->
    <div class="row g-4 mb-4">
        <!-- Lecturer Assignment Form -->
        <div class="col-12 col-md-6">
            <div class="glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-workspace text-primary me-2"></i>Assign Lecturer to Course</h5>
                <form action="<?= BASE_URL ?>/admin/assignments.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_type" value="assign_lecturer">
                    
                    <div class="mb-3">
                        <label for="lecturer_id" class="form-label small fw-semibold text-secondary">Select Lecturer</label>
                        <select class="form-select form-select-custom" id="lecturer_id" name="lecturer_id" required>
                            <option value="">-- Choose Lecturer --</option>
                            <?php foreach ($lecturers as $lec): ?>
                                <option value="<?= (int)$lec['id'] ?>"><?= e($lec['name']) ?> (<?= e($lec['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="course_id_lec" class="form-label small fw-semibold text-secondary">Select Course Code</label>
                        <select class="form-select form-select-custom" id="course_id_lec" name="course_id" required>
                            <option value="">-- Choose Course --</option>
                            <?php foreach ($courses as $crs): ?>
                                <option value="<?= (int)$crs['id'] ?>"><?= e($crs['course_code']) ?> - <?= e($crs['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-custom px-4"><i class="bi bi-plus-lg me-1"></i>Create Assignment</button>
                </form>
            </div>
        </div>

        <!-- Student Registration Form -->
        <div class="col-12 col-md-6">
            <div class="glass-card p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-mortarboard-fill text-success me-2"></i>Register Student for Course</h5>
                <form action="<?= BASE_URL ?>/admin/assignments.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_type" value="register_student">
                    
                    <div class="mb-3">
                        <label for="student_id" class="form-label small fw-semibold text-secondary">Select Student</label>
                        <select class="form-select form-select-custom" id="student_id" name="student_id" required>
                            <option value="">-- Choose Student --</option>
                            <?php foreach ($students as $stud): ?>
                                <option value="<?= (int)$stud['id'] ?>"><?= e($stud['name']) ?> (<?= e($stud['email']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="course_id_stud" class="form-label small fw-semibold text-secondary">Select Course Code</label>
                        <select class="form-select form-select-custom" id="course_id_stud" name="course_id" required>
                            <option value="">-- Choose Course --</option>
                            <?php foreach ($courses as $crs): ?>
                                <option value="<?= (int)$crs['id'] ?>"><?= e($crs['course_code']) ?> - <?= e($crs['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-custom px-4" style="background-color: var(--primary); border-color: var(--primary);"><i class="bi bi-plus-lg me-1"></i>Register Student</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Active Mappings Tabbed Card -->
    <div class="glass-card p-0 mb-4">
        <div class="card-header border-bottom bg-light bg-opacity-25 px-4 pt-3 pb-0">
            <!-- Tabs Navigation -->
            <ul class="nav nav-tabs border-0" id="assignmentsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold small" id="lecturer-tab" data-bs-toggle="tab" data-bs-target="#lecturer-pane" type="button" role="tab" aria-controls="lecturer-pane" aria-selected="true">
                        <i class="bi bi-person-workspace text-primary me-2"></i>Lecturer Assignments (<?= count($lecturerAssignments) ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold small" id="student-tab" data-bs-toggle="tab" data-bs-target="#student-pane" type="button" role="tab" aria-controls="student-pane" aria-selected="false">
                        <i class="bi bi-mortarboard-fill text-success me-2"></i>Student Registrations (<?= count($studentRegistrations) ?>)
                    </button>
                </li>
            </ul>
        </div>
        
        <div class="tab-content" id="assignmentsTabContent">
            <!-- Lecturer Assignments Pane -->
            <div class="tab-pane fade show active p-3" id="lecturer-pane" role="tabpanel" aria-labelledby="lecturer-tab" tabindex="0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-secondary">Current Lecturer Mappings</h6>
                    <input type="text" id="live-search-input" class="form-control form-control-custom w-auto py-1" style="font-size: 0.85rem;" placeholder="Filter assignments...">
                </div>
                <div class="table-responsive">
                    <table class="table custom-table table-hover align-middle mb-0" id="searchable-table">
                        <thead>
                            <tr>
                                <th>Lecturer Name</th>
                                <th>Email</th>
                                <th>Assigned Course</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($lecturerAssignments) > 0): ?>
                                <?php foreach ($lecturerAssignments as $la): ?>
                                    <tr>
                                        <td><span class="fw-bold text-dark"><?= e($la['lecturer_name']) ?></span></td>
                                        <td><span class="text-secondary small"><?= e($la['lecturer_email']) ?></span></td>
                                        <td>
                                            <span class="badge bg-primary-light text-primary badge-custom text-uppercase me-2 font-monospace">
                                                <?= e($la['course_code']) ?>
                                            </span>
                                            <span class="small text-secondary"><?= e($la['course_name']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>/admin/assignments.php?action=remove_lecturer&id=<?= (int)$la['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-3" 
                                               onclick="return confirmDelete('Are you sure you want to remove assignment for <?= e($la['course_code']) ?> from lecturer <?= e($la['lecturer_name']) ?>?');"
                                               title="Remove Assignment">
                                                <i class="bi bi-trash"></i> Remove
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-secondary">No lecturer assignments mapped.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Student Registrations Pane -->
            <div class="tab-pane fade p-3" id="student-pane" role="tabpanel" aria-labelledby="student-tab" tabindex="0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-secondary">Current Student Enrollments</h6>
                    <input type="text" id="live-search-input-student" class="form-control form-control-custom w-auto py-1" style="font-size: 0.85rem;" placeholder="Filter enrollments...">
                </div>
                <div class="table-responsive">
                    <table class="table custom-table table-hover align-middle mb-0" id="searchable-table-student">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Email</th>
                                <th>Enrolled Course</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($studentRegistrations) > 0): ?>
                                <?php foreach ($studentRegistrations as $sr): ?>
                                    <tr>
                                        <td><span class="fw-bold text-dark"><?= e($sr['student_name']) ?></span></td>
                                        <td><span class="text-secondary small"><?= e($sr['student_email']) ?></span></td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success badge-custom text-uppercase me-2 font-monospace">
                                                <?= e($sr['course_code']) ?>
                                            </span>
                                            <span class="small text-secondary"><?= e($sr['course_name']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>/admin/assignments.php?action=remove_student&id=<?= (int)$sr['id'] ?>&csrf_token=<?= generate_csrf_token() ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-3" 
                                               onclick="return confirmDelete('Are you sure you want to unregister <?= e($sr['student_name']) ?> from course <?= e($sr['course_code']) ?>?');"
                                               title="Remove Registration">
                                                <i class="bi bi-trash"></i> Unregister
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-secondary">No students enrolled in courses yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Custom Filter Script for Student Tab -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchStudent = document.getElementById("live-search-input-student");
    const tableStudent = document.getElementById("searchable-table-student");
    
    if (searchStudent && tableStudent) {
        searchStudent.addEventListener("input", function(e) {
            const query = e.target.value.toLowerCase().trim();
            const rows = tableStudent.querySelectorAll("tbody tr");
            rows.forEach(function(row) {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(query) ? "" : "none";
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

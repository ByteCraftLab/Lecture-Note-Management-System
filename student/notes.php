<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\student\notes.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction - student only
require_role('student');

$pageTitle = "Lecture Materials - EduNotes Portal";

$studentId = (int) $_SESSION['user_id'];

// Retrieve lists of enrolled courses to build the filter options and limit queries
$myCoursesStmt = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name 
    FROM student_courses sc
    JOIN courses c ON sc.course_id = c.id
    WHERE sc.student_id = ?
    ORDER BY c.course_code ASC
");
$myCoursesStmt->execute([$studentId]);
$myCourses = $myCoursesStmt->fetchAll();
$enrolledCourseIds = array_column($myCourses, 'id');

// Search & Filter options
$search = trim($_GET['search'] ?? '');
$courseFilter = (int) ($_GET['course_filter'] ?? 0);

$notesList = [];
$totalPages = 1;
$page = (int) ($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// If student is registered to at least one course, run the notes fetch
if (count($enrolledCourseIds) > 0) {
    $params = [];
    $queryStr = "
        SELECT n.*, c.course_code, c.course_name, l.name as lecturer_name 
        FROM lecture_notes n
        JOIN courses c ON n.course_id = c.id
        JOIN users l ON n.lecturer_id = l.id
        WHERE n.course_id IN (" . implode(',', array_map('intval', $enrolledCourseIds)) . ")
    ";
    
    $countQueryStr = "
        SELECT COUNT(*) 
        FROM lecture_notes n
        WHERE n.course_id IN (" . implode(',', array_map('intval', $enrolledCourseIds)) . ")
    ";
    
    // Title/Desc search condition
    if ($search !== '') {
        $queryStr .= " AND (n.title LIKE :search OR n.description LIKE :search)";
        $countQueryStr .= " AND (n.title LIKE :search OR n.description LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }
    
    // Custom course filter selected
    if ($courseFilter > 0) {
        if (in_array($courseFilter, $enrolledCourseIds)) {
            $queryStr .= " AND n.course_id = :course_id";
            $countQueryStr .= " AND n.course_id = :course_id";
            $params['course_id'] = $courseFilter;
        } else {
            // Student selected a course they aren't registered in (force no results)
            $queryStr .= " AND 1=0";
            $countQueryStr .= " AND 1=0";
        }
    }
    
    // Count records
    $countStmt = $pdo->prepare($countQueryStr);
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $limit);
    if ($totalPages < 1) $totalPages = 1;
    
    // Fetch query results
    $queryStr .= " ORDER BY n.created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($queryStr);
    
    foreach ($params as $key => $val) {
        if ($key === 'course_id') {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':' . $key, $val);
        }
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $notesList = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/dashboard.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Lecture Notes</li>
        </ol>
    </nav>

    <!-- Search & Filter Options bar -->
    <div class="glass-card p-4 mb-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-md-5">
                <h4 class="fw-bold mb-0"><i class="bi bi-journal-text text-primary me-2"></i>Study Material Directories</h4>
                <p class="text-secondary small mb-0">Browse and download PDF files for your enrolled classes.</p>
            </div>
            <div class="col-12 col-md-7">
                <form action="<?= BASE_URL ?>/student/notes.php" method="GET" class="d-flex gap-2">
                    <input type="text" name="search" id="live-search-input" class="form-control form-control-custom" placeholder="Search titles, sql, web..." value="<?= e($search) ?>">
                    
                    <select name="course_filter" class="form-select form-select-custom w-auto" onchange="this.form.submit()">
                        <option value="">All My Courses</option>
                        <?php foreach ($myCourses as $crs): ?>
                            <option value="<?= (int)$crs['id'] ?>" <?= $courseFilter === $crs['id'] ? 'selected' : '' ?>>
                                <?= e($crs['course_code']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <?php if ($search !== '' || $courseFilter > 0): ?>
                        <a href="<?= BASE_URL ?>/student/notes.php" class="btn btn-outline-secondary rounded-3"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Notes Display Registry -->
    <div class="glass-card p-0 mb-4">
        <div class="table-responsive">
            <table class="table custom-table table-hover align-middle mb-0" id="searchable-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Course</th>
                        <th>Lecture Slide Title & Details</th>
                        <th>Uploaded By</th>
                        <th>Published Date</th>
                        <th class="text-end" style="width: 150px;">Downloads</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($notesList) > 0): ?>
                        <?php foreach ($notesList as $note): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-success-subtle text-success badge-custom text-uppercase font-monospace d-block text-center py-2" style="font-size: 0.8rem;">
                                        <?= e($note['course_code']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark d-block"><?= e($note['title']) ?></span>
                                    <small class="text-secondary d-block" style="font-size: 0.8rem;"><?= e($note['description']) ?></small>
                                </td>
                                <td>
                                    <span class="small text-muted"><i class="bi bi-person me-1"></i><?= e($note['lecturer_name']) ?></span>
                                </td>
                                <td class="text-secondary small">
                                    <?= date('M d, Y H:i', strtotime($note['created_at'])) ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-3">
                                        <span class="text-muted small font-monospace"><i class="bi bi-download me-1"></i><?= (int)$note['download_count'] ?></span>
                                        <a href="<?= BASE_URL ?>/download.php?file=<?= urlencode($note['filename']) ?>" class="btn btn-sm btn-primary-custom px-3 py-1.5" style="font-size: 0.8rem;">
                                            <i class="bi bi-arrow-down-circle-fill me-1"></i>Download
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">
                                <i class="bi bi-file-earmark-x fs-2 mb-2 d-block"></i>
                                <?php if (count($enrolledCourseIds) === 0): ?>
                                    You are not registered in any course. Thus, no lecture notes are available.
                                <?php else: ?>
                                    No matching study materials found.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <div class="card-footer border-top bg-light bg-opacity-25 px-4 py-3">
                <nav aria-label="Notes pagination">
                    <ul class="pagination pagination-sm justify-content-end mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/student/notes.php?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><i class="bi bi-chevron-left"></i></a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                <a class="page-link" href="<?= BASE_URL ?>/student/notes.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= BASE_URL ?>/student/notes.php?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&course_filter=<?= $courseFilter ?>"><i class="bi bi-chevron-right"></i></a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

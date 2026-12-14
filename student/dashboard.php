<?php
// student/dashboard.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('student');

$pageTitle = "Student Dashboard — EduNotes Portal";
require_once __DIR__ . '/../includes/header.php';

$studentId = (int) $_SESSION['user_id'];

// Enrolled courses count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM student_courses WHERE student_id = ?");
$stmt->execute([$studentId]);
$enrolledCoursesCount = (int) $stmt->fetchColumn();

// Available notes count
$stmt2 = $pdo->prepare("
    SELECT COUNT(*)
    FROM lecture_notes n
    JOIN student_courses sc ON n.course_id = sc.course_id
    WHERE sc.student_id = ?
");
$stmt2->execute([$studentId]);
$availableNotesCount = (int) $stmt2->fetchColumn();

// Enrolled courses list
$stmt3 = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name,
           (SELECT COUNT(*) FROM lecture_notes WHERE course_id = c.id) as course_notes_count
    FROM student_courses sc
    JOIN courses c ON sc.course_id = c.id
    WHERE sc.student_id = ?
    ORDER BY c.course_code ASC
");
$stmt3->execute([$studentId]);
$myCoursesList = $stmt3->fetchAll();

// Recent notes for student's courses
$stmt4 = $pdo->prepare("
    SELECT n.*, c.course_code, c.course_name, l.name as lecturer_name
    FROM lecture_notes n
    JOIN courses c ON n.course_id = c.id
    JOIN student_courses sc ON n.course_id = sc.course_id
    JOIN users l ON n.lecturer_id = l.id
    WHERE sc.student_id = ?
    ORDER BY n.created_at DESC
    LIMIT 6
");
$stmt4->execute([$studentId]);
$recentNotes = $stmt4->fetchAll();
?>

<div class="container-fluid px-0">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><i class="bi bi-house-door-fill me-1"></i>Dashboard</li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start mb-4 page-header">
        <div>
            <h3>Hello, <?= e($_SESSION['user_name'] ?? 'Student') ?>! 👋</h3>
            <p>Browse and download your course lecture materials below.</p>
        </div>
        <a href="<?= BASE_URL ?>/student/notes.php" class="btn-primary-custom d-none d-md-inline-flex">
            <i class="bi bi-journal-text"></i> Browse Notes
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="stat-card">
                <div class="stat-icon indigo"><i class="bi bi-mortarboard-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Enrolled Courses</div>
                    <div class="stat-value" data-count="<?= $enrolledCoursesCount ?>"><?= $enrolledCoursesCount ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="stat-card">
                <div class="stat-icon emerald"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Available Notes</div>
                    <div class="stat-value" data-count="<?= $availableNotesCount ?>"><?= $availableNotesCount ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses + Latest Materials -->
    <div class="row g-4">

        <!-- My Courses -->
        <div class="col-12 col-lg-7">
            <div class="glass-card p-4 h-100">
                <div class="section-title mb-1">
                    <i class="bi bi-book"></i> My Enrolled Courses
                </div>
                <p style="font-size:0.83rem;color:var(--text-secondary);margin-bottom:1.25rem;">
                    Courses you are currently registered in this semester.
                </p>

                <?php if ($myCoursesList): ?>
                    <div class="row g-3">
                        <?php foreach ($myCoursesList as $course): ?>
                            <div class="col-12 col-sm-6">
                                <div class="course-card">
                                    <span class="course-code-badge badge-custom badge-success mb-2">
                                        <?= e($course['course_code']) ?>
                                    </span>
                                    <h6 class="fw-bold mb-1 text-truncate" title="<?= e($course['course_name']) ?>"
                                        style="color:var(--text-primary);">
                                        <?= e($course['course_name']) ?>
                                    </h6>
                                    <p style="font-size:0.8rem;color:var(--text-muted);flex:1;margin-bottom:0.75rem;">
                                        <i class="bi bi-file-earmark-pdf me-1"></i>
                                        <?= $course['course_notes_count'] ?> note<?= $course['course_notes_count'] != 1 ? 's' : '' ?> available
                                    </p>
                                    <a href="<?= BASE_URL ?>/student/notes.php?course_filter=<?= (int)$course['id'] ?>"
                                       class="btn btn-sm btn-outline-success w-100">
                                        <i class="bi bi-search me-1"></i>View Notes
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" style="color:var(--text-muted);">
                        <i class="bi bi-journal-x" style="font-size:2.5rem;display:block;margin-bottom:0.75rem;opacity:0.45;"></i>
                        <p class="mb-0 fw-semibold">Not enrolled in any courses yet.</p>
                        <small>Contact the administration office for enrollment assistance.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Latest Lecture Materials -->
        <div class="col-12 col-lg-5">
            <div class="glass-card p-4 h-100">
                <div class="section-title mb-3">
                    <i class="bi bi-clock-history"></i> Latest Materials
                </div>

                <?php if ($recentNotes): ?>
                    <div style="font-size:0.85rem;">
                        <?php foreach ($recentNotes as $note): ?>
                            <div class="py-2 border-bottom" style="border-color:var(--border-color)!important;">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <span class="badge-custom badge-neutral" style="font-size:0.68rem;"><?= e($note['course_code']) ?></span>
                                    <span style="font-size:0.74rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($note['created_at'])) ?></span>
                                </div>
                                <div class="fw-semibold mb-1" style="color:var(--text-primary);"><?= e($note['title']) ?></div>
                                <?php if ($note['description']): ?>
                                    <p class="text-truncate mb-2" style="font-size:0.8rem;color:var(--text-secondary);max-width:100%;"><?= e($note['description']) ?></p>
                                <?php endif; ?>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span style="font-size:0.78rem;color:var(--text-muted);">
                                        <i class="bi bi-person-fill me-1"></i><?= e($note['lecturer_name']) ?>
                                    </span>
                                    <a href="<?= BASE_URL ?>/download.php?file=<?= urlencode($note['filename']) ?>"
                                       class="btn-primary-custom" style="padding:0.35rem 0.8rem;font-size:0.77rem;">
                                        <i class="bi bi-download"></i> Download
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" style="color:var(--text-muted);">
                        <i class="bi bi-file-earmark-pdf" style="font-size:2.5rem;display:block;margin-bottom:0.75rem;opacity:0.4;"></i>
                        <p class="mb-0 fw-semibold">No notes available yet.</p>
                        <small>Notes will appear here once your lecturers upload them.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

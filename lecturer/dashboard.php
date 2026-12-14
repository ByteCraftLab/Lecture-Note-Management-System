<?php
// lecturer/dashboard.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('lecturer');

$pageTitle = "Lecturer Dashboard — EduNotes Portal";
require_once __DIR__ . '/../includes/header.php';

$lecturerId = (int) $_SESSION['user_id'];

// Stats
$assignedCoursesCount = (int) $pdo->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?")
    ->execute([$lecturerId]) ? $pdo->query("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = $lecturerId")->fetchColumn() : 0;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?");
$stmt->execute([$lecturerId]);
$assignedCoursesCount = (int) $stmt->fetchColumn();

$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM lecture_notes WHERE lecturer_id = ?");
$stmt2->execute([$lecturerId]);
$uploadedNotesCount = (int) $stmt2->fetchColumn();

$stmt3 = $pdo->prepare("SELECT SUM(download_count) FROM lecture_notes WHERE lecturer_id = ?");
$stmt3->execute([$lecturerId]);
$totalDownloadsCount = (int) $stmt3->fetchColumn();

// Assigned courses
$stmt4 = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name, c.created_at,
           (SELECT COUNT(*) FROM lecture_notes WHERE course_id = c.id AND lecturer_id = ?) as notes_count
    FROM lecturer_courses lc
    JOIN courses c ON lc.course_id = c.id
    WHERE lc.lecturer_id = ?
    ORDER BY c.course_code ASC
");
$stmt4->execute([$lecturerId, $lecturerId]);
$assignedCourses = $stmt4->fetchAll();

// Recent uploads
$stmt5 = $pdo->prepare("
    SELECT n.*, c.course_code, c.course_name
    FROM lecture_notes n
    JOIN courses c ON n.course_id = c.id
    WHERE n.lecturer_id = ?
    ORDER BY n.created_at DESC
    LIMIT 6
");
$stmt5->execute([$lecturerId]);
$recentUploads = $stmt5->fetchAll();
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
            <h3>Welcome, <?= e($_SESSION['user_name'] ?? 'Instructor') ?>!</h3>
            <p>Manage your courses, upload notes, and track student engagement.</p>
        </div>
        <a href="<?= BASE_URL ?>/lecturer/notes.php?action=create" class="btn-primary-custom d-none d-md-inline-flex">
            <i class="bi bi-cloud-upload-fill"></i> Upload Notes
        </a>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-icon indigo"><i class="bi bi-book-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Assigned Courses</div>
                    <div class="stat-value" data-count="<?= $assignedCoursesCount ?>"><?= $assignedCoursesCount ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-icon sky"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Uploaded Notes</div>
                    <div class="stat-value" data-count="<?= $uploadedNotesCount ?>"><?= $uploadedNotesCount ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-icon emerald"><i class="bi bi-cloud-arrow-down-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total Downloads</div>
                    <div class="stat-value" data-count="<?= $totalDownloadsCount ?>"><?= $totalDownloadsCount ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Course Load + Recent Uploads -->
    <div class="row g-4">

        <!-- My Courses -->
        <div class="col-12 col-lg-7">
            <div class="glass-card p-4 h-100">
                <div class="section-title mb-1">
                    <i class="bi bi-collection-play-fill"></i> My Course Load
                </div>
                <p style="font-size:0.83rem;color:var(--text-secondary);margin-bottom:1.25rem;">
                    Courses assigned to you. Click a course to manage its notes.
                </p>

                <?php if ($assignedCourses): ?>
                    <div class="row g-3">
                        <?php foreach ($assignedCourses as $course): ?>
                            <div class="col-12 col-sm-6">
                                <div class="course-card">
                                    <span class="course-code-badge badge-custom badge-primary mb-2">
                                        <?= e($course['course_code']) ?>
                                    </span>
                                    <h6 class="fw-bold mb-1 text-truncate" title="<?= e($course['course_name']) ?>"
                                        style="color:var(--text-primary);">
                                        <?= e($course['course_name']) ?>
                                    </h6>
                                    <p style="font-size:0.8rem;color:var(--text-muted);flex:1;margin-bottom:0.75rem;">
                                        <i class="bi bi-file-text me-1"></i><?= $course['notes_count'] ?> note<?= $course['notes_count'] != 1 ? 's' : '' ?>
                                    </p>
                                    <a href="<?= BASE_URL ?>/lecturer/notes.php?course_id=<?= (int)$course['id'] ?>"
                                       class="btn btn-sm btn-outline-primary w-100">
                                        <i class="bi bi-folder2-open me-1"></i>Manage Notes
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" style="color:var(--text-muted);">
                        <i class="bi bi-journal-x" style="font-size:2.5rem;display:block;margin-bottom:0.75rem;opacity:0.5;"></i>
                        <p class="mb-0">You are not assigned to any courses yet.</p>
                        <small>Contact the administrator for course assignment.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Uploads -->
        <div class="col-12 col-lg-5">
            <div class="glass-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0">
                        <i class="bi bi-history"></i> Recent Uploads
                    </div>
                    <a href="<?= BASE_URL ?>/lecturer/notes.php?action=create"
                       class="btn-primary-custom d-md-none" style="padding:0.4rem 0.8rem;font-size:0.8rem;">
                        <i class="bi bi-plus-lg"></i> Upload
                    </a>
                </div>

                <?php if ($recentUploads): ?>
                    <div style="font-size:0.85rem;">
                        <?php foreach ($recentUploads as $upload): ?>
                            <div class="d-flex align-items-start gap-3 py-2 border-bottom" style="border-color:var(--border-color)!important;">
                                <div style="width:36px;height:36px;border-radius:8px;background:rgba(244,63,94,0.1);color:#f43f5e;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </div>
                                <div class="flex-1 min-w-0" style="flex:1;min-width:0;">
                                    <div class="fw-semibold text-truncate mb-0" style="max-width:100%;color:var(--text-primary);">
                                        <?= e($upload['title']) ?>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="badge-custom badge-neutral" style="font-size:0.68rem;"><?= e($upload['course_code']) ?></span>
                                        <span style="font-size:0.75rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($upload['created_at'])) ?></span>
                                    </div>
                                </div>
                                <span class="badge-custom badge-success" style="flex-shrink:0;font-size:0.72rem;">
                                    <i class="bi bi-download"></i> <?= (int)$upload['download_count'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5" style="color:var(--text-muted);">
                        <i class="bi bi-file-earmark-pdf" style="font-size:2.5rem;display:block;margin-bottom:0.75rem;opacity:0.4;"></i>
                        <p class="mb-1">No notes uploaded yet.</p>
                        <a href="<?= BASE_URL ?>/lecturer/notes.php?action=create" class="btn-primary-custom" style="font-size:0.82rem;padding:0.5rem 1.1rem;">
                            <i class="bi bi-cloud-upload-fill"></i> Upload First Note
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

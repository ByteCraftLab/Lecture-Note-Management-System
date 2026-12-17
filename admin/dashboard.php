<?php
// admin/dashboard.php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('admin');

$pageTitle = "Admin Dashboard — EduNotes Portal";
require_once __DIR__ . '/../includes/header.php';

// Fetch dashboard stats
$totalUsers     = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalLecturers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'lecturer'")->fetchColumn();
$totalStudents  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalCourses   = (int) $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalNotes     = (int) $pdo->query("SELECT COUNT(*) FROM lecture_notes")->fetchColumn();

// Recent activity logs
$recentLogs = $pdo->query("
    SELECT l.*, u.name as user_name, u.role as user_role
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 8
")->fetchAll();

// Chart data: notes per course
$courseChartData = $pdo->query("
    SELECT c.course_code, COUNT(n.id) as note_count
    FROM courses c
    LEFT JOIN lecture_notes n ON c.id = n.course_id
    GROUP BY c.id
    ORDER BY note_count DESC
    LIMIT 6
")->fetchAll();

$courseLabels = $courseCounts = [];
foreach ($courseChartData as $row) {
    $courseLabels[] = $row['course_code'];
    $courseCounts[] = (int) $row['note_count'];
}
if (empty($courseLabels)) { $courseLabels = ['No Courses']; $courseCounts = [0]; }
?>

<div class="container-fluid px-0">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active" aria-current="page">
                <i class="bi bi-house-door-fill me-1"></i>Dashboard
            </li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start mb-4 page-header">
        <div>
            <h3>System Overview</h3>
            <p>Welcome, Administrator. Here is a real-time summary of the university portal.</p>
        </div>
        <div class="page-badge d-none d-md-block">
            <i class="bi bi-clock me-1"></i><?= date('M d, Y — H:i') ?>
        </div>
    </div>

    <!-- Stats Grid (4 cards) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon indigo"><i class="bi bi-people-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value" data-count="<?= $totalUsers ?>"><?= $totalUsers ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon sky"><i class="bi bi-person-workspace"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Lecturers</div>
                    <div class="stat-value" data-count="<?= $totalLecturers ?>"><?= $totalLecturers ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon emerald"><i class="bi bi-mortarboard-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Students</div>
                    <div class="stat-value" data-count="<?= $totalStudents ?>"><?= $totalStudents ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-icon amber"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Active Courses</div>
                    <div class="stat-value" data-count="<?= $totalCourses ?>"><?= $totalCourses ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Second Row: Notes repo + Chart -->
    <div class="row g-4 mb-4">
        <!-- Notes Repository Card -->
        <div class="col-12 col-md-4">
            <div class="glass-card p-4 h-100 text-center d-flex flex-column justify-content-center align-items-center">
                <div class="stat-icon rose mb-3" style="width:72px;height:72px;border-radius:50%;font-size:1.8rem;">
                    <i class="bi bi-file-earmark-arrow-up-fill"></i>
                </div>
                <h5 class="fw-bold mb-1" style="font-family:'Outfit',sans-serif;">Notes Repository</h5>
                <p class="mb-3" style="font-size:0.85rem;color:var(--text-secondary);">
                    Total PDF files uploaded by lecturers across all courses.
                </p>
                <div class="stat-value mb-2" data-count="<?= $totalNotes ?>"><?= $totalNotes ?></div>
                <span class="badge-custom badge-primary">PDF Files</span>
            </div>
        </div>

        <!-- Chart Card -->
        <div class="col-12 col-md-8">
            <div class="glass-card p-4 h-100">
                <div class="section-title">
                    <i class="bi bi-bar-chart-line-fill"></i>
                    Notes Distribution by Course
                </div>
                <div style="position:relative;height:220px;width:100%;">
                    <canvas id="notesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Audit Logs + Quick Tasks -->
    <div class="row g-4">
        <!-- Audit Logs -->
        <div class="col-12 col-lg-8">
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0">
                        <i class="bi bi-journal-text"></i> Audit Trail
                    </div>
                    <span class="badge-custom badge-success">
                        <i class="bi bi-circle-fill" style="font-size:0.5rem;"></i> Live
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:0.83rem;" id="audit-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentLogs): ?>
                                <?php foreach ($recentLogs as $log):
                                    $action = $log['action'];
                                    $badgeClass = 'badge-neutral';
                                    if (str_contains($action, 'Login') || str_contains($action, 'Regist')) $badgeClass = 'badge-success';
                                    elseif (str_contains($action, 'Delete') || str_contains($action, 'Failed') || str_contains($action, 'Timeout')) $badgeClass = 'badge-danger';
                                    elseif (str_contains($action, 'Create') || str_contains($action, 'Update') || str_contains($action, 'Upload')) $badgeClass = 'badge-primary';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-initials" style="width:28px;height:28px;font-size:0.7rem;">
                                                <?= strtoupper(substr($log['user_name'] ?? 'S', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="fw-semibold text-truncate" style="max-width:90px;"><?= e($log['user_name'] ?? 'System') ?></div>
                                                <div style="font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;"><?= e($log['user_role'] ?? 'guest') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge-custom <?= $badgeClass ?>"><?= e($action) ?></span></td>
                                    <td class="text-truncate" style="max-width:160px;color:var(--text-secondary);" title="<?= e($log['details']) ?>"><?= e($log['details']) ?></td>
                                    <td style="font-size:0.75rem;color:var(--text-muted);font-family:monospace;"><?= e($log['ip_address']) ?></td>
                                    <td style="font-size:0.75rem;color:var(--text-muted);"><?= date('M d, H:i', strtotime($log['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4" style="color:var(--text-muted);">No activity logs yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-12 col-lg-4">
            <div class="glass-card p-4 h-100">
                <div class="section-title mb-3">
                    <i class="bi bi-sliders"></i> Quick Actions
                </div>

                <a href="<?= BASE_URL ?>/admin/users.php?action=create" class="quick-action-item">
                    <div class="quick-action-icon indigo" style="background:var(--primary-light);color:var(--primary);">
                        <i class="bi bi-person-plus-fill"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="font-size:0.875rem;">Register User</div>
                        <div style="font-size:0.78rem;color:var(--text-muted);">Add a lecturer or student account</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="color:var(--text-muted);font-size:0.8rem;"></i>
                </a>

                <a href="<?= BASE_URL ?>/admin/courses.php?action=create" class="quick-action-item">
                    <div class="quick-action-icon" style="background:rgba(16,185,129,0.1);color:var(--accent-emerald);">
                        <i class="bi bi-file-earmark-plus-fill"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="font-size:0.875rem;">Create Course</div>
                        <div style="font-size:0.78rem;color:var(--text-muted);">Add new course with code</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="color:var(--text-muted);font-size:0.8rem;"></i>
                </a>

                <a href="<?= BASE_URL ?>/admin/assignments.php" class="quick-action-item">
                    <div class="quick-action-icon" style="background:rgba(245,158,11,0.1);color:var(--accent-amber);">
                        <i class="bi bi-link-45deg"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="font-size:0.875rem;">Assign Registrations</div>
                        <div style="font-size:0.78rem;color:var(--text-muted);">Map students &amp; lecturers to courses</div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="color:var(--text-muted);font-size:0.8rem;"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark  = document.documentElement.getAttribute('data-theme') === 'dark';
    const primary = '#5b6cf9';
    const gridCol = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.04)';
    const tickCol = isDark ? '#4a5568' : '#94a3b8';

    const ctx = document.getElementById('notesChart').getContext('2d');

    const gradient = ctx.createLinearGradient(0, 0, 0, 220);
    gradient.addColorStop(0,   'rgba(91,108,249,0.85)');
    gradient.addColorStop(1,   'rgba(139,92,246,0.6)');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels:   <?= json_encode($courseLabels) ?>,
            datasets: [{
                label: 'Uploaded Notes',
                data:  <?= json_encode($courseCounts) ?>,
                backgroundColor: gradient,
                borderColor: 'rgba(91,108,249,0.9)',
                borderWidth: 1,
                borderRadius: 10,
                barThickness: 36,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: isDark ? '#0e1521' : '#fff',
                    titleColor: isDark ? '#f0f6ff' : '#0f172a',
                    bodyColor:  isDark ? '#8b949e' : '#475569',
                    borderColor: isDark ? 'rgba(139,148,158,0.12)' : 'rgba(148,163,184,0.25)',
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: {
                        label: ctx => ` ${ctx.parsed.y} note${ctx.parsed.y !== 1 ? 's' : ''}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, color: tickCol, font: { size: 11 } },
                    grid:  { color: gridCol }
                },
                x: {
                    ticks: { color: tickCol, font: { size: 11 } },
                    grid:  { display: false }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

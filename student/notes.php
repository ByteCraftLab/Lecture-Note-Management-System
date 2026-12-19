<?php
// student/notes.php — US08: Students browse, filter, and search lecture notes

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// Route restriction — student only
require_role('student');

$pageTitle = "Lecture Notes — EduNotes Portal";
$extraCss  = ['assets/css/student-notes.css'];

$studentId = (int) $_SESSION['user_id'];

// Retrieve enrolled courses with per-course note counts
$myCoursesStmt = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name, COUNT(n.id) AS note_count
    FROM student_courses sc
    JOIN courses c ON sc.course_id = c.id
    LEFT JOIN lecture_notes n ON n.course_id = c.id
    WHERE sc.student_id = :student_id
    GROUP BY c.id, c.course_code, c.course_name
    ORDER BY c.course_code ASC
");
$myCoursesStmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
$myCoursesStmt->execute();
$myCourses = $myCoursesStmt->fetchAll();

$enrolledCourseIds   = [];
$coursesById         = [];
$totalAvailableNotes = 0;

foreach ($myCourses as $crs) {
    $cid = (int) $crs['id'];
    $enrolledCourseIds[] = $cid;
    $coursesById[$cid]   = $crs;
    $totalAvailableNotes += (int) $crs['note_count'];
}

// Parse & sanitize query inputs
$search       = trim((string) ($_GET['search'] ?? ''));
$courseFilter = (int) ($_GET['course_filter'] ?? 0);
$sort         = (string) ($_GET['sort'] ?? 'newest');

$sortLabels = [
    'newest'  => 'Newest First',
    'oldest'  => 'Oldest First',
    'popular' => 'Most Downloaded',
    'title'   => 'Title (A–Z)',
];
if (!array_key_exists($sort, $sortLabels)) {
    $sort = 'newest';
}

switch ($sort) {
    case 'oldest':
        $orderBySql = 'n.created_at ASC, n.id ASC';
        break;
    case 'popular':
        $orderBySql = 'n.download_count DESC, n.created_at DESC';
        break;
    case 'title':
        $orderBySql = 'n.title ASC, n.created_at DESC';
        break;
    case 'newest':
    default:
        $orderBySql = 'n.created_at DESC, n.id DESC';
        break;
}

$notesList           = [];
$totalRecords        = 0;
$totalPages          = 1;
$page                = max(1, (int) ($_GET['page'] ?? 1));
$limit               = 10;
$offset              = 0;
$invalidCourseFilter = false;

if (count($enrolledCourseIds) > 0) {
    $whereClauses = [];
    $params       = [];

    // Scope strictly to student's enrolled courses using distinct placeholders
    $inKeys = [];
    foreach ($enrolledCourseIds as $idx => $cid) {
        $key = ':enrolled_cid_' . $idx;
        $inKeys[] = $key;
        $params[] = ['name' => $key, 'value' => $cid, 'type' => PDO::PARAM_INT];
    }
    $whereClauses[] = 'n.course_id IN (' . implode(', ', $inKeys) . ')';

    // Validate course filter against enrolled courses
    if ($courseFilter > 0) {
        if (in_array($courseFilter, $enrolledCourseIds, true)) {
            $whereClauses[] = 'n.course_id = :filter_course_id';
            $params[] = ['name' => ':filter_course_id', 'value' => $courseFilter, 'type' => PDO::PARAM_INT];
        } else {
            // Unenrolled or invalid course ID — safely return 0 results
            $invalidCourseFilter = true;
            $whereClauses[] = '1 = 0';
        }
    }

    // Full keyword search across title, description, course code, course name, lecturer name
    // Uses distinct named placeholders (required because PDO::ATTR_EMULATE_PREPARES => false)
    if ($search !== '') {
        $likeTerm = '%' . $search . '%';
        $whereClauses[] = '(n.title LIKE :search_title OR n.description LIKE :search_desc OR c.course_code LIKE :search_code OR c.course_name LIKE :search_course OR l.name LIKE :search_lecturer)';
        $params[] = ['name' => ':search_title',    'value' => $likeTerm, 'type' => PDO::PARAM_STR];
        $params[] = ['name' => ':search_desc',     'value' => $likeTerm, 'type' => PDO::PARAM_STR];
        $params[] = ['name' => ':search_code',     'value' => $likeTerm, 'type' => PDO::PARAM_STR];
        $params[] = ['name' => ':search_course',   'value' => $likeTerm, 'type' => PDO::PARAM_STR];
        $params[] = ['name' => ':search_lecturer', 'value' => $likeTerm, 'type' => PDO::PARAM_STR];
    }

    $baseFromSql = "
        FROM lecture_notes n
        JOIN courses c ON n.course_id = c.id
        JOIN users l ON n.lecturer_id = l.id
        WHERE " . implode(' AND ', $whereClauses);

    // Count matching records
    $countStmt = $pdo->prepare("SELECT COUNT(*) {$baseFromSql}");
    foreach ($params as $p) {
        $countStmt->bindValue($p['name'], $p['value'], $p['type']);
    }
    $countStmt->execute();
    $totalRecords = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalRecords / $limit));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $limit;

    // Fetch paginated results
    $dataStmt = $pdo->prepare("
        SELECT n.id, n.course_id, n.lecturer_id, n.title, n.description,
               n.filename, n.download_count, n.created_at,
               c.course_code, c.course_name,
               l.name AS lecturer_name
        {$baseFromSql}
        ORDER BY {$orderBySql}
        LIMIT :limit OFFSET :offset
    ");
    foreach ($params as $p) {
        $dataStmt->bindValue($p['name'], $p['value'], $p['type']);
    }
    $dataStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $notesList = $dataStmt->fetchAll();
}

$hasActiveFilters = ($search !== '' || $courseFilter > 0 || $sort !== 'newest');
$showingCount     = count($notesList);
$rangeStart       = $totalRecords > 0 ? ($offset + 1) : 0;
$rangeEnd         = $offset + $showingCount;

/**
 * Build a clean URL for student/notes.php preserving active filters.
 */
function build_notes_url(array $overrides = []): string {
    global $search, $courseFilter, $sort;
    $query = [
        'search'        => $search,
        'course_filter' => $courseFilter > 0 ? $courseFilter : '',
        'sort'          => $sort !== 'newest' ? $sort : '',
        'page'          => '',
    ];
    foreach ($overrides as $k => $v) {
        $query[$k] = $v;
    }
    $filtered = array_filter($query, static function ($v) {
        return $v !== '' && $v !== null && $v !== 0 && $v !== '0';
    });
    $base = BASE_URL . '/student/notes.php';
    return empty($filtered) ? $base : $base . '?' . http_build_query($filtered);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="sn-page">
    <!-- Breadcrumb -->
    <nav class="sn-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/student/dashboard.php">Dashboard</a>
        <span class="sn-sep" aria-hidden="true">/</span>
        <span class="sn-current" aria-current="page">Lecture Notes</span>
    </nav>

    <!-- Forest-Green Top Search & Filter Bar -->
    <section class="sn-topbar" aria-label="Search and filter lecture notes">
        <form action="<?= BASE_URL ?>/student/notes.php" method="GET" class="sn-topbar-form">
            <div class="sn-search-group">
                <label for="notes-search-input" class="visually-hidden">Search lecture notes</label>
                <input
                    type="text"
                    id="notes-search-input"
                    name="search"
                    class="sn-search-input"
                    placeholder="Search notes, topics, course codes, or lecturers..."
                    value="<?= e($search) ?>"
                    autocomplete="off"
                >
                <i class="bi bi-search sn-search-icon" aria-hidden="true"></i>
            </div>

            <div class="sn-topbar-date" aria-label="Today's date">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <span><?= e(date('l, j F')) ?></span>
            </div>

            <div class="sn-topbar-controls">
                <label for="course-filter-select" class="visually-hidden">Filter by course</label>
                <select
                    id="course-filter-select"
                    name="course_filter"
                    class="sn-topbar-select"
                    onchange="this.form.submit()"
                    aria-label="Filter by course"
                >
                    <option value="">All Courses (<?= (int) $totalAvailableNotes ?>)</option>
                    <?php foreach ($myCourses as $crs): ?>
                        <?php $cid = (int) $crs['id']; ?>
                        <option value="<?= $cid ?>" <?= $courseFilter === $cid ? 'selected' : '' ?>>
                            <?= e($crs['course_code']) ?> — <?= e($crs['course_name']) ?> (<?= (int) $crs['note_count'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="sort-select" class="visually-hidden">Sort notes</label>
                <select
                    id="sort-select"
                    name="sort"
                    class="sn-topbar-select"
                    onchange="this.form.submit()"
                    aria-label="Sort notes"
                >
                    <?php foreach ($sortLabels as $sortKey => $sortLabel): ?>
                        <option value="<?= e($sortKey) ?>" <?= $sort === $sortKey ? 'selected' : '' ?>>
                            <?= e($sortLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="sn-btn-primary">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Page Heading -->
    <div class="sn-header-row">
        <div>
            <h1 class="sn-title">Lecture Notes</h1>
            <p class="sn-subtitle">Browse, filter, and download study materials for your enrolled courses.</p>
        </div>
    </div>

    <!-- Summary Stats -->
    <section class="sn-stats-grid" aria-label="Lecture notes summary">
        <div class="sn-stat-card">
            <div class="sn-stat-icon is-green" aria-hidden="true">
                <i class="bi bi-journal-text"></i>
            </div>
            <div>
                <div class="sn-stat-label">Available Notes</div>
                <div class="sn-stat-value"><?= (int) $totalAvailableNotes ?></div>
            </div>
        </div>

        <div class="sn-stat-card">
            <div class="sn-stat-icon is-orange" aria-hidden="true">
                <i class="bi bi-book"></i>
            </div>
            <div>
                <div class="sn-stat-label">Enrolled Courses</div>
                <div class="sn-stat-value"><?= count($myCourses) ?></div>
            </div>
        </div>

        <div class="sn-stat-card">
            <div class="sn-stat-icon is-neutral" aria-hidden="true">
                <i class="bi bi-funnel"></i>
            </div>
            <div>
                <div class="sn-stat-label">Showing Results</div>
                <div class="sn-stat-value"><?= $showingCount ?> <span style="font-size: 0.9rem; font-weight: 500; color: var(--sn-text-muted);">of <?= $totalRecords ?></span></div>
            </div>
        </div>
    </section>

    <!-- Interactive Course Filter Pills -->
    <?php if (count($myCourses) > 0): ?>
        <section class="sn-pills-panel" aria-label="Filter by enrolled course">
            <div class="sn-pills-header">
                <span class="sn-pills-title">Filter by Course</span>
            </div>
            <div class="sn-pills-list">
                <a
                    href="<?= e(build_notes_url(['course_filter' => '', 'page' => ''])) ?>"
                    class="sn-course-pill <?= $courseFilter === 0 ? 'is-active' : '' ?>"
                >
                    <span class="sn-pill-code">All Courses</span>
                    <span class="sn-pill-count"><?= (int) $totalAvailableNotes ?></span>
                </a>

                <?php foreach ($myCourses as $crs): ?>
                    <?php $cid = (int) $crs['id']; ?>
                    <a
                        href="<?= e(build_notes_url(['course_filter' => $cid, 'page' => ''])) ?>"
                        class="sn-course-pill <?= $courseFilter === $cid ? 'is-active' : '' ?>"
                        title="<?= e($crs['course_code'] . ' — ' . $crs['course_name']) ?>"
                    >
                        <span class="sn-pill-code"><?= e($crs['course_code']) ?></span>
                        <span class="sn-pill-name"><?= e($crs['course_name']) ?></span>
                        <span class="sn-pill-count"><?= (int) $crs['note_count'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Active Filter Chips Summary Bar -->
    <?php if ($hasActiveFilters): ?>
        <div class="sn-active-filters" role="region" aria-label="Active filters">
            <div class="sn-chips-wrap">
                <span class="sn-chips-label">Active filters:</span>

                <?php if ($search !== ''): ?>
                    <span class="sn-chip">
                        <span>Search: "<?= e($search) ?>"</span>
                        <a
                            href="<?= e(build_notes_url(['search' => '', 'page' => ''])) ?>"
                            class="sn-chip-remove"
                            aria-label="Remove search filter"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </span>
                <?php endif; ?>

                <?php if ($courseFilter > 0): ?>
                    <span class="sn-chip">
                        <?php if (isset($coursesById[$courseFilter])): ?>
                            <span>Course: <?= e($coursesById[$courseFilter]['course_code']) ?> — <?= e($coursesById[$courseFilter]['course_name']) ?></span>
                        <?php else: ?>
                            <span>Course: #<?= $courseFilter ?> (Not Enrolled)</span>
                        <?php endif; ?>
                        <a
                            href="<?= e(build_notes_url(['course_filter' => '', 'page' => ''])) ?>"
                            class="sn-chip-remove"
                            aria-label="Remove course filter"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </span>
                <?php endif; ?>

                <?php if ($sort !== 'newest'): ?>
                    <span class="sn-chip">
                        <span>Sort: <?= e($sortLabels[$sort]) ?></span>
                        <a
                            href="<?= e(build_notes_url(['sort' => '', 'page' => ''])) ?>"
                            class="sn-chip-remove"
                            aria-label="Reset sort order"
                        >
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </span>
                <?php endif; ?>
            </div>

            <a href="<?= BASE_URL ?>/student/notes.php" class="sn-clear-all">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                <span>Clear filters</span>
            </a>
        </div>
    <?php endif; ?>

    <!-- Notes Directory or Empty States -->
    <?php if (count($enrolledCourseIds) === 0): ?>
        <section class="sn-empty-card" aria-label="No enrolled courses">
            <div class="sn-empty-icon" aria-hidden="true">
                <i class="bi bi-mortarboard"></i>
            </div>
            <h2 class="sn-empty-title">No Courses Enrolled Yet</h2>
            <p class="sn-empty-text">
                You are not currently registered in any courses. Once your administrator enrolls you in courses, all published lecture notes will appear here.
            </p>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="sn-btn-primary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Back to Dashboard</span>
            </a>
        </section>

    <?php elseif (count($notesList) === 0): ?>
        <section class="sn-empty-card" aria-label="No matching lecture notes">
            <div class="sn-empty-icon" aria-hidden="true">
                <i class="bi bi-file-earmark-search"></i>
            </div>
            <h2 class="sn-empty-title">No Matching Lecture Notes</h2>
            <p class="sn-empty-text">
                <?php if ($invalidCourseFilter): ?>
                    The selected course is not in your enrolled courses list. Clear the filter to browse your available materials.
                <?php elseif ($hasActiveFilters): ?>
                    We couldn't find any lecture notes matching your current search or course filter. Try adjusting your keywords or clearing your filters.
                <?php else: ?>
                    Your lecturers haven't uploaded any lecture notes for your enrolled courses yet. Please check back soon.
                <?php endif; ?>
            </p>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= BASE_URL ?>/student/notes.php" class="sn-btn-primary">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>Clear Filters</span>
                </a>
            <?php endif; ?>
        </section>

    <?php else: ?>
        <section class="sn-notes-list" aria-label="Available lecture notes">
            <?php foreach ($notesList as $note): ?>
                <article class="sn-note-card">
                    <div class="sn-note-main">
                        <div class="sn-note-badges">
                            <span class="sn-course-badge"><?= e($note['course_code']) ?></span>
                            <span class="sn-course-fullname"><?= e($note['course_name']) ?></span>
                            <span class="sn-pdf-badge">
                                <i class="bi bi-file-earmark-pdf-fill" aria-hidden="true"></i>
                                <span>PDF</span>
                            </span>
                        </div>

                        <h2 class="sn-note-title"><?= e($note['title']) ?></h2>

                        <?php if (trim((string) $note['description']) !== ''): ?>
                            <p class="sn-note-desc"><?= e($note['description']) ?></p>
                        <?php endif; ?>

                        <div class="sn-note-meta">
                            <span class="sn-meta-item">
                                <i class="bi bi-person" aria-hidden="true"></i>
                                <span><?= e($note['lecturer_name']) ?></span>
                            </span>
                            <span class="sn-meta-item">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                <span><?= e(date('M j, Y', strtotime($note['created_at']))) ?></span>
                            </span>
                            <span class="sn-meta-item">
                                <i class="bi bi-download" aria-hidden="true"></i>
                                <span><?= (int) $note['download_count'] ?> <?= (int) $note['download_count'] === 1 ? 'download' : 'downloads' ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="sn-note-actions">
                        <a
                            href="<?= BASE_URL ?>/download.php?file=<?= urlencode($note['filename']) ?>"
                            class="sn-download-btn"
                            aria-label="Download <?= e($note['title']) ?>"
                        >
                            <i class="bi bi-cloud-arrow-down-fill" aria-hidden="true"></i>
                            <span>Download PDF</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <!-- Pagination Bar -->
        <nav class="sn-pagination-bar" aria-label="Lecture notes pagination">
            <div class="sn-pagination-info">
                Showing <strong><?= $rangeStart ?>–<?= $rangeEnd ?></strong> of <strong><?= $totalRecords ?></strong> <?= $totalRecords === 1 ? 'note' : 'notes' ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <ul class="sn-pagination-list">
                    <li class="sn-page-item <?= $page <= 1 ? 'is-disabled' : '' ?>">
                        <a
                            class="sn-page-link"
                            href="<?= e(build_notes_url(['page' => max(1, $page - 1)])) ?>"
                            aria-label="Previous page"
                        >
                            <i class="bi bi-chevron-left"></i>
                        </a>
                    </li>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="sn-page-item <?= $page === $i ? 'is-active' : '' ?>">
                            <a
                                class="sn-page-link"
                                href="<?= e(build_notes_url(['page' => $i])) ?>"
                                <?= $page === $i ? 'aria-current="page"' : '' ?>
                            >
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <li class="sn-page-item <?= $page >= $totalPages ? 'is-disabled' : '' ?>">
                        <a
                            class="sn-page-link"
                            href="<?= e(build_notes_url(['page' => min($totalPages, $page + 1)])) ?>"
                            aria-label="Next page"
                        >
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

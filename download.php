<?php
// download.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Check session timeouts
check_session_timeout();

// 1. Enforce login route safety
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    http_response_code(401);
    die("Access Denied: Please log in to download lecture notes.");
}

$filename = (string) ($_GET['file'] ?? '');

// 2. Mitigate Path Traversal (e.g. file=../../etc/passwd)
$cleanFilename = basename($filename);

if ($cleanFilename === '' || $cleanFilename !== $filename || preg_match('/[\x00-\x1F\/\\\\]/', $filename)) {
    http_response_code(400);
    die("Access Denied: Invalid file parameter request.");
}

$notesBaseDir = realpath(__DIR__ . '/uploads/notes');
$filePath = $notesBaseDir ? realpath($notesBaseDir . DIRECTORY_SEPARATOR . $cleanFilename) : false;

// 3. Verify file exists and is strictly inside uploads/notes
if (!$notesBaseDir || !$filePath || strpos($filePath, $notesBaseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($filePath)) {
    http_response_code(404);
    die("Error: The requested physical PDF file does not exist on the server.");
}

// 4. Fetch the note record from DB to verify course association
$stmt = $pdo->prepare("SELECT * FROM lecture_notes WHERE filename = ?");
$stmt->execute([$cleanFilename]);
$note = $stmt->fetch();

if (!$note) {
    http_response_code(404);
    die("Error: File record not indexed in the database registry.");
}

$userId = (int) $_SESSION['user_id'];
$userRole = (string) $_SESSION['user_role'];
$courseId = (int) $note['course_id'];

// 5. Access control logic based on roles
if (!in_array($userRole, ['admin', 'lecturer', 'student'], true)) {
    http_response_code(403);
    die("Security Exception: Unauthorized role.");
} elseif ($userRole === 'student') {
    // Check if the student is registered for the course associated with this file
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM student_courses WHERE student_id = ? AND course_id = ?");
    $checkStmt->execute([$userId, $courseId]);
    if ((int) $checkStmt->fetchColumn() === 0) {
        http_response_code(403);
        die("Security Exception: You are not registered for the course associated with these notes.");
    }
} elseif ($userRole === 'lecturer') {
    // Allow lecturer if they uploaded it OR if they are assigned to teach this course
    if ((int) $note['lecturer_id'] !== $userId) {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ? AND course_id = ?");
        $checkStmt->execute([$userId, $courseId]);
        if ((int) $checkStmt->fetchColumn() === 0) {
            http_response_code(403);
            die("Security Exception: You are not assigned to teach the course associated with these notes.");
        }
    }
}

// 6. Secure counter increment
$updateCounter = $pdo->prepare("UPDATE lecture_notes SET download_count = download_count + 1 WHERE id = ?");
$updateCounter->execute([$note['id']]);

// 7. Log download activity audit trail
log_activity($pdo, $userId, 'Download Note', "Downloaded note ID #{$note['id']} ('{$note['title']}')");

// 8. Send headers and stream file
header('X-Content-Type-Options: nosniff');
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
// Sanitize file title display name
$cleanTitle = trim(preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $note['title']));
$downloadName = ($cleanTitle !== '' ? $cleanTitle : 'lecture_note') . '.pdf';
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

// Clear output buffers to prevent corruption of the PDF file
if (ob_get_level()) {
    ob_end_clean();
}

readfile($filePath);
exit;

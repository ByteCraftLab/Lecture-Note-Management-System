<?php
// C:\Users\LENOVO\.gemini\antigravity-ide\scratch\lecture_notes_portal\download.php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

// Check session timeouts
check_session_timeout();

// 1. Enforce login route safety
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    die("Access Denied: Please log in to download lecture notes.");
}

$filename = $_GET['file'] ?? '';

// 2. Mitigate Path Traversal (e.g. file=../../etc/passwd)
$cleanFilename = basename($filename);

if (empty($cleanFilename) || $cleanFilename !== $filename) {
    die("Access Denied: Invalid file parameter request.");
}

$filePath = __DIR__ . '/uploads/notes/' . $cleanFilename;

// 3. Verify file exists on the server disk
if (!file_exists($filePath) || is_dir($filePath)) {
    die("Error: The requested physical PDF file does not exist on the server.");
}

// 4. Fetch the note record from DB to verify course association
$stmt = $pdo->prepare("SELECT * FROM lecture_notes WHERE filename = ?");
$stmt->execute([$cleanFilename]);
$note = $stmt->fetch();

if (!$note) {
    die("Error: File record not indexed in the database registry.");
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];
$courseId = (int) $note['course_id'];

// 5. Access control logic based on roles
if ($userRole === 'student') {
    // Check if the student is registered for the course associated with this file
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM student_courses WHERE student_id = ? AND course_id = ?");
    $checkStmt->execute([$userId, $courseId]);
    if ((int) $checkStmt->fetchColumn() === 0) {
        die("Security Exception: You are not registered for the course associated with these notes.");
    }
} elseif ($userRole === 'lecturer') {
    // Allow lecturer if they uploaded it OR if they are assigned to teach this course
    if ((int) $note['lecturer_id'] !== $userId) {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ? AND course_id = ?");
        $checkStmt->execute([$userId, $courseId]);
        if ((int) $checkStmt->fetchColumn() === 0) {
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
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
// Sanitize file title display name
$downloadName = preg_replace('/[^A-Za-z0-9_\- ]/', '', $note['title']) . '.pdf';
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

<?php
/**
 * SkillBridge - Authorized Resume Controller
 * Securely streams PDF resumes to authorized users (applicant or administrator).
 * Prevents direct file downloads, path traversal, and unauthorized viewing.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Authentication is mandatory
requireLogin();

$user = currentUser();
$appId = (int)($_GET['id'] ?? 0);

if ($appId <= 0) {
    http_response_code(400);
    die('Invalid application identifier.');
}

$db = getDB();
$stmt = $db->prepare("SELECT id, student_id, resume_file, resume_original_name, resume_size FROM applications WHERE id = ?");
$stmt->execute([$appId]);
$application = $stmt->fetch();

if (!$application) {
    http_response_code(404);
    die('Application record not found.');
}

// Authorization check: Only Platform Admins or the student who submitted this application may view it
$isOwner = ((int)$application['student_id'] === (int)$user['id']);
$isPlatformAdmin = ($user['role'] === 'admin');

if (!$isOwner && !$isPlatformAdmin) {
    http_response_code(403);
    die('Forbidden: You do not have permission to view or download this candidate document.');
}

// Verify physical file on disk
$filename = basename($application['resume_file']);
$filePath = UPLOAD_DIR . $filename;
$realPath = realpath($filePath);
$expectedBase = realpath(UPLOAD_DIR);

// Prevent path traversal
if (!$realPath || strpos($realPath, $expectedBase) !== 0 || !file_exists($realPath)) {
    http_response_code(404);
    die('Resume file not found on disk storage.');
}

// Sanitize download filename
$downloadName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $application['resume_original_name']);
if (!str_ends_with(strtolower($downloadName), '.pdf')) {
    $downloadName .= '.pdf';
}

// Stream PDF file with secure headers
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($realPath));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('X-Content-Type-Options: nosniff');

readfile($realPath);
exit;

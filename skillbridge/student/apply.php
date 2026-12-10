<?php
/**
 * SkillBridge - Internship Application Submission
 * Handles PDF resume upload verification, cover letter intake, and database transaction.
 */

$pageTitle = 'Submit Internship Application';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

$internshipId = (int)($_GET['id'] ?? $_POST['internship_id'] ?? 0);
if ($internshipId <= 0) {
    setFlash('danger', 'Invalid internship specified.');
    redirect('student/internships.php');
}

// 1. Fetch Internship Details
$stmt = $db->prepare("SELECT * FROM internships WHERE id = ?");
$stmt->execute([$internshipId]);
$internship = $stmt->fetch();

if (!$internship) {
    setFlash('danger', 'The selected internship listing does not exist.');
    redirect('student/internships.php');
}

// 2. Validate Application Conditions
$allowApplications = (int)getPortalSetting('allow_applications', '1');
if ($allowApplications !== 1) {
    setFlash('warning', 'The portal is currently in administrative maintenance mode. New applications are temporarily paused.');
    redirect('student/internship-details.php?id=' . $internshipId);
}

if ($internship['status'] !== 'active') {
    setFlash('danger', 'This internship listing is no longer accepting submissions.');
    redirect('student/internship-details.php?id=' . $internshipId);
}

$isDeadlinePassed = (strtotime($internship['deadline']) < strtotime(date('Y-m-d')));
if ($isDeadlinePassed) {
    setFlash('danger', 'The application deadline for this internship has expired.');
    redirect('student/internship-details.php?id=' . $internshipId);
}

// Check Duplicate Application
$checkStmt = $db->prepare("SELECT id FROM applications WHERE internship_id = ? AND student_id = ?");
$checkStmt->execute([$internshipId, $studentId]);
if ($checkStmt->fetch()) {
    setFlash('warning', 'You have already submitted an application for this position.');
    redirect('student/applications.php');
}

$errors = [];
$coverLetter = '';

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $coverLetter = trim($_POST['cover_letter'] ?? '');

    // Validate File Upload
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $errors['resume'] = 'Please select a valid PDF resume file to upload.';
    } else {
        $file = $_FILES['resume'];
        $originalName = basename($file['name']);
        $fileSize = $file['size'];
        $tempPath = $file['tmp_name'];

        // Extension check
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            $errors['resume'] = 'Invalid file extension. Only genuine PDF documents (.pdf) are permitted.';
        }

        // File size check (5 MB)
        if ($fileSize > MAX_RESUME_SIZE_BYTES) {
            $maxMb = MAX_RESUME_SIZE_BYTES / (1024 * 1024);
            $errors['resume'] = "File size exceeds the allowed threshold of {$maxMb} MB.";
        }

        // MIME Type verification using mime_content_type if available or finfo
        if (empty($errors['resume'])) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tempPath);
            finfo_close($finfo);

            if (!in_array($mimeType, ALLOWED_RESUME_MIME_TYPES)) {
                $errors['resume'] = 'Invalid file MIME type (' . htmlspecialchars($mimeType) . '). Only PDF documents are permitted.';
            }
        }
    }

    if (empty($errors)) {
        // Ensure destination directory exists
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }

        // Generate randomized secure filename
        $randomHex = bin2hex(random_bytes(10));
        $generatedFileName = "resume_{$studentId}_{$internshipId}_{$randomHex}.pdf";
        $destinationPath = UPLOAD_DIR . $generatedFileName;

        if (!move_uploaded_file($tempPath, $destinationPath)) {
            $errors['resume'] = 'Failed to store resume securely on server disk. Please check directory permissions.';
        } else {
            try {
                $db->beginTransaction();

                // Insert into applications
                $appInsert = $db->prepare("
                    INSERT INTO applications (internship_id, student_id, cover_letter, resume_file, resume_original_name, resume_size, status, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'Pending', NOW(), NOW())
                ");
                $appInsert->execute([
                    $internshipId,
                    $studentId,
                    $coverLetter ?: null,
                    $generatedFileName,
                    $originalName,
                    $fileSize
                ]);

                $newAppId = (int)$db->lastInsertId();

                // Record initial status history entry
                $histInsert = $db->prepare("
                    INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, notes, created_at)
                    VALUES (?, NULL, 'Pending', ?, 'Application submitted by student candidate.', NOW())
                ");
                $histInsert->execute([$newAppId, $studentId]);

                // Generate in-app student notification
                createNotification(
                    $studentId,
                    'Application Submitted: ' . $internship['title'],
                    'Your application for "' . $internship['title'] . '" at ' . $internship['organization_name'] . ' has been recorded with status Pending.',
                    'student/application-details.php?id=' . $newAppId
                );

                $db->commit();

                setFlash('success', 'Your application for "' . e($internship['title']) . '" was successfully submitted!');
                redirect('student/applications.php');

            } catch (Exception $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                // Cleanup uploaded file on DB failure
                @unlink($destinationPath);
                $errors['general'] = 'An error occurred while saving your application. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= url('student/internships.php') ?>">Internships</a></li>
                <li class="breadcrumb-item"><a href="<?= url('student/internship-details.php?id=' . $internship['id']) ?>"><?= e($internship['title']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Apply</li>
            </ol>
        </nav>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-file-earmark-arrow-up me-2 text-primary"></i>Internship Application Form</h5>
            </div>
            <div class="card-body p-4 p-md-5">

                <!-- Role Summary Box -->
                <div class="p-3 bg-light rounded-3 mb-4 border d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1"><?= e($internship['category']) ?></span>
                        <h5 class="fw-bold text-navy mb-1"><?= e($internship['title']) ?></h5>
                        <div class="text-muted small">
                            <i class="bi bi-building me-1"></i><?= e($internship['organization_name']) ?> &bull;
                            <i class="bi bi-geo-alt me-1"></i><?= e($internship['location']) ?> (<?= e($internship['work_mode']) ?>)
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="text-muted small d-block">Apply Deadline</span>
                        <strong class="text-navy"><?= formatDate($internship['deadline']) ?></strong>
                    </div>
                </div>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div><?= e($errors['general']) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="apply.php?id=<?= $internship['id'] ?>" enctype="multipart/form-data" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="internship_id" value="<?= $internship['id'] ?>">

                    <!-- Resume Upload Field -->
                    <div class="mb-4">
                        <label for="resume" class="form-label fw-semibold">
                            Upload Resume (PDF Format Only) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-file-earmark-pdf-fill text-danger"></i></span>
                            <input type="file" 
                                   class="form-control <?= isset($errors['resume']) ? 'is-invalid' : '' ?>" 
                                   id="resume" 
                                   name="resume" 
                                   accept=".pdf,application/pdf" 
                                   data-max-size="<?= MAX_RESUME_SIZE_BYTES ?>" 
                                   required>
                            <?php if (isset($errors['resume'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors['resume']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-text" id="resume-feedback">
                            Allowed format: <strong class="text-dark">.pdf</strong> only &bull; Maximum allowable size: <strong class="text-dark">5 MB</strong>.
                        </div>
                    </div>

                    <!-- Cover Letter Field -->
                    <div class="mb-4">
                        <label for="cover_letter" class="form-label fw-semibold">Cover Letter / Note to Recruiter (Optional)</label>
                        <textarea class="form-control" 
                                  id="cover_letter" 
                                  name="cover_letter" 
                                  rows="5" 
                                  placeholder="Highlight your relevant course projects, technical interests, and why you are an ideal fit for this role..."><?= e($coverLetter) ?></textarea>
                        <div class="form-text">Share any specific achievements or GitHub project repositories relevant to this internship.</div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="confirm_info" required checked>
                        <label class="form-check-label small text-muted" for="confirm_info">
                            I verify that all academic qualifications and project experiences in my uploaded resume are authentic.
                        </label>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="<?= url('student/internship-details.php?id=' . $internship['id']) ?>" class="btn btn-outline-secondary">
                            &larr; Back to Details
                        </a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-send-check me-1"></i>Submit Application
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

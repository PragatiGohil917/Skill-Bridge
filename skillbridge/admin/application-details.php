<?php
/**
 * SkillBridge - Admin Application Detailed Review & Status Decision
 * Evaluate applicant credentials, view resume, issue status updates, and append internal review notes.
 */

$pageTitle = 'Candidate Dossier & Review';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$appId = (int)($_GET['id'] ?? $_POST['application_id'] ?? 0);
if ($appId <= 0) {
    setFlash('danger', 'Invalid application ID specified.');
    redirect('admin/applications.php');
}

$db = getDB();
$admin = currentUser();

// 1. Fetch Application & Candidate Details
$stmt = $db->prepare("
    SELECT a.*,
           u.id AS user_id, u.full_name AS student_name, u.email AS student_email, u.phone AS student_phone, u.is_active AS student_is_active,
           p.institution, p.degree, p.graduation_year, p.location AS student_location, p.bio, p.portfolio_url, p.linkedin_url,
           i.id AS internship_id, i.title AS internship_title, i.organization_name, i.category, i.location AS internship_location, i.work_mode, i.stipend, i.duration, i.deadline
    FROM applications a
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles p ON u.id = p.user_id
    JOIN internships i ON a.internship_id = i.id
    WHERE a.id = ?
");
$stmt->execute([$appId]);
$application = $stmt->fetch();

if (!$application) {
    setFlash('danger', 'Application record not found.');
    redirect('admin/applications.php');
}

// 2. Fetch Student's Skills
$skillsStmt = $db->prepare("
    SELECT s.name, s.category, ss.proficiency_level
    FROM student_skills ss
    JOIN skills s ON ss.skill_id = s.id
    WHERE ss.student_id = ?
    ORDER BY s.category ASC, s.name ASC
");
$skillsStmt->execute([(int)$application['student_id']]);
$studentSkills = $skillsStmt->fetchAll();

// 3. Handle Status Decision Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    requireValidCsrf();

    $newStatus = trim($_POST['status'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $validStatuses = ['Pending', 'Under Review', 'Accepted', 'Rejected'];

    if (!in_array($newStatus, $validStatuses)) {
        setFlash('danger', 'Invalid status selection.');
    } elseif ($application['status'] === 'Withdrawn') {
        setFlash('danger', 'This application was withdrawn by the candidate and cannot be updated.');
    } else {
        try {
            $db->beginTransaction();

            $prevStatus = $application['status'];

            // Update application
            $updStmt = $db->prepare("UPDATE applications SET status = ?, updated_at = NOW() WHERE id = ?");
            $updStmt->execute([$newStatus, $appId]);

            // Append status history
            $histStmt = $db->prepare("
                INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, notes, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $histStmt->execute([
                $appId,
                $prevStatus,
                $newStatus,
                $admin['id'],
                $notes ?: "Application status updated to {$newStatus} by placement administrator."
            ]);

            // Notify candidate
            $notifMessage = "Your application for \"{$application['internship_title']}\" at {$application['organization_name']} is now marked as {$newStatus}.";
            if (!empty($notes)) {
                $notifMessage .= " Note: {$notes}";
            }

            createNotification(
                (int)$application['student_id'],
                "Application Status Update: {$newStatus}",
                $notifMessage,
                "student/application-details.php?id={$appId}"
            );

            $db->commit();
            setFlash('success', "Application status successfully changed from {$prevStatus} to {$newStatus}!");
            redirect("admin/application-details.php?id={$appId}");

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            setFlash('danger', 'Failed to update application status.');
        }
    }
}

// 4. Fetch Full Status History Timeline
$histStmt = $db->prepare("
    SELECT h.*, u.full_name AS changer_name, u.role AS changer_role
    FROM application_status_history h
    LEFT JOIN users u ON h.changed_by_user_id = u.id
    WHERE h.application_id = ?
    ORDER BY h.created_at ASC
");
$histStmt->execute([$appId]);
$historyEntries = $histStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= url('admin/applications.php') ?>">Applications</a></li>
                <li class="breadcrumb-item active" aria-current="page">Review #<?= $application['id'] ?></li>
            </ol>
        </nav>

        <!-- Position & Candidate Overview Header -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 pb-3 border-bottom mb-4">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><?= e($application['category']) ?></span>
                            <?= getStatusBadge($application['status']) ?>
                        </div>
                        <h3 class="fw-bold text-navy mb-1"><?= e($application['internship_title']) ?></h3>
                        <h6 class="text-secondary mb-0">
                            <i class="bi bi-building me-1 text-primary"></i><?= e($application['organization_name']) ?> &bull;
                            <i class="bi bi-geo-alt me-1 text-danger"></i><?= e($application['internship_location']) ?> (<?= e($application['work_mode']) ?>)
                        </h6>
                    </div>

                    <div class="text-md-end">
                        <span class="text-muted small d-block">Submitted Timestamp</span>
                        <strong class="text-navy"><?= formatDate($application['created_at'], 'M d, Y h:i A') ?></strong>
                        <span class="text-muted small d-block mt-1">Stipend: <?= e($application['stipend']) ?></span>
                    </div>
                </div>

                <!-- Candidate Dossier Box -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-7">
                        <h5 class="fw-bold text-navy mb-3"><i class="bi bi-person-badge me-2 text-primary"></i>Applicant Qualifications</h5>
                        
                        <div class="p-3 bg-light rounded-3 mb-3">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    <?= strtoupper(substr($application['student_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-navy mb-0">
                                        <a href="<?= url('admin/student-details.php?id=' . $application['user_id']) ?>" class="text-navy text-decoration-none">
                                            <?= e($application['student_name']) ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted"><?= e($application['student_email']) ?> &bull; <?= e($application['student_phone'] ?? 'No Phone') ?></small>
                                </div>
                            </div>

                            <div class="small text-secondary pt-2 border-top">
                                <div><strong>College:</strong> <?= e($application['institution'] ?? 'Not Specified') ?></div>
                                <div><strong>Degree:</strong> <?= e($application['degree'] ?? 'Not Specified') ?> &bull; <strong>Graduation:</strong> <?= e($application['graduation_year'] ?? 'N/A') ?></div>
                                <div><strong>City:</strong> <?= e($application['student_location'] ?? 'Not Specified') ?></div>
                            </div>
                        </div>

                        <!-- Bio -->
                        <?php if (!empty($application['bio'])): ?>
                            <div class="mb-3">
                                <label class="small text-muted fw-bold mb-1">Applicant Bio:</label>
                                <p class="small text-secondary mb-0 p-2 bg-light rounded border"><?= e($application['bio']) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Skills -->
                        <label class="small text-muted fw-bold mb-1">Catalogued Skills:</label>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php if (empty($studentSkills)): ?>
                                <span class="small text-muted">No skills assigned to profile.</span>
                            <?php else: ?>
                                <?php foreach ($studentSkills as $sk): ?>
                                    <span class="badge bg-light text-navy border small">
                                        <?= e($sk['name']) ?> (<?= e($sk['proficiency_level']) ?>)
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- External Portfolios -->
                        <?php if (!empty($application['portfolio_url']) || !empty($application['linkedin_url'])): ?>
                            <div class="d-flex gap-2">
                                <?php if (!empty($application['portfolio_url'])): ?>
                                    <a href="<?= e($application['portfolio_url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-globe me-1"></i>Portfolio / GitHub
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($application['linkedin_url'])): ?>
                                    <a href="<?= e($application['linkedin_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-linkedin me-1"></i>LinkedIn
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Resume & Cover Letter Box -->
                    <div class="col-lg-5">
                        <h5 class="fw-bold text-navy mb-3"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>Submitted Resume</h5>
                        <div class="card border bg-light shadow-xs p-3 mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-2"></i>
                                    <div>
                                        <div class="fw-semibold text-navy small text-truncate" style="max-width: 170px;">
                                            <?= e($application['resume_original_name']) ?>
                                        </div>
                                        <small class="text-muted"><?= round($application['resume_size'] / 1024) ?> KB &bull; Verified PDF</small>
                                    </div>
                                </div>
                            </div>
                            <div class="d-grid mt-2">
                                <a href="<?= url('serve-resume.php?id=' . $application['id']) ?>" target="_blank" class="btn btn-primary btn-sm fw-semibold">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>Open Resume in Viewer
                                </a>
                            </div>
                        </div>

                        <!-- Cover Letter -->
                        <?php if (!empty($application['cover_letter'])): ?>
                            <h6 class="fw-bold text-navy mb-2"><i class="bi bi-chat-left-text me-1 text-primary"></i>Candidate Cover Note</h6>
                            <div class="p-3 bg-white rounded border small text-secondary" style="max-height: 180px; overflow-y: auto; white-space: pre-line; line-height: 1.5;">
                                <?= e($application['cover_letter']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Decision & Status Update Form -->
                <div class="p-4 bg-light rounded-3 border mb-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-clipboard-check me-2 text-primary"></i>Update Application Status</h5>

                    <?php if ($application['status'] === 'Withdrawn'): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle me-1"></i>This application was withdrawn by the student candidate. No further status changes can be applied.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="application-details.php?id=<?= $application['id'] ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="application_id" value="<?= $application['id'] ?>">

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="status" class="form-label fw-semibold">Target Candidacy Status <span class="text-danger">*</span></label>
                                    <select name="status" id="status" class="form-select" required>
                                        <option value="Pending" <?= ($application['status'] === 'Pending') ? 'selected' : '' ?>>Pending</option>
                                        <option value="Under Review" <?= ($application['status'] === 'Under Review') ? 'selected' : '' ?>>Under Review</option>
                                        <option value="Accepted" <?= ($application['status'] === 'Accepted') ? 'selected' : '' ?>>Accepted (Offer Extended)</option>
                                        <option value="Rejected" <?= ($application['status'] === 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                                    </select>
                                </div>

                                <div class="col-md-8">
                                    <label for="notes" class="form-label fw-semibold">Internal Review Note / Candidate Feedback</label>
                                    <input type="text" name="notes" id="notes" class="form-control" placeholder="e.g. Cleared technical interview round; offer letter issued.">
                                    <div class="form-text">Recorded in the audit trail and shared with the candidate notification.</div>
                                </div>

                                <div class="col-12 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                        <i class="bi bi-check-circle me-1"></i>Commit Status Update
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Audit History Timeline -->
                <div>
                    <h6 class="fw-bold text-navy mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Status Transition Audit Trail</h6>
                    <div class="timeline ps-4">
                        <?php foreach ($historyEntries as $entry): ?>
                            <div class="timeline-item">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-navy">
                                        Status: <?= getStatusBadge($entry['new_status']) ?>
                                    </strong>
                                    <span class="text-muted small"><?= formatDate($entry['created_at'], 'M d, Y h:i A') ?></span>
                                </div>
                                <?php if (!empty($entry['notes'])): ?>
                                    <p class="text-secondary small mb-1 bg-white p-2 rounded border">
                                        <?= e($entry['notes']) ?>
                                    </p>
                                <?php endif; ?>
                                <small class="text-muted">
                                    Updated by: <strong><?= e($entry['changer_name'] ?? 'System') ?></strong> (<?= e($entry['changer_role'] ?? 'Candidate') ?>)
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

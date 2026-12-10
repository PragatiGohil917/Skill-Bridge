<?php
/**
 * SkillBridge - Student Application Detailed Timeline & Withdrawal
 * Displays application status history audit trail, cover letter, and allows candidate withdrawal.
 */

$pageTitle = 'Application Details & Milestones';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

$appId = (int)($_GET['id'] ?? $_POST['application_id'] ?? 0);
if ($appId <= 0) {
    setFlash('danger', 'Invalid application ID.');
    redirect('student/applications.php');
}

// 1. Fetch Application Record (Enforcing Ownership)
$stmt = $db->prepare("
    SELECT a.*, 
           i.title AS internship_title, 
           i.organization_name, 
           i.category, 
           i.location, 
           i.work_mode, 
           i.stipend, 
           i.duration, 
           i.deadline
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.id = ? AND a.student_id = ?
");
$stmt->execute([$appId, $studentId]);
$application = $stmt->fetch();

if (!$application) {
    setFlash('danger', 'Application record not found or access denied.');
    redirect('student/applications.php');
}

// 2. Handle Application Withdrawal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'withdraw') {
    requireValidCsrf();

    // Check if status is eligible for withdrawal (only Pending or Under Review)
    if (!in_array($application['status'], ['Pending', 'Under Review'])) {
        setFlash('danger', 'This application cannot be withdrawn because it has already reached a finalized status (' . e($application['status']) . ').');
    } else {
        try {
            $db->beginTransaction();

            $prevStatus = $application['status'];

            // Update application status
            $upd = $db->prepare("UPDATE applications SET status = 'Withdrawn', updated_at = NOW() WHERE id = ? AND student_id = ?");
            $upd->execute([$appId, $studentId]);

            // Add history entry
            $hist = $db->prepare("
                INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, notes, created_at)
                VALUES (?, ?, 'Withdrawn', ?, 'Candidate chose to withdraw this application.', NOW())
            ");
            $hist->execute([$appId, $prevStatus, $studentId]);

            // Create confirmation notification
            createNotification(
                $studentId,
                'Application Withdrawn',
                'Your application for "' . $application['internship_title'] . '" has been successfully withdrawn.',
                'student/application-details.php?id=' . $appId
            );

            $db->commit();
            setFlash('info', 'Your application has been withdrawn.');
            redirect('student/application-details.php?id=' . $appId);

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            setFlash('danger', 'Failed to withdraw application. Please try again.');
        }
    }
}

// 3. Fetch Full Status History Audit Trail
$histStmt = $db->prepare("
    SELECT h.*, u.full_name AS reviewer_name, u.role AS reviewer_role
    FROM application_status_history h
    LEFT JOIN users u ON h.changed_by_user_id = u.id
    WHERE h.application_id = ?
    ORDER BY h.created_at ASC
");
$histStmt->execute([$appId]);
$historyEntries = $histStmt->fetchAll();

$isWithdrawable = in_array($application['status'], ['Pending', 'Under Review']);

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
                <li class="breadcrumb-item"><a href="<?= url('student/applications.php') ?>">Applications</a></li>
                <li class="breadcrumb-item active" aria-current="page">Milestones & History</li>
            </ol>
        </nav>

        <!-- Status Overview Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-2"><?= e($application['category']) ?></span>
                        <h3 class="fw-bold text-navy mb-1"><?= e($application['internship_title']) ?></h3>
                        <h6 class="text-secondary mb-0">
                            <i class="bi bi-building me-1 text-primary"></i><?= e($application['organization_name']) ?> &bull;
                            <i class="bi bi-geo-alt me-1 text-danger"></i><?= e($application['location']) ?> (<?= e($application['work_mode']) ?>)
                        </h6>
                    </div>

                    <div class="text-md-end">
                        <span class="small text-muted d-block mb-1">Current Candidacy Status</span>
                        <div class="fs-5"><?= getStatusBadge($application['status']) ?></div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block">Submitted Date</span>
                        <strong class="text-navy"><?= formatDate($application['created_at'], 'M d, Y h:i A') ?></strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block">Last Status Update</span>
                        <strong class="text-navy"><?= timeAgo($application['updated_at']) ?></strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block">Stipend</span>
                        <strong class="text-navy"><?= e($application['stipend']) ?></strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block">Uploaded Resume</span>
                        <a href="<?= url('serve-resume.php?id=' . $application['id']) ?>" target="_blank" class="text-primary text-decoration-none fw-semibold">
                            <i class="bi bi-file-earmark-pdf text-danger me-1"></i><?= e($application['resume_original_name']) ?>
                        </a>
                        <span class="text-muted small d-block">(<?= round($application['resume_size'] / 1024) ?> KB)</span>
                    </div>
                </div>

                <!-- Cover Letter if submitted -->
                <?php if (!empty($application['cover_letter'])): ?>
                    <div class="p-3 bg-light rounded-3 mb-4">
                        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-chat-left-text me-1 text-primary"></i>Your Submitted Cover Letter / Note</h6>
                        <div class="text-secondary small" style="white-space: pre-line; line-height: 1.6;">
                            <?= e($application['cover_letter']) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Status Milestones Audit History -->
                <div class="mb-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Candidacy Progression Milestones</h5>
                    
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
                                    <p class="text-secondary small mb-1 bg-light p-2 rounded border">
                                        <?= e($entry['notes']) ?>
                                    </p>
                                <?php endif; ?>

                                <small class="text-muted">
                                    Updated by: 
                                    <?= ($entry['reviewer_role'] === 'admin') ? '<span class="badge bg-secondary-subtle text-navy">Placement Cell Officer</span>' : 'Student (Self)' ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="pt-4 border-top d-flex justify-content-between align-items-center">
                    <a href="<?= url('student/applications.php') ?>" class="btn btn-outline-secondary">
                        &larr; Back to Applications
                    </a>

                    <?php if ($isWithdrawable): ?>
                        <form method="POST" action="application-details.php?id=<?= $application['id'] ?>" data-confirm="Are you sure you want to withdraw this application? This action cannot be undone.">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="withdraw">
                            <input type="hidden" name="application_id" value="<?= $application['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-x-circle me-1"></i>Withdraw Application
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted small">
                            Status finalized (<?= e($application['status']) ?>)
                        </span>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

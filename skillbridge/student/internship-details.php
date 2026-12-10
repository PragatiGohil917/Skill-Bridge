<?php
/**
 * SkillBridge - Internship Detailed View
 * Displays full role specification, eligibility, required skills, and application entry point.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$internshipId = (int)($_GET['id'] ?? 0);
if ($internshipId <= 0) {
    setFlash('danger', 'Invalid internship ID specified.');
    redirect('student/internships.php');
}

$db = getDB();
$student = currentUser();
$studentId = $student ? (int)$student['id'] : 0;

// Fetch Internship Details
$stmt = $db->prepare("
    SELECT i.*, 
           u.full_name AS creator_name
    FROM internships i
    LEFT JOIN users u ON i.created_by = u.id
    WHERE i.id = ?
");
$stmt->execute([$internshipId]);
$internship = $stmt->fetch();

if (!$internship) {
    setFlash('danger', 'The requested internship listing does not exist.');
    redirect('student/internships.php');
}

$pageTitle = $internship['title'] . ' — ' . $internship['organization_name'];

// Fetch Required Skills
$skillsStmt = $db->prepare("
    SELECT s.name, s.category
    FROM internship_skills isk
    JOIN skills s ON isk.skill_id = s.id
    WHERE isk.internship_id = ?
    ORDER BY s.category ASC, s.name ASC
");
$skillsStmt->execute([$internshipId]);
$requiredSkills = $skillsStmt->fetchAll();

// Check if current student has already applied
$existingApp = null;
if ($studentId > 0) {
    $appStmt = $db->prepare("SELECT id, status, created_at FROM applications WHERE internship_id = ? AND student_id = ?");
    $appStmt->execute([$internshipId, $studentId]);
    $existingApp = $appStmt->fetch();
}

$isDeadlinePassed = (strtotime($internship['deadline']) < strtotime(date('Y-m-d')));
$isActive = ($internship['status'] === 'active');
$canApply = ($isActive && !$isDeadlinePassed && !$existingApp);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <?php if (isStudent()): ?>
        <div class="col-lg-3 col-md-4">
            <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
        </div>
        <div class="col-lg-9 col-md-8">
    <?php else: ?>
        <div class="col-12">
    <?php endif; ?>

        <!-- Breadcrumb navigation -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= url('student/internships.php') ?>">Internships</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($internship['title']) ?></li>
            </ol>
        </nav>

        <!-- Main Details Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                <?= e($internship['category']) ?>
                            </span>
                            <span class="badge bg-secondary-subtle text-navy border px-2 py-1">
                                <?= e($internship['work_mode']) ?>
                            </span>
                            <?php if (!$isActive): ?>
                                <span class="badge bg-danger">Inactive Listing</span>
                            <?php elseif ($isDeadlinePassed): ?>
                                <span class="badge bg-warning text-dark">Deadline Closed</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Actively Hiring</span>
                            <?php endif; ?>
                        </div>

                        <h2 class="fw-bold text-navy mb-1"><?= e($internship['title']) ?></h2>
                        <h5 class="text-secondary mb-0">
                            <i class="bi bi-building me-1 text-primary"></i><?= e($internship['organization_name']) ?>
                            &bull; <i class="bi bi-geo-alt me-1 text-danger"></i><?= e($internship['location']) ?>
                        </h5>
                    </div>

                    <!-- Application CTA Header Box -->
                    <div class="text-md-end flex-shrink-0">
                        <?php if ($existingApp): ?>
                            <div class="text-end">
                                <span class="small text-muted d-block mb-1">Your Submission:</span>
                                <?= getStatusBadge($existingApp['status']) ?>
                                <div class="mt-2">
                                    <a href="<?= url('student/application-details.php?id=' . $existingApp['id']) ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye me-1"></i>Track Application
                                    </a>
                                </div>
                            </div>
                        <?php elseif ($canApply): ?>
                            <?php if (isLoggedIn()): ?>
                                <a href="<?= url('student/apply.php?id=' . $internship['id']) ?>" class="btn btn-primary btn-lg px-4 shadow">
                                    <i class="bi bi-send-check me-2"></i>Apply for Position
                                </a>
                            <?php else: ?>
                                <a href="<?= url('login.php') ?>" class="btn btn-primary btn-lg px-4 shadow">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Apply
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-lg px-4" disabled>
                                <?= $isDeadlinePassed ? 'Deadline Closed' : 'Applications Closed' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <hr class="my-4">

                <!-- Quick Metadata Highlights -->
                <div class="row g-3 p-3 bg-light rounded-3 mb-4">
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block"><i class="bi bi-cash-stack me-1 text-success"></i>Monthly Stipend</span>
                        <strong class="text-navy"><?= e($internship['stipend']) ?></strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block"><i class="bi bi-calendar-event me-1 text-primary"></i>Duration</span>
                        <strong class="text-navy"><?= e($internship['duration']) ?></strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block"><i class="bi bi-people me-1 text-info"></i>Openings</span>
                        <strong class="text-navy"><?= (int)$internship['openings'] ?> Available</strong>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <span class="text-muted small d-block"><i class="bi bi-hourglass-split me-1 text-danger"></i>Apply Deadline</span>
                        <strong class="<?= $isDeadlinePassed ? 'text-danger' : 'text-navy' ?>"><?= formatDate($internship['deadline']) ?></strong>
                    </div>
                </div>

                <!-- Role Description -->
                <div class="mb-4">
                    <h5 class="fw-bold text-navy mb-2"><i class="bi bi-file-text me-2 text-primary"></i>Role Overview & Responsibilities</h5>
                    <div class="text-secondary" style="line-height: 1.7; white-space: pre-line;">
                        <?= e($internship['description']) ?>
                    </div>
                </div>

                <!-- Eligibility Criteria -->
                <div class="mb-4">
                    <h5 class="fw-bold text-navy mb-2"><i class="bi bi-check-circle me-2 text-primary"></i>Eligibility Criteria</h5>
                    <div class="text-secondary" style="line-height: 1.7; white-space: pre-line;">
                        <?= e($internship['eligibility']) ?>
                    </div>
                </div>

                <!-- Required Skills -->
                <div class="mb-4">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-award me-2 text-primary"></i>Required Competencies & Skills</h5>
                    <?php if (empty($requiredSkills)): ?>
                        <span class="text-muted small">No specific prerequisite skills recorded.</span>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($requiredSkills as $rSkill): ?>
                                <span class="badge bg-white text-navy border p-2 px-3 shadow-xs">
                                    <i class="bi bi-check2 text-primary me-1"></i><?= e($rSkill['name']) ?>
                                    <span class="text-muted small ms-1">(<?= e($rSkill['category']) ?>)</span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Bottom Application Section -->
                <div class="pt-4 border-top d-flex justify-content-between align-items-center">
                    <a href="<?= url('student/internships.php') ?>" class="btn btn-outline-secondary">
                        &larr; Back to Listings
                    </a>

                    <?php if ($canApply): ?>
                        <a href="<?= url(isLoggedIn() ? 'student/apply.php?id=' . $internship['id'] : 'login.php') ?>" class="btn btn-primary px-4 fw-semibold">
                            Apply for this Position &rarr;
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

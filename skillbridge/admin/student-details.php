<?php
/**
 * SkillBridge - Admin Student Detailed Dossier
 * Complete view of a student's profile, catalogued skills, and comprehensive application history.
 */

$pageTitle = 'Student Details';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$studentId = (int)($_GET['id'] ?? 0);
if ($studentId <= 0) {
    setFlash('danger', 'Invalid student identifier.');
    redirect('admin/students.php');
}

$db = getDB();

// 1. Fetch Student User & Profile
$stmt = $db->prepare("
    SELECT u.*, 
           p.institution, p.degree, p.graduation_year, p.location, p.bio, p.portfolio_url, p.linkedin_url
    FROM users u
    LEFT JOIN student_profiles p ON u.id = p.user_id
    WHERE u.id = ? AND u.role = 'student'
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('danger', 'Student record not found.');
    redirect('admin/students.php');
}

// 2. Fetch Student Skills
$skillsStmt = $db->prepare("
    SELECT s.name, s.category, ss.proficiency_level
    FROM student_skills ss
    JOIN skills s ON ss.skill_id = s.id
    WHERE ss.student_id = ?
    ORDER BY s.category ASC, s.name ASC
");
$skillsStmt->execute([$studentId]);
$skills = $skillsStmt->fetchAll();

// 3. Fetch Applications submitted by this student
$appsStmt = $db->prepare("
    SELECT a.*, 
           i.title AS internship_title, i.organization_name, i.stipend, i.work_mode
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ?
    ORDER BY a.created_at DESC
");
$appsStmt->execute([$studentId]);
$applications = $appsStmt->fetchAll();

$completionPct = calculateProfileCompletion($studentId);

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
                <li class="breadcrumb-item"><a href="<?= url('admin/students.php') ?>">Students</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($student['full_name']) ?></li>
            </ol>
        </nav>

        <!-- Student Profile Header Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 pb-3 border-bottom mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary text-white fw-bold d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 1.6rem;">
                            <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <h3 class="fw-bold text-navy mb-0"><?= e($student['full_name']) ?></h3>
                            <div class="text-muted small">
                                <i class="bi bi-envelope me-1"></i><?= e($student['email']) ?>
                                <?php if (!empty($student['phone'])): ?>
                                    &bull; <i class="bi bi-telephone me-1"></i><?= e($student['phone']) ?>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= ((int)$student['is_active'] === 1) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> mt-2">
                                <?= ((int)$student['is_active'] === 1) ? 'Active Account' : 'Account Deactivated' ?>
                            </span>
                        </div>
                    </div>

                    <div class="text-md-end">
                        <div class="small text-muted mb-1">Profile Strength: <strong><?= $completionPct ?>%</strong></div>
                        <div class="progress" style="width: 140px; height: 6px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $completionPct ?>%;"></div>
                        </div>
                        <div class="text-muted small mt-2">Joined <?= formatDate($student['created_at']) ?></div>
                    </div>
                </div>

                <!-- Academic Details -->
                <h6 class="fw-bold text-navy mb-3"><i class="bi bi-mortarboard me-2 text-primary"></i>Academic Qualifications</h6>
                <div class="row g-3 p-3 bg-light rounded-3 mb-4">
                    <div class="col-md-5">
                        <span class="text-muted small d-block">Institution / University</span>
                        <strong class="text-navy"><?= e($student['institution'] ?? 'Not Specified') ?></strong>
                    </div>
                    <div class="col-md-4">
                        <span class="text-muted small d-block">Degree Program</span>
                        <strong class="text-navy"><?= e($student['degree'] ?? 'Not Specified') ?></strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted small d-block">Graduation Year</span>
                        <strong class="text-navy"><?= e($student['graduation_year'] ?? 'N/A') ?></strong>
                    </div>
                </div>

                <!-- Bio & Links -->
                <?php if (!empty($student['bio'])): ?>
                    <div class="mb-4">
                        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-card-text me-2 text-primary"></i>Professional Summary</h6>
                        <p class="text-secondary small mb-0" style="line-height: 1.6;"><?= e($student['bio']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($student['portfolio_url']) || !empty($student['linkedin_url'])): ?>
                    <div class="d-flex gap-3 mb-4">
                        <?php if (!empty($student['portfolio_url'])): ?>
                            <a href="<?= e($student['portfolio_url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-globe me-1"></i>Portfolio / GitHub
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($student['linkedin_url'])): ?>
                            <a href="<?= e($student['linkedin_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-linkedin me-1"></i>LinkedIn Profile
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Student Skills -->
                <h6 class="fw-bold text-navy mb-3"><i class="bi bi-award me-2 text-primary"></i>Technical Competencies (<?= count($skills) ?>)</h6>
                <?php if (empty($skills)): ?>
                    <p class="text-muted small">No technical skills assigned to this student profile yet.</p>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <?php foreach ($skills as $sk): ?>
                            <span class="badge bg-light text-navy border p-2 px-3">
                                <strong><?= e($sk['name']) ?></strong>
                                <span class="text-muted ms-1">(<?= e($sk['proficiency_level']) ?>)</span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Application History -->
                <h6 class="fw-bold text-navy mb-3 pt-3 border-top"><i class="bi bi-file-earmark-check me-2 text-primary"></i>Internship Application History (<?= count($applications) ?>)</h6>
                <?php if (empty($applications)): ?>
                    <div class="p-4 bg-light rounded text-center text-muted small">
                        This student has not yet applied to any campus internships.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Role & Company</th>
                                    <th>Submitted On</th>
                                    <th>Status</th>
                                    <th>Resume</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-navy"><?= e($app['internship_title']) ?></strong>
                                            <div class="text-muted small"><?= e($app['organization_name']) ?> &bull; <?= e($app['stipend']) ?></div>
                                        </td>
                                        <td class="small"><?= formatDate($app['created_at']) ?></td>
                                        <td><?= getStatusBadge($app['status']) ?></td>
                                        <td>
                                            <a href="<?= url('serve-resume.php?id=' . $app['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0" style="font-size: 0.78rem;">
                                                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>View PDF
                                            </a>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= url('admin/application-details.php?id=' . $app['id']) ?>" class="btn btn-sm btn-primary py-1">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * SkillBridge - Student Dashboard
 * Displays real student statistics, profile strength, recent internships, and application activities.
 */

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

// Profile completion percentage
$profileCompletion = calculateProfileCompletion($studentId);

// 1. Real Statistics Queries
$availStmt = $db->query("SELECT COUNT(*) FROM internships WHERE status = 'active' AND deadline >= CURRENT_DATE()");
$totalAvailable = (int)$availStmt->fetchColumn();

$totalAppsStmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$totalAppsStmt->execute([$studentId]);
$totalApplications = (int)$totalAppsStmt->fetchColumn();

$pendingStmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('Pending', 'Under Review')");
$pendingStmt->execute([$studentId]);
$pendingApplications = (int)$pendingStmt->fetchColumn();

$acceptedStmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'Accepted'");
$acceptedStmt->execute([$studentId]);
$acceptedApplications = (int)$acceptedStmt->fetchColumn();

// 2. Recent Internships
$recentIntStmt = $db->query("
    SELECT i.*, 
           GROUP_CONCAT(s.name SEPARATOR ', ') AS skills_list
    FROM internships i
    LEFT JOIN internship_skills isk ON i.id = isk.internship_id
    LEFT JOIN skills s ON isk.skill_id = s.id AND s.is_active = 1
    WHERE i.status = 'active' AND i.deadline >= CURRENT_DATE()
    GROUP BY i.id
    ORDER BY i.created_at DESC
    LIMIT 3
");
$recentInternships = $recentIntStmt->fetchAll();

// 3. Recent Application Activity for this Student
$recentAppsStmt = $db->prepare("
    SELECT a.*, i.title AS internship_title, i.organization_name
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    WHERE a.student_id = ?
    ORDER BY a.updated_at DESC
    LIMIT 5
");
$recentAppsStmt->execute([$studentId]);
$recentApplications = $recentAppsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="col-lg-9 col-md-8">
        <!-- Welcome Banner -->
        <div class="card shadow-sm border-0 mb-4 bg-navy text-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Welcome back, <?= e($student['full_name']) ?>! 👋</h4>
                    <p class="text-light opacity-90 small mb-0">Your student portal is synced. Review your application milestones and discover new openings.</p>
                </div>
                <div>
                    <a href="<?= url('student/internships.php') ?>" class="btn btn-primary px-3 shadow-sm">
                        <i class="bi bi-search me-1"></i>Discover Openings
                    </a>
                </div>
            </div>
        </div>

        <!-- Profile Completion Alert if incomplete -->
        <?php if ($profileCompletion < 100): ?>
            <div class="alert alert-info border-0 shadow-sm d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-white text-info fw-bold d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; font-size: 0.95rem;">
                        <?= $profileCompletion ?>%
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-navy">Strengthen Your Student Profile</h6>
                        <small class="text-muted">Recruiters favor candidates with complete education details, a short bio, and verified technical skills.</small>
                    </div>
                </div>
                <a href="<?= url('student/profile.php') ?>" class="btn btn-sm btn-outline-primary ms-3">Update Profile</a>
            </div>
        <?php endif; ?>

        <!-- Real Database Metric Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-primary"><?= $totalAvailable ?></div>
                        <div class="stat-label">Available Internships</div>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-navy"><?= $totalApplications ?></div>
                        <div class="stat-label">Total Applications</div>
                    </div>
                    <div class="stat-icon bg-secondary-subtle text-navy">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-warning"><?= $pendingApplications ?></div>
                        <div class="stat-label">In Review / Pending</div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-success"><?= $acceptedApplications ?></div>
                        <div class="stat-label">Accepted Offers</div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Application Activity -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="text-navy"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Application Activity</span>
                        <a href="<?= url('student/applications.php') ?>" class="small text-primary text-decoration-none fw-semibold">View All &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentApplications)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                                <h6 class="fw-bold text-navy">No applications yet</h6>
                                <p class="text-muted small">You haven't submitted any internship applications yet.</p>
                                <a href="<?= url('student/internships.php') ?>" class="btn btn-sm btn-primary">Find an Internship</a>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentApplications as $app): ?>
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="fw-bold text-navy mb-1"><?= e($app['internship_title']) ?></h6>
                                                <div class="text-muted small">
                                                    <i class="bi bi-building me-1"></i><?= e($app['organization_name']) ?> &bull;
                                                    Applied <?= timeAgo($app['created_at']) ?>
                                                </div>
                                            </div>
                                            <div>
                                                <?= getStatusBadge($app['status']) ?>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                            <span class="text-muted small">Updated <?= timeAgo($app['updated_at']) ?></span>
                                            <a href="<?= url('student/application-details.php?id=' . $app['id']) ?>" class="btn btn-sm btn-outline-secondary py-0" style="font-size: 0.78rem;">
                                                Details & Track
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Fresh Openings Matching Student -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="text-navy"><i class="bi bi-stars me-2 text-warning"></i>Latest Openings</span>
                        <a href="<?= url('student/internships.php') ?>" class="small text-primary text-decoration-none fw-semibold">Browse &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentInternships)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-briefcase"></i></div>
                                <h6 class="fw-bold text-navy">No open roles</h6>
                                <p class="text-muted small">Check back soon for new campus listings.</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentInternships as $ri): ?>
                                    <div class="list-group-item p-3">
                                        <h6 class="fw-bold text-navy mb-1"><?= e($ri['title']) ?></h6>
                                        <div class="text-muted small mb-1">
                                            <i class="bi bi-building me-1"></i><?= e($ri['organization_name']) ?> &bull; <?= e($ri['location']) ?>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <span class="badge bg-light text-navy border small"><?= e($ri['stipend']) ?></span>
                                            <a href="<?= url('student/internship-details.php?id=' . $ri['id']) ?>" class="btn btn-sm btn-primary py-0" style="font-size: 0.78rem;">
                                                Apply &rarr;
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

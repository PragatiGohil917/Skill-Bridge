<?php
/**
 * SkillBridge - Administrator Dashboard
 * Real-time operational overview with key platform metrics and recent activity streams.
 */

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();
$admin = currentUser();

// 1. Real Metric Calculations
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$activeStudents = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = 1")->fetchColumn();
$totalInternships = (int)$db->query("SELECT COUNT(*) FROM internships")->fetchColumn();
$activeInternships = (int)$db->query("SELECT COUNT(*) FROM internships WHERE status = 'active' AND deadline >= CURRENT_DATE()")->fetchColumn();

$totalApps = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$pendingApps = (int)$db->query("SELECT COUNT(*) FROM applications WHERE status = 'Pending'")->fetchColumn();
$reviewApps = (int)$db->query("SELECT COUNT(*) FROM applications WHERE status = 'Under Review'")->fetchColumn();
$acceptedApps = (int)$db->query("SELECT COUNT(*) FROM applications WHERE status = 'Accepted'")->fetchColumn();
$rejectedApps = (int)$db->query("SELECT COUNT(*) FROM applications WHERE status = 'Rejected'")->fetchColumn();

// 2. Recent Student Registrations
$recentStudentsStmt = $db->query("
    SELECT u.id, u.full_name, u.email, u.phone, u.created_at, u.is_active,
           p.institution, p.degree
    FROM users u
    LEFT JOIN student_profiles p ON u.id = p.user_id
    WHERE u.role = 'student'
    ORDER BY u.created_at DESC
    LIMIT 5
");
$recentStudents = $recentStudentsStmt->fetchAll();

// 3. Recent Application Submissions
$recentAppsStmt = $db->query("
    SELECT a.id, a.status, a.created_at, a.resume_original_name,
           u.full_name AS student_name, u.email AS student_email,
           i.title AS internship_title, i.organization_name
    FROM applications a
    JOIN users u ON a.student_id = u.id
    JOIN internships i ON a.internship_id = i.id
    ORDER BY a.created_at DESC
    LIMIT 6
");
$recentApplications = $recentAppsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <!-- Admin Sidebar -->
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="col-lg-9 col-md-8">
        <!-- Dashboard Top Banner -->
        <div class="card shadow-sm border-0 mb-4 bg-navy text-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="badge bg-danger-subtle text-danger px-2 py-1 mb-2">Administrative Control Panel</div>
                    <h4 class="fw-bold mb-1">Welcome, <?= e($admin['full_name']) ?>! 🛡️</h4>
                    <p class="text-light opacity-90 small mb-0">System status operational. MariaDB connection live with prepared statement security.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= url('admin/internship-create.php') ?>" class="btn btn-primary px-3 shadow-sm">
                        <i class="bi bi-plus-circle me-1"></i>Post Internship
                    </a>
                    <a href="<?= url('admin/reports.php') ?>" class="btn btn-outline-light px-3">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Reports
                    </a>
                </div>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-primary"><?= $totalStudents ?></div>
                        <div class="stat-label">Total Students (<?= $activeStudents ?> active)</div>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-navy"><?= $totalInternships ?></div>
                        <div class="stat-label">Internships (<?= $activeInternships ?> active)</div>
                    </div>
                    <div class="stat-icon bg-secondary-subtle text-navy">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-warning"><?= $pendingApps + $reviewApps ?></div>
                        <div class="stat-label">Pending Review</div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-success"><?= $acceptedApps ?></div>
                        <div class="stat-label">Offers Accepted</div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Sections -->
        <div class="row g-4 mb-4">
            <!-- Recent Applications Stream -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="text-navy fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Recent Applications</span>
                        <a href="<?= url('admin/applications.php') ?>" class="small text-primary text-decoration-none fw-semibold">View All &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentApplications)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                                <h6 class="fw-bold text-navy">No applications yet</h6>
                                <p class="text-muted small">Candidate submissions will appear here once students apply.</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentApplications as $app): ?>
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="fw-bold text-navy mb-0">
                                                    <a href="<?= url('admin/application-details.php?id=' . $app['id']) ?>" class="text-navy text-decoration-none">
                                                        <?= e($app['student_name']) ?>
                                                    </a>
                                                </h6>
                                                <div class="text-muted small mb-1">
                                                    Applied for <strong><?= e($app['internship_title']) ?></strong> (<?= e($app['organization_name']) ?>)
                                                </div>
                                                <span class="text-muted small"><?= timeAgo($app['created_at']) ?></span>
                                            </div>
                                            <div class="text-end">
                                                <div><?= getStatusBadge($app['status']) ?></div>
                                                <a href="<?= url('admin/application-details.php?id=' . $app['id']) ?>" class="btn btn-sm btn-outline-primary py-0 mt-2" style="font-size: 0.78rem;">
                                                    Review &rarr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Students Stream -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span class="text-navy fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>New Student Registrations</span>
                        <a href="<?= url('admin/students.php') ?>" class="small text-primary text-decoration-none fw-semibold">All Students &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recentStudents)): ?>
                            <div class="empty-state">
                                <div class="empty-icon"><i class="bi bi-people"></i></div>
                                <h6 class="fw-bold text-navy">No students registered</h6>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recentStudents as $st): ?>
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="fw-bold text-navy mb-0">
                                                    <a href="<?= url('admin/student-details.php?id=' . $st['id']) ?>" class="text-navy text-decoration-none">
                                                        <?= e($st['full_name']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted d-block"><?= e($st['email']) ?></small>
                                                <small class="text-secondary"><?= e($st['institution'] ?? 'Campus Unassigned') ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge <?= ((int)$st['is_active'] === 1) ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> small">
                                                    <?= ((int)$st['is_active'] === 1) ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </div>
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

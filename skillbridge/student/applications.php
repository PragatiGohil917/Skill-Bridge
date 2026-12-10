<?php
/**
 * SkillBridge - Student Application Tracker
 * Lists all submitted applications with real-time status badges and filter controls.
 */

$pageTitle = 'My Applications';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

$statusFilter = trim($_GET['status'] ?? '');

$where = ["a.student_id = ?"];
$params = [$studentId];

if (!empty($statusFilter)) {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
}

$whereClause = "WHERE " . implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.*, 
           i.title AS internship_title, 
           i.organization_name, 
           i.location, 
           i.work_mode,
           i.stipend,
           i.deadline
    FROM applications a
    JOIN internships i ON a.internship_id = i.id
    {$whereClause}
    ORDER BY a.created_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Counts for filter pills
$countsStmt = $db->prepare("
    SELECT status, COUNT(*) AS cnt 
    FROM applications 
    WHERE student_id = ? 
    GROUP BY status
");
$countsStmt->execute([$studentId]);
$statusCounts = $countsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
$totalApps = array_sum($statusCounts);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <div class="card shadow-sm border-0 mb-4 bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Application Tracker</h4>
                    <p class="text-muted small mb-0">Monitor your candidacy progress and milestones across all applied roles.</p>
                </div>
                <a href="<?= url('student/internships.php') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-search me-1"></i>Find More Openings
                </a>
            </div>

            <!-- Status Filter Tabs -->
            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                <a href="applications.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-primary' : 'btn-light border' ?>">
                    All (<?= $totalApps ?>)
                </a>
                <a href="applications.php?status=Pending" class="btn btn-sm <?= ($statusFilter === 'Pending') ? 'btn-primary' : 'btn-light border' ?>">
                    Pending (<?= $statusCounts['Pending'] ?? 0 ?>)
                </a>
                <a href="applications.php?status=Under Review" class="btn btn-sm <?= ($statusFilter === 'Under Review') ? 'btn-primary' : 'btn-light border' ?>">
                    Under Review (<?= $statusCounts['Under Review'] ?? 0 ?>)
                </a>
                <a href="applications.php?status=Accepted" class="btn btn-sm <?= ($statusFilter === 'Accepted') ? 'btn-primary' : 'btn-light border' ?>">
                    Accepted (<?= $statusCounts['Accepted'] ?? 0 ?>)
                </a>
                <a href="applications.php?status=Rejected" class="btn btn-sm <?= ($statusFilter === 'Rejected') ? 'btn-primary' : 'btn-light border' ?>">
                    Rejected (<?= $statusCounts['Rejected'] ?? 0 ?>)
                </a>
                <a href="applications.php?status=Withdrawn" class="btn btn-sm <?= ($statusFilter === 'Withdrawn') ? 'btn-primary' : 'btn-light border' ?>">
                    Withdrawn (<?= $statusCounts['Withdrawn'] ?? 0 ?>)
                </a>
            </div>
        </div>

        <?php if (empty($applications)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                    <h5 class="fw-bold text-navy">No applications found</h5>
                    <p class="text-muted small">
                        <?= !empty($statusFilter) ? 'No applications match status "' . e($statusFilter) . '".' : 'You have not submitted any applications yet.' ?>
                    </p>
                    <a href="<?= url('student/internships.php') ?>" class="btn btn-primary btn-sm mt-2">
                        Browse Open Internships &rarr;
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($applications as $app): ?>
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <?= getStatusBadge($app['status']) ?>
                                            <span class="text-muted small">&bull; Submitted <?= formatDate($app['created_at']) ?></span>
                                        </div>

                                        <h5 class="fw-bold text-navy mb-1"><?= e($app['internship_title']) ?></h5>
                                        <div class="text-muted small">
                                            <i class="bi bi-building me-1"></i><strong><?= e($app['organization_name']) ?></strong> &bull;
                                            <i class="bi bi-geo-alt me-1"></i><?= e($app['location']) ?> (<?= e($app['work_mode']) ?>) &bull;
                                            <span class="text-navy fw-semibold"><?= e($app['stipend']) ?></span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <a href="<?= url('serve-resume.php?id=' . $app['id']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="View Uploaded Resume">
                                            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>Resume
                                        </a>
                                        <a href="<?= url('student/application-details.php?id=' . $app['id']) ?>" class="btn btn-primary btn-sm px-3 fw-semibold">
                                            Milestones & Timeline &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

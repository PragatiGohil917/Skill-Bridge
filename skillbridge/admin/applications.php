<?php
/**
 * SkillBridge - Admin Applications Review Management
 * Review all incoming student candidate submissions, filter by role/status, and manage reviews.
 */

$pageTitle = 'Applications Review';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Search & Filter parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$internshipFilter = (int)($_GET['internship_id'] ?? 0);

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR i.title LIKE ? OR i.organization_name LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($statusFilter)) {
    $where[] = "a.status = ?";
    $params[] = $statusFilter;
}

if ($internshipFilter > 0) {
    $where[] = "a.internship_id = ?";
    $params[] = $internshipFilter;
}

$whereClause = "WHERE " . implode(' AND ', $where);

// Fetch applications with student profile and internship metadata
$stmt = $db->prepare("
    SELECT a.*,
           u.full_name AS student_name, u.email AS student_email, u.phone AS student_phone,
           p.institution, p.degree,
           i.title AS internship_title, i.organization_name, i.stipend, i.work_mode
    FROM applications a
    JOIN users u ON a.student_id = u.id
    LEFT JOIN student_profiles p ON u.id = p.user_id
    JOIN internships i ON a.internship_id = i.id
    {$whereClause}
    ORDER BY a.created_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Fetch internships list for dropdown filter
$internshipsList = $db->query("SELECT id, title, organization_name FROM internships ORDER BY title ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <div class="card shadow-sm border-0 mb-4 bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-file-earmark-check me-2 text-primary"></i>Manage Applications</h4>
                    <p class="text-muted small mb-0">Evaluate candidate dossiers, review resumes, and manage hiring decisions.</p>
                </div>
                <div class="text-muted small">
                    Total Submissions: <strong><?= count($applications) ?></strong>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" action="applications.php" class="row g-2 pt-2 border-top">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Search applicant, college, or role..." value="<?= e($search) ?>">
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Candidacy Statuses</option>
                        <option value="Pending" <?= ($statusFilter === 'Pending') ? 'selected' : '' ?>>Pending</option>
                        <option value="Under Review" <?= ($statusFilter === 'Under Review') ? 'selected' : '' ?>>Under Review</option>
                        <option value="Accepted" <?= ($statusFilter === 'Accepted') ? 'selected' : '' ?>>Accepted</option>
                        <option value="Rejected" <?= ($statusFilter === 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                        <option value="Withdrawn" <?= ($statusFilter === 'Withdrawn') ? 'selected' : '' ?>>Withdrawn</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <select name="internship_id" class="form-select">
                        <option value="">All Internships</option>
                        <?php foreach ($internshipsList as $il): ?>
                            <option value="<?= $il['id'] ?>" <?= ($internshipFilter === (int)$il['id']) ? 'selected' : '' ?>>
                                <?= e($il['title']) ?> (<?= e($il['organization_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary" title="Filter applications">
                        <i class="bi bi-funnel-fill"></i>
                    </button>
                </div>
            </form>
        </div>

        <?php if (empty($applications)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                    <h5 class="fw-bold text-navy">No applications found</h5>
                    <p class="text-muted small">No candidate submissions match your query.</p>
                    <a href="applications.php" class="btn btn-outline-primary btn-sm mt-2">Reset Filters</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Candidate</th>
                                <th>Target Position</th>
                                <th>Submitted</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                                <?= strtoupper(substr($app['student_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <a href="<?= url('admin/application-details.php?id=' . $app['id']) ?>" class="fw-bold text-navy text-decoration-none">
                                                    <?= e($app['student_name']) ?>
                                                </a>
                                                <small class="text-muted d-block"><?= e($app['student_email']) ?></small>
                                                <small class="text-secondary"><?= e($app['institution'] ?? 'Campus Unassigned') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($app['internship_title']) ?></div>
                                        <small class="text-muted"><?= e($app['organization_name']) ?> &bull; <?= e($app['work_mode']) ?></small>
                                    </td>
                                    <td>
                                        <span class="small text-navy"><?= formatDate($app['created_at']) ?></span>
                                        <small class="text-muted d-block"><?= timeAgo($app['created_at']) ?></small>
                                    </td>
                                    <td>
                                        <?= getStatusBadge($app['status']) ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= url('serve-resume.php?id=' . $app['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="View PDF Resume">
                                                <i class="bi bi-file-earmark-pdf text-danger"></i>
                                            </a>
                                            <a href="<?= url('admin/application-details.php?id=' . $app['id']) ?>" class="btn btn-sm btn-primary fw-semibold px-2">
                                                Review &rarr;
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * SkillBridge - Admin Internship Listings Management
 * Manage all posted opportunities, view applicant volumes, toggle status, and safely archive.
 */

$pageTitle = 'Internship Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Handle Status Toggle (active <-> inactive)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    requireValidCsrf();

    $intId = (int)($_POST['internship_id'] ?? 0);
    $newStatus = trim($_POST['new_status'] ?? 'inactive');

    if (in_array($newStatus, ['active', 'inactive', 'closed'])) {
        $stmt = $db->prepare("UPDATE internships SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $intId]);
        setFlash('success', "Internship status changed to {$newStatus}.");
    }
    redirect('admin/internships.php');
}

// Handle Safe Deletion (Only permitted if zero applications exist, to preserve audit records)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    requireValidCsrf();

    $intId = (int)($_POST['internship_id'] ?? 0);
    $appCount = (int)$db->prepare("SELECT COUNT(*) FROM applications WHERE internship_id = ?");
    $appCount = $db->query("SELECT COUNT(*) FROM applications WHERE internship_id = {$intId}")->fetchColumn();

    if ($appCount > 0) {
        setFlash('danger', "Cannot delete this internship because {$appCount} historical student application(s) exist. Please set its status to Inactive instead.");
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM internships WHERE id = ?");
            $stmt->execute([$intId]);
            setFlash('success', 'Internship listing has been permanently deleted.');
        } catch (Exception $e) {
            setFlash('danger', 'Could not delete internship listing.');
        }
    }
    redirect('admin/internships.php');
}

// Search and Filters
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$category = trim($_GET['category'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(i.title LIKE ? OR i.organization_name LIKE ? OR i.location LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($status)) {
    $where[] = "i.status = ?";
    $params[] = $status;
}

if (!empty($category)) {
    $where[] = "i.category = ?";
    $params[] = $category;
}

$whereClause = "WHERE " . implode(' AND ', $where);

// Fetch internships with application counts
$stmt = $db->prepare("
    SELECT i.*,
           (SELECT COUNT(*) FROM applications WHERE internship_id = i.id) AS applications_count,
           GROUP_CONCAT(DISTINCT s.name SEPARATOR ', ') AS skills_list
    FROM internships i
    LEFT JOIN internship_skills isk ON i.id = isk.internship_id
    LEFT JOIN skills s ON isk.skill_id = s.id
    {$whereClause}
    GROUP BY i.id
    ORDER BY i.created_at DESC
");
$stmt->execute($params);
$internships = $stmt->fetchAll();

// Categories for filter
$categories = $db->query("SELECT DISTINCT category FROM internships ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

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
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-briefcase me-2 text-primary"></i>Manage Internships</h4>
                    <p class="text-muted small mb-0">Publish openings, manage application deadlines, and monitor student candidate intake.</p>
                </div>
                <div>
                    <a href="<?= url('admin/internship-create.php') ?>" class="btn btn-primary fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i>Post New Opening
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" action="internships.php" class="row g-2 pt-2 border-top">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Search by title, company, or city..." value="<?= e($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>>Active Only</option>
                        <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>>Inactive Only</option>
                        <option value="closed" <?= ($status === 'closed') ? 'selected' : '' ?>>Closed Only</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($category === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill"></i></button>
                </div>
            </form>
        </div>

        <?php if (empty($internships)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-briefcase"></i></div>
                    <h5 class="fw-bold text-navy">No internship listings found</h5>
                    <p class="text-muted small">No openings match your search filters.</p>
                    <a href="internship-create.php" class="btn btn-primary btn-sm mt-2">Create First Internship</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Role Title & Organization</th>
                                <th>Work Mode / Stipend</th>
                                <th>Deadline</th>
                                <th>Applicants</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($internships as $item): ?>
                                <?php
                                $isExpired = (strtotime($item['deadline']) < strtotime(date('Y-m-d')));
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('student/internship-details.php?id=' . $item['id']) ?>" target="_blank" class="fw-bold text-navy text-decoration-none">
                                            <?= e($item['title']) ?>
                                        </a>
                                        <div class="text-muted small">
                                            <i class="bi bi-building me-1"></i><?= e($item['organization_name']) ?> &bull;
                                            <span class="badge bg-light text-secondary border small"><?= e($item['category']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-navy border small"><?= e($item['work_mode']) ?></span>
                                        <div class="small fw-semibold text-navy mt-1"><?= e($item['stipend']) ?></div>
                                    </td>
                                    <td>
                                        <span class="small <?= $isExpired ? 'text-danger fw-bold' : 'text-navy' ?>">
                                            <?= formatDate($item['deadline']) ?>
                                        </span>
                                        <?php if ($isExpired): ?>
                                            <span class="badge bg-danger-subtle text-danger d-block" style="font-size: 0.65rem;">Expired</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= url('admin/applications.php?internship_id=' . $item['id']) ?>" class="badge bg-primary text-white text-decoration-none px-2 py-1">
                                            <i class="bi bi-people-fill me-1"></i><?= $item['applications_count'] ?> Applications
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($item['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        <?php elseif ($item['status'] === 'closed'): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Closed</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= url('admin/internship-edit.php?id=' . $item['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit Listing">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <!-- Toggle status -->
                                            <form method="POST" action="internships.php" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="internship_id" value="<?= $item['id'] ?>">
                                                <?php if ($item['status'] === 'active'): ?>
                                                    <input type="hidden" name="new_status" value="inactive">
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Listing">
                                                        <i class="bi bi-pause-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="new_status" value="active">
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Listing">
                                                        <i class="bi bi-play-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>

                                            <!-- Safe Delete -->
                                            <form method="POST" action="internships.php" class="d-inline" data-confirm="Are you sure you want to delete this internship? (Only permitted if 0 applications exist)">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="internship_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Listing">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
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

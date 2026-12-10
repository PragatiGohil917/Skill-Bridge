<?php
/**
 * SkillBridge - Admin Student Management
 * List, search, filter, and activate/deactivate student accounts.
 */

$pageTitle = 'Student Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Handle Account Activation / Deactivation Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    requireValidCsrf();

    $targetUserId = (int)($_POST['user_id'] ?? 0);
    $newStatus = (int)($_POST['new_status'] ?? 0);

    // Prevent deactivating own account or last active administrator
    if ($targetUserId === (int)$_SESSION['user_id']) {
        setFlash('danger', 'Security restriction: You cannot deactivate your own active session account.');
    } else {
        // Fetch target user
        $uCheck = $db->prepare("SELECT role, is_active FROM users WHERE id = ?");
        $uCheck->execute([$targetUserId]);
        $targetUser = $uCheck->fetch();

        if ($targetUser) {
            if ($targetUser['role'] === 'admin' && $newStatus === 0) {
                $adminCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                if ($adminCount <= 1) {
                    setFlash('danger', 'Operation aborted: Cannot deactivate the platform\'s sole remaining active administrator.');
                    redirect('admin/students.php');
                }
            }

            $stmt = $db->prepare("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $targetUserId]);
            $statusLabel = ($newStatus === 1) ? 'activated' : 'deactivated';
            setFlash('success', "Account has been {$statusLabel} successfully.");
        }
    }
    redirect('admin/students.php');
}

// Search and Filter logic
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = ["u.role = 'student'"];
$params = [];

if (!empty($search)) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR p.institution LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($statusFilter !== '') {
    $where[] = "u.is_active = ?";
    $params[] = (int)$statusFilter;
}

$whereClause = "WHERE " . implode(' AND ', $where);

// Fetch students with profile data, skill count, and applications count
$stmt = $db->prepare("
    SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
           p.institution, p.degree, p.graduation_year, p.location,
           (SELECT COUNT(*) FROM student_skills WHERE student_id = u.id) AS skills_count,
           (SELECT COUNT(*) FROM applications WHERE student_id = u.id) AS applications_count
    FROM users u
    LEFT JOIN student_profiles p ON u.id = p.user_id
    {$whereClause}
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$students = $stmt->fetchAll();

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
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-people me-2 text-primary"></i>Student Management</h4>
                    <p class="text-muted small mb-0">Oversee student accounts, view enrolled qualifications, and manage access privileges.</p>
                </div>
                <div class="text-muted small">
                    Total Students: <strong><?= count($students) ?></strong>
                </div>
            </div>

            <!-- Search and Filter Form -->
            <form method="GET" action="students.php" class="row g-2 pt-2 border-top">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search student by name, email, or college..." value="<?= e($search) ?>">
                    </div>
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Account Statuses</option>
                        <option value="1" <?= ($statusFilter === '1') ? 'selected' : '' ?>>Active Only</option>
                        <option value="0" <?= ($statusFilter === '0') ? 'selected' : '' ?>>Deactivated Only</option>
                    </select>
                </div>

                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </form>
        </div>

        <?php if (empty($students)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-people"></i></div>
                    <h5 class="fw-bold text-navy">No students found</h5>
                    <p class="text-muted small">No student records match the given search criteria.</p>
                    <a href="students.php" class="btn btn-sm btn-outline-primary">Reset Filters</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Academic Background</th>
                                <th>Skills</th>
                                <th>Applications</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $st): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 0.85rem;">
                                                <?= strtoupper(substr($st['full_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <a href="<?= url('admin/student-details.php?id=' . $st['id']) ?>" class="fw-bold text-navy text-decoration-none">
                                                    <?= e($st['full_name']) ?>
                                                </a>
                                                <small class="text-muted d-block"><?= e($st['email']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-navy"><?= e($st['institution'] ?? 'Not Specified') ?></div>
                                        <small class="text-muted"><?= e($st['degree'] ?? 'Degree Pending') ?> <?= !empty($st['graduation_year']) ? '(' . $st['graduation_year'] . ')' : '' ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-navy border">
                                            <?= $st['skills_count'] ?> Skills
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-navy border">
                                            <?= $st['applications_count'] ?> Submitted
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int)$st['is_active'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Disabled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="<?= url('admin/student-details.php?id=' . $st['id']) ?>" class="btn btn-sm btn-outline-primary" title="View Full Profile">
                                                <i class="bi bi-eye"></i> View
                                            </a>

                                            <!-- Toggle status form -->
                                            <form method="POST" action="students.php" class="d-inline" data-confirm="Are you sure you want to <?= ((int)$st['is_active'] === 1) ? 'deactivate' : 'activate' ?> this student account?">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= $st['id'] ?>">
                                                <input type="hidden" name="new_status" value="<?= ((int)$st['is_active'] === 1) ? '0' : '1' ?>">
                                                <?php if ((int)$st['is_active'] === 1): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Account">
                                                        <i class="bi bi-person-x"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Account">
                                                        <i class="bi bi-person-check"></i>
                                                    </button>
                                                <?php endif; ?>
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

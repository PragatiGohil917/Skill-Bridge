<?php
/**
 * SkillBridge - Admin Skills Directory Management
 * Add, edit, catalog, and toggle active status of technical competencies.
 */

$pageTitle = 'Skills Directory Management';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Handle Add Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_skill') {
    requireValidCsrf();

    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'General');

    if (empty($name)) {
        setFlash('danger', 'Skill name cannot be empty.');
    } else {
        // Check duplicate
        $dupStmt = $db->prepare("SELECT id FROM skills WHERE name = ?");
        $dupStmt->execute([$name]);
        if ($dupStmt->fetch()) {
            setFlash('danger', "A skill named '{$name}' already exists in the catalog.");
        } else {
            $stmt = $db->prepare("INSERT INTO skills (name, category, is_active, created_at) VALUES (?, ?, 1, NOW())");
            $stmt->execute([$name, $category]);
            setFlash('success', "Skill '{$name}' has been added to the directory.");
        }
    }
    redirect('admin/skills.php');
}

// Handle Edit Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_skill') {
    requireValidCsrf();

    $skillId = (int)($_POST['skill_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'General');

    if (empty($name) || $skillId <= 0) {
        setFlash('danger', 'Valid skill name is required.');
    } else {
        // Check duplicate name on another ID
        $dupStmt = $db->prepare("SELECT id FROM skills WHERE name = ? AND id != ?");
        $dupStmt->execute([$name, $skillId]);
        if ($dupStmt->fetch()) {
            setFlash('danger', "Another skill named '{$name}' already exists.");
        } else {
            $stmt = $db->prepare("UPDATE skills SET name = ?, category = ? WHERE id = ?");
            $stmt->execute([$name, $category, $skillId]);
            setFlash('success', "Skill details updated successfully.");
        }
    }
    redirect('admin/skills.php');
}

// Handle Status Toggle (Active / Inactive)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    requireValidCsrf();

    $skillId = (int)($_POST['skill_id'] ?? 0);
    $newStatus = (int)($_POST['new_status'] ?? 0);

    if ($skillId > 0) {
        // Toggling status preserves all existing student_skills and internship_skills relations
        $stmt = $db->prepare("UPDATE skills SET is_active = ? WHERE id = ?");
        $stmt->execute([$newStatus, $skillId]);
        $statusWord = ($newStatus === 1) ? 'activated' : 'deactivated';
        setFlash('info', "Skill has been {$statusWord}. Existing relationships remain preserved.");
    }
    redirect('admin/skills.php');
}

// Search and Category Filter
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(name LIKE ? OR category LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
}

if (!empty($categoryFilter)) {
    $where[] = "category = ?";
    $params[] = $categoryFilter;
}

$whereClause = "WHERE " . implode(' AND ', $where);

// Fetch skills with count of students possessing each skill
$stmt = $db->prepare("
    SELECT s.*,
           (SELECT COUNT(*) FROM student_skills WHERE skill_id = s.id) AS student_count,
           (SELECT COUNT(*) FROM internship_skills WHERE skill_id = s.id) AS internship_count
    FROM skills s
    {$whereClause}
    ORDER BY s.category ASC, s.name ASC
");
$stmt->execute($params);
$skillsList = $stmt->fetchAll();

$categories = $db->query("SELECT DISTINCT category FROM skills ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <!-- Add Skill Card -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-tag me-2 text-primary"></i>Catalog a New Skill</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="skills.php" class="row g-3 align-items-end">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_skill">

                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Skill / Competency Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="e.g. TypeScript, GraphQL, PyTorch..." required>
                    </div>

                    <div class="col-md-4">
                        <label for="category" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <input type="text" name="category" id="category" class="form-control" placeholder="e.g. Frontend Development" required>
                    </div>

                    <div class="col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i>Add
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Skills Directory Table Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <span class="fw-bold text-navy"><i class="bi bi-tags me-2 text-primary"></i>Catalogued Skills (<?= count($skillsList) ?>)</span>

                    <!-- Filter form -->
                    <form method="GET" action="skills.php" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?= e($search) ?>" style="width: 150px;">
                        <select name="category" class="form-select form-select-sm" style="width: 170px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($categoryFilter === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Skill Name</th>
                                <th>Category</th>
                                <th>Students Possessing</th>
                                <th>Mapped Internships</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($skillsList as $sk): ?>
                                <tr>
                                    <td>
                                        <strong class="text-navy"><?= e($sk['name']) ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border"><?= e($sk['category']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                            <?= $sk['student_count'] ?> Students
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-navy border px-2 py-1">
                                            <?= $sk['internship_count'] ?> Listings
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int)$sk['is_active'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">Deactivated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <!-- Edit Modal Trigger -->
                                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#editModal_<?= $sk['id'] ?>" title="Edit Skill">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            <!-- Toggle status -->
                                            <form method="POST" action="skills.php" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="skill_id" value="<?= $sk['id'] ?>">
                                                <input type="hidden" name="new_status" value="<?= ((int)$sk['is_active'] === 1) ? '0' : '1' ?>">
                                                <?php if ((int)$sk['is_active'] === 1): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-warning py-1 px-2" title="Deactivate Skill">
                                                        <i class="bi bi-pause-circle"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" title="Activate Skill">
                                                        <i class="bi bi-play-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </div>

                                        <!-- Edit Modal Component -->
                                        <div class="modal fade text-start" id="editModal_<?= $sk['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="skills.php">
                                                        <?= csrfField() ?>
                                                        <input type="hidden" name="action" value="edit_skill">
                                                        <input type="hidden" name="skill_id" value="<?= $sk['id'] ?>">

                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold text-navy">Edit Skill: <?= e($sk['name']) ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Skill Name <span class="text-danger">*</span></label>
                                                                <input type="text" name="name" class="form-control" value="<?= e($sk['name']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                                                                <input type="text" name="category" class="form-control" value="<?= e($sk['category']) ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary fw-semibold">Save Changes</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

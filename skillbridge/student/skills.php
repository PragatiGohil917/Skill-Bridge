<?php
/**
 * SkillBridge - Student Skills Management
 * Manages many-to-many relationship between student and catalogued skills.
 */

$pageTitle = 'My Skills';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

// Handle Add Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_skill') {
    requireValidCsrf();

    $skillId = (int)($_POST['skill_id'] ?? 0);
    $proficiency = trim($_POST['proficiency_level'] ?? 'Intermediate');
    $validProficiencies = ['Beginner', 'Intermediate', 'Advanced'];

    if (!in_array($proficiency, $validProficiencies)) {
        $proficiency = 'Intermediate';
    }

    if ($skillId <= 0) {
        setFlash('danger', 'Please select a valid skill from the list.');
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO student_skills (student_id, skill_id, proficiency_level, created_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE proficiency_level = VALUES(proficiency_level)
            ");
            $stmt->execute([$studentId, $skillId, $proficiency]);
            setFlash('success', 'Skill successfully added to your profile!');
        } catch (Exception $e) {
            setFlash('danger', 'Could not assign skill. Please try again.');
        }
    }
    redirect('student/skills.php');
}

// Handle Remove Skill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_skill') {
    requireValidCsrf();

    $studentSkillId = (int)($_POST['student_skill_id'] ?? 0);

    if ($studentSkillId > 0) {
        try {
            $stmt = $db->prepare("DELETE FROM student_skills WHERE id = ? AND student_id = ?");
            $stmt->execute([$studentSkillId, $studentId]);
            setFlash('info', 'Skill removed from your profile.');
        } catch (Exception $e) {
            setFlash('danger', 'Could not remove skill.');
        }
    }
    redirect('student/skills.php');
}

// 1. Fetch Student's Current Skills
$mySkillsStmt = $db->prepare("
    SELECT ss.id AS student_skill_id, ss.proficiency_level, s.id AS skill_id, s.name, s.category
    FROM student_skills ss
    JOIN skills s ON ss.skill_id = s.id
    WHERE ss.student_id = ?
    ORDER BY s.category ASC, s.name ASC
");
$mySkillsStmt->execute([$studentId]);
$mySkills = $mySkillsStmt->fetchAll();

// Extract array of already assigned skill IDs to filter dropdown
$assignedSkillIds = array_column($mySkills, 'skill_id');

// 2. Fetch Available Active Skills not yet assigned
$availQuery = "SELECT id, name, category FROM skills WHERE is_active = 1";
if (!empty($assignedSkillIds)) {
    $placeholders = implode(',', array_fill(0, count($assignedSkillIds), '?'));
    $availQuery .= " AND id NOT IN ($placeholders)";
    $availStmt = $db->prepare($availQuery . " ORDER BY category ASC, name ASC");
    $availStmt->execute($assignedSkillIds);
} else {
    $availStmt = $db->query($availQuery . " ORDER BY category ASC, name ASC");
}
$availableSkills = $availStmt->fetchAll();

// Group available skills by category for neat optgroup rendering
$groupedAvailable = [];
foreach ($availableSkills as $sk) {
    $groupedAvailable[$sk['category']][] = $sk;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="col-lg-9 col-md-8">
        
        <!-- Add Skill Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header">
                <span class="text-navy fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Technical Skill</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="skills.php" class="row g-3 align-items-end">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_skill">

                    <div class="col-md-6">
                        <label for="skill_id" class="form-label fw-semibold">Select Skill from Directory</label>
                        <select name="skill_id" id="skill_id" class="form-select" required>
                            <option value="">-- Choose a competency --</option>
                            <?php foreach ($groupedAvailable as $category => $skillsList): ?>
                                <optgroup label="<?= e($category) ?>">
                                    <?php foreach ($skillsList as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Choose languages, frameworks, or tools you possess.</div>
                    </div>

                    <div class="col-md-3">
                        <label for="proficiency_level" class="form-label fw-semibold">Proficiency</label>
                        <select name="proficiency_level" id="proficiency_level" class="form-select" required>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate" selected>Intermediate</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-primary fw-semibold" <?= empty($availableSkills) ? 'disabled' : '' ?>>
                            <i class="bi bi-plus-lg me-1"></i>Add Skill
                        </button>
                    </div>
                </form>

                <?php if (empty($availableSkills)): ?>
                    <div class="text-muted small mt-2">
                        <i class="bi bi-check-all text-success me-1"></i>You have already added all available skills in the platform catalog!
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Current Skills Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="text-navy fw-bold"><i class="bi bi-award me-2 text-primary"></i>Assigned Skills (<?= count($mySkills) ?>)</span>
                <span class="small text-muted">Used for automatic role recommendations</span>
            </div>
            <div class="card-body p-4">
                <?php if (empty($mySkills)): ?>
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-award"></i></div>
                        <h6 class="fw-bold text-navy">No skills added yet</h6>
                        <p class="text-muted small">Select your skills from the form above to enhance your profile visibility.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Skill Name</th>
                                    <th>Category</th>
                                    <th>Proficiency Level</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mySkills as $ms): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-navy"><?= e($ms['name']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-secondary border small"><?= e($ms['category']) ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $profBadge = 'bg-info-subtle text-info';
                                            if ($ms['proficiency_level'] === 'Advanced') $profBadge = 'bg-success-subtle text-success';
                                            if ($ms['proficiency_level'] === 'Beginner') $profBadge = 'bg-warning-subtle text-warning';
                                            ?>
                                            <span class="badge <?= $profBadge ?> border"><?= e($ms['proficiency_level']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <form method="POST" action="skills.php" class="d-inline" data-confirm="Remove '<?= e($ms['name']) ?>' from your profile?">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="remove_skill">
                                                <input type="hidden" name="student_skill_id" value="<?= $ms['student_skill_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Remove Skill">
                                                    <i class="bi bi-trash"></i> Remove
                                                </button>
                                            </form>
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

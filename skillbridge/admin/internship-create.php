<?php
/**
 * SkillBridge - Post New Internship
 * Administrator interface to draft and publish verified student internship opportunities.
 */

$pageTitle = 'Post New Internship';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();
$admin = currentUser();

$errors = [];
$formData = [
    'title' => '',
    'organization_name' => '',
    'category' => 'Software Engineering',
    'location' => '',
    'work_mode' => 'Remote',
    'stipend' => '₹15,000 / month',
    'duration' => '3 Months',
    'openings' => 2,
    'deadline' => date('Y-m-d', strtotime('+30 days')),
    'status' => 'active',
    'description' => '',
    'eligibility' => '',
    'skill_ids' => []
];

// Fetch active skills grouped by category
$skillsStmt = $db->query("SELECT id, name, category FROM skills WHERE is_active = 1 ORDER BY category ASC, name ASC");
$allSkills = $skillsStmt->fetchAll();
$skillsByCategory = [];
foreach ($allSkills as $s) {
    $skillsByCategory[$s['category']][] = $s;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $formData['title'] = trim($_POST['title'] ?? '');
    $formData['organization_name'] = trim($_POST['organization_name'] ?? '');
    $formData['category'] = trim($_POST['category'] ?? '');
    $formData['location'] = trim($_POST['location'] ?? '');
    $formData['work_mode'] = trim($_POST['work_mode'] ?? 'Remote');
    $formData['stipend'] = trim($_POST['stipend'] ?? '');
    $formData['duration'] = trim($_POST['duration'] ?? '');
    $formData['openings'] = max(1, (int)($_POST['openings'] ?? 1));
    $formData['deadline'] = trim($_POST['deadline'] ?? '');
    $formData['status'] = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['eligibility'] = trim($_POST['eligibility'] ?? '');
    $formData['skill_ids'] = isset($_POST['skill_ids']) && is_array($_POST['skill_ids']) ? array_map('intval', $_POST['skill_ids']) : [];

    // Validation
    if (empty($formData['title'])) $errors['title'] = 'Internship title is required.';
    if (empty($formData['organization_name'])) $errors['organization_name'] = 'Organization name is required.';
    if (empty($formData['category'])) $errors['category'] = 'Category is required.';
    if (empty($formData['location'])) $errors['location'] = 'Location is required.';
    if (empty($formData['stipend'])) $errors['stipend'] = 'Stipend details are required.';
    if (empty($formData['duration'])) $errors['duration'] = 'Duration is required.';
    if (empty($formData['deadline'])) $errors['deadline'] = 'Application deadline is required.';
    if (empty($formData['description'])) $errors['description'] = 'Job description is required.';
    if (empty($formData['eligibility'])) $errors['eligibility'] = 'Eligibility criteria is required.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare("
                INSERT INTO internships 
                (title, organization_name, category, location, work_mode, stipend, duration, description, eligibility, openings, deadline, status, created_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([
                $formData['title'],
                $formData['organization_name'],
                $formData['category'],
                $formData['location'],
                $formData['work_mode'],
                $formData['stipend'],
                $formData['duration'],
                $formData['description'],
                $formData['eligibility'],
                $formData['openings'],
                $formData['deadline'],
                $formData['status'],
                $admin['id']
            ]);

            $newIntId = (int)$db->lastInsertId();

            // Insert required skills
            if (!empty($formData['skill_ids'])) {
                $skStmt = $db->prepare("INSERT INTO internship_skills (internship_id, skill_id) VALUES (?, ?)");
                foreach ($formData['skill_ids'] as $sId) {
                    $skStmt->execute([$newIntId, $sId]);
                }
            }

            $db->commit();
            setFlash('success', 'New internship successfully published and catalogued!');
            redirect('admin/internships.php');

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors['general'] = 'Failed to publish internship listing. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= url('admin/internships.php') ?>">Internships</a></li>
                <li class="breadcrumb-item active" aria-current="page">Post New</li>
            </ol>
        </nav>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-plus-circle me-2 text-primary"></i>Post New Internship Listing</h5>
            </div>
            <div class="card-body p-4 p-md-5">

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="POST" action="internship-create.php" novalidate>
                    <?= csrfField() ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label for="title" class="form-label fw-semibold">Internship Role Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= e($formData['title']) ?>" placeholder="e.g. Backend Software Engineer Intern" required>
                            <?php if (isset($errors['title'])): ?>
                                <div class="invalid-feedback"><?= e($errors['title']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-4">
                            <label for="category" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['category']) ? 'is-invalid' : '' ?>" id="category" name="category" value="<?= e($formData['category']) ?>" placeholder="e.g. Software Engineering" required>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback"><?= e($errors['category']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="organization_name" class="form-label fw-semibold">Organization / Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['organization_name']) ? 'is-invalid' : '' ?>" id="organization_name" name="organization_name" value="<?= e($formData['organization_name']) ?>" placeholder="e.g. Acme Tech Labs" required>
                            <?php if (isset($errors['organization_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['organization_name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="work_mode" class="form-label fw-semibold">Work Mode <span class="text-danger">*</span></label>
                            <select name="work_mode" id="work_mode" class="form-select">
                                <option value="Remote" <?= ($formData['work_mode'] === 'Remote') ? 'selected' : '' ?>>Remote</option>
                                <option value="Hybrid" <?= ($formData['work_mode'] === 'Hybrid') ? 'selected' : '' ?>>Hybrid</option>
                                <option value="On-site" <?= ($formData['work_mode'] === 'On-site') ? 'selected' : '' ?>>On-site</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label for="location" class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['location']) ? 'is-invalid' : '' ?>" id="location" name="location" value="<?= e($formData['location']) ?>" placeholder="e.g. Bangalore or Remote" required>
                            <?php if (isset($errors['location'])): ?>
                                <div class="invalid-feedback"><?= e($errors['location']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="stipend" class="form-label fw-semibold">Stipend <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['stipend']) ? 'is-invalid' : '' ?>" id="stipend" name="stipend" value="<?= e($formData['stipend']) ?>" placeholder="e.g. ₹15,000 / month" required>
                            <?php if (isset($errors['stipend'])): ?>
                                <div class="invalid-feedback"><?= e($errors['stipend']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="duration" class="form-label fw-semibold">Duration <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['duration']) ? 'is-invalid' : '' ?>" id="duration" name="duration" value="<?= e($formData['duration']) ?>" placeholder="e.g. 6 Months" required>
                            <?php if (isset($errors['duration'])): ?>
                                <div class="invalid-feedback"><?= e($errors['duration']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="openings" class="form-label fw-semibold">Number of Openings</label>
                            <input type="number" class="form-control" id="openings" name="openings" value="<?= e($formData['openings']) ?>" min="1" max="100" required>
                        </div>

                        <div class="col-md-3">
                            <label for="deadline" class="form-label fw-semibold">Application Deadline <span class="text-danger">*</span></label>
                            <input type="date" class="form-control <?= isset($errors['deadline']) ? 'is-invalid' : '' ?>" id="deadline" name="deadline" value="<?= e($formData['deadline']) ?>" required>
                            <?php if (isset($errors['deadline'])): ?>
                                <div class="invalid-feedback"><?= e($errors['deadline']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-12">
                            <label for="status" class="form-label fw-semibold">Publication Status</label>
                            <select name="status" id="status" class="form-select" style="max-width: 250px;">
                                <option value="active" <?= ($formData['status'] === 'active') ? 'selected' : '' ?>>Active (Visible to Students)</option>
                                <option value="inactive" <?= ($formData['status'] === 'inactive') ? 'selected' : '' ?>>Draft / Inactive (Hidden)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold">Full Role Description & Responsibilities <span class="text-danger">*</span></label>
                        <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="5" placeholder="Detail the day-to-day responsibilities and expected deliverables..." required><?= e($formData['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?= e($errors['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="eligibility" class="form-label fw-semibold">Candidate Eligibility Requirements <span class="text-danger">*</span></label>
                        <textarea class="form-control <?= isset($errors['eligibility']) ? 'is-invalid' : '' ?>" id="eligibility" name="eligibility" rows="4" placeholder="Detail required degrees, academic performance cutoffs, or semester prerequisites..." required><?= e($formData['eligibility']) ?></textarea>
                        <?php if (isset($errors['eligibility'])): ?>
                            <div class="invalid-feedback"><?= e($errors['eligibility']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Required Skills Multi-Check -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block">Select Required Technical Competencies</label>
                        <div class="border rounded p-3 bg-light" style="max-height: 250px; overflow-y: auto;">
                            <?php foreach ($skillsByCategory as $catName => $skillsList): ?>
                                <h6 class="fw-bold text-navy mt-2 mb-2 small text-uppercase"><?= e($catName) ?></h6>
                                <div class="row g-2 mb-2">
                                    <?php foreach ($skillsList as $skItem): ?>
                                        <div class="col-md-4 col-sm-6">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="skill_ids[]" value="<?= $skItem['id'] ?>" id="sk_<?= $skItem['id'] ?>" <?= in_array($skItem['id'], $formData['skill_ids']) ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="sk_<?= $skItem['id'] ?>">
                                                    <?= e($skItem['name']) ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="form-text">Choose the prerequisite skills mapped to this internship role.</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="<?= url('admin/internships.php') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-cloud-arrow-up me-1"></i>Publish Internship
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

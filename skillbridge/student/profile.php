<?php
/**
 * SkillBridge - Student Profile Management
 * Allows students to view, update, and manage their academic and professional information.
 */

$pageTitle = 'My Profile';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

$errors = [];
$successMsg = '';

// Load existing profile from student_profiles
$stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->execute([$studentId]);
$profile = $stmt->fetch();

// If no profile row yet, initialize empty
if (!$profile) {
    $profile = [
        'institution' => '',
        'degree' => '',
        'graduation_year' => '',
        'location' => '',
        'bio' => '',
        'portfolio_url' => '',
        'linkedin_url' => ''
    ];
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $institution = trim($_POST['institution'] ?? '');
    $degree = trim($_POST['degree'] ?? '');
    $graduationYear = !empty($_POST['graduation_year']) ? (int)$_POST['graduation_year'] : null;
    $location = trim($_POST['location'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $portfolioUrl = trim($_POST['portfolio_url'] ?? '');
    $linkedinUrl = trim($_POST['linkedin_url'] ?? '');

    // Validation
    if (empty($fullName)) {
        $errors['full_name'] = 'Full name cannot be blank.';
    }

    if (!empty($phone) && !preg_match('/^[0-9+\-\s()]{7,25}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid telephone format.';
    }

    if ($graduationYear !== null && ($graduationYear < 2000 || $graduationYear > 2040)) {
        $errors['graduation_year'] = 'Please enter a realistic graduation year (2000 - 2040).';
    }

    if (!empty($portfolioUrl) && !filter_var($portfolioUrl, FILTER_VALIDATE_URL)) {
        $errors['portfolio_url'] = 'Please provide a valid web URL starting with http:// or https://';
    }

    if (!empty($linkedinUrl) && !filter_var($linkedinUrl, FILTER_VALIDATE_URL)) {
        $errors['linkedin_url'] = 'Please provide a valid LinkedIn URL.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // 1. Update users table (full_name, phone)
            $uStmt = $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
            $uStmt->execute([$fullName, $phone ?: null, $studentId]);

            // 2. Upsert student_profiles table
            $pStmt = $db->prepare("
                INSERT INTO student_profiles (user_id, institution, degree, graduation_year, location, bio, portfolio_url, linkedin_url, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                    institution = VALUES(institution),
                    degree = VALUES(degree),
                    graduation_year = VALUES(graduation_year),
                    location = VALUES(location),
                    bio = VALUES(bio),
                    portfolio_url = VALUES(portfolio_url),
                    linkedin_url = VALUES(linkedin_url),
                    updated_at = NOW()
            ");
            $pStmt->execute([
                $studentId,
                $institution ?: null,
                $degree ?: null,
                $graduationYear,
                $location ?: null,
                $bio ?: null,
                $portfolioUrl ?: null,
                $linkedinUrl ?: null
            ]);

            $db->commit();
            setFlash('success', 'Your student profile has been updated successfully!');
            redirect('student/profile.php');

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors['general'] = 'Failed to save profile changes. Please try again.';
        }
    }
}

// Recalculate profile completion
$completionPct = calculateProfileCompletion($studentId);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <!-- Sidebar -->
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="col-lg-9 col-md-8">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="text-navy"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Student Profile Details</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1">
                    Profile Strength: <?= $completionPct ?>%
                </span>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="POST" action="profile.php" novalidate>
                    <?= csrfField() ?>

                    <!-- Personal Information -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">1. Identity & Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label fw-semibold">Full Legal Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? $student['full_name']) ?>" required>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['full_name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Registered Email</label>
                            <input type="email" class="form-control bg-light" id="email" value="<?= e($student['email']) ?>" readonly>
                            <div class="form-text">Email address is permanently linked to your account.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($_POST['phone'] ?? $student['phone']) ?>" placeholder="+91 9876543210">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="location" class="form-label fw-semibold">Current City / Location</label>
                            <input type="text" class="form-control" id="location" name="location" value="<?= e($_POST['location'] ?? $profile['location']) ?>" placeholder="e.g. Bangalore, Karnataka">
                        </div>
                    </div>

                    <!-- Academic Information -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">2. Academic Background</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="institution" class="form-label fw-semibold">College / University Name</label>
                            <input type="text" class="form-control" id="institution" name="institution" value="<?= e($_POST['institution'] ?? $profile['institution']) ?>" placeholder="e.g. National Institute of Technology">
                        </div>

                        <div class="col-md-4">
                            <label for="degree" class="form-label fw-semibold">Degree / Program of Study</label>
                            <input type="text" class="form-control" id="degree" name="degree" value="<?= e($_POST['degree'] ?? $profile['degree']) ?>" placeholder="e.g. B.Tech Computer Science, BCA, MCA">
                        </div>

                        <div class="col-md-2">
                            <label for="graduation_year" class="form-label fw-semibold">Grad Year</label>
                            <input type="number" class="form-control <?= isset($errors['graduation_year']) ? 'is-invalid' : '' ?>" id="graduation_year" name="graduation_year" value="<?= e($_POST['graduation_year'] ?? $profile['graduation_year']) ?>" placeholder="2027" min="2020" max="2035">
                            <?php if (isset($errors['graduation_year'])): ?>
                                <div class="invalid-feedback"><?= e($errors['graduation_year']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Professional Summary & Links -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">3. Professional Summary & Links</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <label for="bio" class="form-label fw-semibold">Short Professional Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="3" placeholder="Briefly describe your career objectives, technical focus areas, and internship goals..."><?= e($_POST['bio'] ?? $profile['bio']) ?></textarea>
                            <div class="form-text">Visible to recruiters during application review.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="portfolio_url" class="form-label fw-semibold">Portfolio or GitHub URL</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-globe"></i></span>
                                <input type="url" class="form-control <?= isset($errors['portfolio_url']) ? 'is-invalid' : '' ?>" id="portfolio_url" name="portfolio_url" value="<?= e($_POST['portfolio_url'] ?? $profile['portfolio_url']) ?>" placeholder="https://github.com/yourhandle">
                                <?php if (isset($errors['portfolio_url'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['portfolio_url']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="linkedin_url" class="form-label fw-semibold">LinkedIn Profile URL</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-linkedin"></i></span>
                                <input type="url" class="form-control <?= isset($errors['linkedin_url']) ? 'is-invalid' : '' ?>" id="linkedin_url" name="linkedin_url" value="<?= e($_POST['linkedin_url'] ?? $profile['linkedin_url']) ?>" placeholder="https://linkedin.com/in/yourprofile">
                                <?php if (isset($errors['linkedin_url'])): ?>
                                    <div class="invalid-feedback"><?= e($errors['linkedin_url']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= url('student/dashboard.php') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Profile Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

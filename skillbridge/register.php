<?php
/**
 * SkillBridge - Student Registration
 * Public registration allows creation of student accounts only.
 */

$pageTitle = 'Student Registration';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$errors = [];
$formData = [
    'full_name' => '',
    'email' => '',
    'phone' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // 1. Validate Full Name
    if (empty($formData['full_name'])) {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($formData['full_name']) < 2 || strlen($formData['full_name']) > 100) {
        $errors['full_name'] = 'Full name must be between 2 and 100 characters.';
    }

    // 2. Validate Email
    if (empty($formData['email'])) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        // Check duplicate email
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$formData['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this email address already exists.';
        }
    }

    // 3. Validate Password
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    // 4. Validate Phone (optional)
    if (!empty($formData['phone']) && !preg_match('/^[0-9+\-\s()]{7,25}$/', $formData['phone'])) {
        $errors['phone'] = 'Please provide a valid contact telephone number.';
    }

    // 5. If valid, register student
    if (empty($errors)) {
        try {
            $db = getDB();
            $db->beginTransaction();

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Insert into users (role explicitly hardcoded as 'student' to prevent privilege escalation)
            $insertUser = $db->prepare("
                INSERT INTO users (full_name, email, password_hash, phone, role, is_active, created_at)
                VALUES (?, ?, ?, ?, 'student', 1, NOW())
            ");
            $insertUser->execute([
                $formData['full_name'],
                $formData['email'],
                $passwordHash,
                $formData['phone'] ?: null
            ]);

            $newUserId = (int)$db->lastInsertId();

            // Create initial student profile record
            $insertProfile = $db->prepare("
                INSERT INTO student_profiles (user_id, created_at)
                VALUES (?, NOW())
            ");
            $insertProfile->execute([$newUserId]);

            // Welcome Notification
            createNotification(
                $newUserId,
                'Welcome to SkillBridge!',
                'Your student account is now active. Complete your education details and add your skills to match with internship opportunities.',
                'student/profile.php'
            );

            $db->commit();

            // Auto-login the registered student
            $stmt = $db->prepare("SELECT id, full_name, email, role FROM users WHERE id = ?");
            $stmt->execute([$newUserId]);
            $newUser = $stmt->fetch();

            loginUser($newUser);
            setFlash('success', 'Registration successful! Welcome to SkillBridge, ' . e($formData['full_name']) . '.');
            redirect('student/dashboard.php');

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors['general'] = 'An unexpected error occurred during account registration. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-4">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <h3 class="fw-bold text-navy">Create Student Account</h3>
                    <p class="text-muted small">Showcase your skills and unlock verified internship opportunities.</p>
                </div>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?= e($errors['general']) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="register.php" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($formData['full_name']) ?>" placeholder="e.g. Priya Sharma" required>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="invalid-feedback"><?= e($errors['full_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e($formData['email']) ?>" placeholder="priya@example.com" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-text">Use your college or personal email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">Contact Phone (Optional)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($formData['phone']) ?>" placeholder="+91 9876543210">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="Min. 8 characters" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password" title="Show password" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if (isset($errors['password'])): ?>
                                    <div class="invalid-feedback d-block"><?= e($errors['password']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirm_password" title="Show password" aria-label="Toggle confirm password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if (isset($errors['confirm_password'])): ?>
                                    <div class="invalid-feedback d-block"><?= e($errors['confirm_password']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="terms" required checked>
                        <label class="form-check-label small text-muted" for="terms">
                            I agree to the SkillBridge terms of use for academic and internship application purposes.
                        </label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary py-2 fw-semibold">
                            <i class="bi bi-person-check me-1"></i>Create Student Account
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Already have an account? <a href="<?= url('login.php') ?>" class="text-primary fw-semibold text-decoration-none">Sign in here</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

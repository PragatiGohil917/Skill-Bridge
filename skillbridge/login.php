<?php
/**
 * SkillBridge - User Authentication (Login)
 * Secure authentication for both Students and Administrators.
 */

$pageTitle = 'Sign In';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$error = '';
$emailInput = '';
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $emailInput = trim($_POST['email'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if (empty($emailInput) || empty($passwordInput)) {
        $error = 'Please provide both your email address and password.';
    } else {
        // Progressive Throttling Check
        if (checkLoginThrottle($ipAddress, $emailInput)) {
            $error = 'Too many failed sign-in attempts. For security, please wait ' . LOGIN_THROTTLE_MINUTES . ' minutes before trying again.';
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = ?");
            $stmt->execute([$emailInput]);
            $user = $stmt->fetch();

            if ($user && password_verify($passwordInput, $user['password_hash'])) {
                if ((int)$user['is_active'] !== 1) {
                    $error = 'This account has been deactivated. Please contact the campus career administrator.';
                } else {
                    // Successful login
                    loginUser($user);
                    setFlash('success', 'Welcome back, ' . e($user['full_name']) . '!');

                    if ($user['role'] === 'admin') {
                        redirect('admin/dashboard.php');
                    } else {
                        redirect('student/dashboard.php');
                    }
                }
            } else {
                // Record failed login attempt for rate limiting
                recordLoginAttempt($ipAddress, $emailInput);
                $error = 'Invalid email address or password. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-4">
    <div class="col-md-8 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 52px; height: 52px; font-size: 1.5rem;">
                        <i class="bi bi-box-arrow-in-right"></i>
                    </div>
                    <h3 class="fw-bold text-navy">Sign In to SkillBridge</h3>
                    <p class="text-muted small">Access your student dashboard or administrative control panel.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5 flex-shrink-0"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($emailInput) ?>" placeholder="e.g. student@skillbridge.edu" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="password" class="form-label fw-semibold mb-0">Password</label>
                        </div>
                        <div class="input-group mt-1">
                            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                            <button type="button" class="btn btn-outline-secondary toggle-password" data-target="password" title="Show password" aria-label="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-grid mb-3 mt-4">
                        <button type="submit" class="btn btn-primary py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Don't have an account yet? <a href="<?= url('register.php') ?>" class="text-primary fw-semibold text-decoration-none">Register as Student</a>
                    </div>
                </form>

                <!-- Demo testing helper banner -->
                <div class="mt-4 pt-3 border-top">
                    <div class="p-3 bg-light rounded-3 small">
                        <div class="fw-bold text-navy mb-1"><i class="bi bi-info-circle me-1 text-primary"></i>Local Demo Credentials:</div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Student:</span>
                            <span class="font-monospace">student@skillbridge.edu / Student@123</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Administrator:</span>
                            <span class="font-monospace">admin@skillbridge.edu / Admin@12345</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

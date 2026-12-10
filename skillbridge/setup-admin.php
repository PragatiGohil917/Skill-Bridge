<?php
/**
 * SkillBridge - Secure Administrator Account Initialization
 * 
 * Supports both CLI (Command Line Interface) and a secure one-time token browser setup.
 * Once an administrator account exists, web-based creation is automatically locked.
 * 
 * Usage via CLI:
 *   php setup-admin.php
 *   OR non-interactive:
 *   php setup-admin.php --name="Admin Name" --email="admin@skillbridge.edu" --password="YourPassword123!"
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

$db = getDB();

// Check how many admins currently exist in database
$adminCheck = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1");
$adminCount = (int)$adminCheck->fetchColumn();

// ============================================================================
// 1. CLI EXECUTION MODE
// ============================================================================
if (php_sapi_name() === 'cli') {
    echo "========================================================\n";
    echo " SkillBridge - Administrator Initialization (CLI)\n";
    echo "========================================================\n\n";

    // Parse CLI parameters if passed
    $options = getopt('', ['name::', 'email::', 'password::', 'phone::']);
    
    $name = $options['name'] ?? null;
    $email = $options['email'] ?? null;
    $password = $options['password'] ?? null;
    $phone = $options['phone'] ?? '+91 80 0000 0000';

    if (!$name) {
        echo "Enter Administrator Full Name [e.g. System Admin]: ";
        $name = trim(fgets(STDIN));
    }
    if (empty($name)) {
        $name = "Platform Administrator";
    }

    if (!$email) {
        echo "Enter Administrator Email [e.g. admin@skillbridge.edu]: ";
        $email = trim(fgets(STDIN));
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Error: Invalid email format provided.\n");
        exit(1);
    }

    if (!$password) {
        echo "Enter Administrator Password (min 8 characters): ";
        $password = trim(fgets(STDIN));
    }
    if (strlen($password) < 8) {
        fwrite(STDERR, "Error: Password must be at least 8 characters long.\n");
        exit(1);
    }

    // Check if user exists
    $checkUser = $db->prepare("SELECT id, role FROM users WHERE email = ?");
    $checkUser->execute([$email]);
    $existing = $checkUser->fetch();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    if ($existing) {
        $update = $db->prepare("UPDATE users SET full_name = ?, password_hash = ?, role = 'admin', is_active = 1 WHERE id = ?");
        $update->execute([$name, $hash, $existing['id']]);
        echo "\n[SUCCESS] User {$email} has been updated and granted Administrator privileges!\n";
    } else {
        $insert = $db->prepare("INSERT INTO users (full_name, email, password_hash, phone, role, is_active, created_at) VALUES (?, ?, ?, ?, 'admin', 1, NOW())");
        $insert->execute([$name, $email, $hash, $phone]);
        echo "\n[SUCCESS] Administrator account successfully created for {$email}!\n";
    }

    // Remove any browser setup token if present
    $tokenFile = __DIR__ . '/config/.setup_token';
    if (file_exists($tokenFile)) {
        @unlink($tokenFile);
    }

    echo "You can now log in at: " . BASE_URL . "/login.php\n\n";
    exit(0);
}

// ============================================================================
// 2. BROWSER SETUP MODE (Protected by One-Time Token)
// ============================================================================
$tokenFile = __DIR__ . '/config/.setup_token';
$tokenGenerated = false;

// If an active admin exists, lock browser setup completely
if ($adminCount > 0) {
    if (file_exists($tokenFile)) {
        @unlink($tokenFile);
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Setup Locked - SkillBridge</title>
        <link rel="stylesheet" href="assets/css/bootstrap.min.css">
        <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
        <div class="card shadow-sm border-0" style="max-width: 500px; width: 100%;">
            <div class="card-body p-4 text-center">
                <div class="text-success mb-3"><i class="bi bi-shield-check display-3"></i></div>
                <h4 class="fw-bold mb-2">Administrator Configured</h4>
                <p class="text-muted mb-4">An active administrator account already exists. Web setup is permanently locked to protect platform security.</p>
                <div class="d-grid gap-2">
                    <a href="login.php" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-2"></i>Go to Login</a>
                    <a href="index.php" class="btn btn-outline-secondary">Return to Homepage</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Ensure one-time token file exists
if (!file_exists($tokenFile)) {
    $generatedToken = bin2hex(random_bytes(16));
    file_put_contents($tokenFile, $generatedToken);
    $tokenGenerated = true;
} else {
    $generatedToken = trim(file_get_contents($tokenFile));
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $enteredToken = trim($_POST['setup_token'] ?? '');
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '+91 80 0000 0000');

    if (!hash_equals($generatedToken, $enteredToken)) {
        $errors[] = 'Invalid or expired setup token. Please check the generated token file in config/.setup_token.';
    }

    if (empty($name)) {
        $errors[] = 'Administrator full name is required.';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters in length.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert Admin
        $stmt = $db->prepare("INSERT INTO users (full_name, email, password_hash, phone, role, is_active, created_at) VALUES (?, ?, ?, ?, 'admin', 1, NOW())");
        $stmt->execute([$name, $email, $hash, $phone]);

        // Delete the one-time token file
        @unlink($tokenFile);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Administrator Setup - SkillBridge</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light py-5">
    <div class="container" style="max-width: 600px;">
        <div class="text-center mb-4">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 mb-2">First-Time Setup</span>
            <h2 class="fw-bold text-navy">SkillBridge Administrator Setup</h2>
            <p class="text-muted">Create the primary platform administrator account.</p>
        </div>

        <?php if ($success): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 text-center">
                    <div class="text-success mb-3"><i class="bi bi-check-circle-fill display-3"></i></div>
                    <h4 class="fw-bold text-success mb-2">Setup Completed Successfully!</h4>
                    <p class="text-muted mb-4">Your administrator account is now active and the one-time setup token has been securely invalidated.</p>
                    <a href="login.php" class="btn btn-primary px-4"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Admin Panel</a>
                </div>
            </div>
        <?php else: ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="alert alert-info d-flex align-items-start mb-4">
                        <i class="bi bi-shield-lock-fill fs-4 me-2 flex-shrink-0 text-primary"></i>
                        <div>
                            <strong>Physical Access Security Verification</strong><br>
                            A one-time setup token has been generated inside:
                            <code class="d-block mt-1 p-1 bg-white rounded border">config/.setup_token</code>
                            Token value for local convenience: <strong class="user-select-all text-dark font-monospace"><?= e($generatedToken) ?></strong>
                        </div>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="setup-admin.php">
                        <?= csrfField() ?>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">One-Time Setup Token <span class="text-danger">*</span></label>
                            <input type="text" name="setup_token" class="form-control font-monospace" value="<?= e($generatedToken) ?>" required>
                            <div class="form-text">Proves server filesystem ownership.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Administrator Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" placeholder="e.g. System Administrator" value="<?= e($_POST['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Administrator Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="admin@skillbridge.edu" value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Phone Number (Optional)</label>
                            <input type="text" name="phone" class="form-control" placeholder="+91 9876543210" value="<?= e($_POST['phone'] ?? '') ?>">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                            </div>
                        </div>

                        <div class="d-grid mt-3">
                            <button type="submit" class="btn btn-primary py-2 fw-semibold">
                                <i class="bi bi-shield-check me-2"></i>Create Administrator Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

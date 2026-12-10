<?php
/**
 * SkillBridge - Portal Configuration & Settings Management
 * Configure editable platform branding, campus career cell contacts, and operational flags.
 * Securely safeguards system credentials and exposes only non-sensitive runtime parameters.
 */

$pageTitle = 'Portal Settings';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();

    $settingsToUpdate = [
        'portal_name'          => trim($_POST['portal_name'] ?? 'SkillBridge'),
        'portal_tagline'       => trim($_POST['portal_tagline'] ?? 'Connect Skills with Opportunities.'),
        'contact_email'        => trim($_POST['contact_email'] ?? 'careers@skillbridge.edu'),
        'contact_phone'        => trim($_POST['contact_phone'] ?? '+91 80 2345 6789'),
        'organization_address' => trim($_POST['organization_address'] ?? ''),
        'allow_applications'   => isset($_POST['allow_applications']) ? '1' : '0',
        'max_upload_size_mb'   => max(1, min(20, (int)($_POST['max_upload_size_mb'] ?? 5)))
    ];

    try {
        $stmt = $db->prepare("
            INSERT INTO settings (setting_key, setting_value, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");

        foreach ($settingsToUpdate as $key => $val) {
            $stmt->execute([$key, (string)$val]);
        }

        setFlash('success', 'Portal settings have been successfully updated and saved to MySQL.');
        redirect('admin/settings.php');

    } catch (Exception $e) {
        setFlash('danger', 'Failed to update settings. Please try again.');
    }
}

// Fetch all settings from DB
$currentSettings = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-white">
                <h5 class="fw-bold text-navy mb-0"><i class="bi bi-gear-fill me-2 text-primary"></i>Portal Configuration & Settings</h5>
            </div>
            <div class="card-body p-4 p-md-5">

                <div class="alert alert-info d-flex align-items-center mb-4">
                    <i class="bi bi-shield-check fs-4 me-2 flex-shrink-0 text-primary"></i>
                    <div class="small">
                        <strong>Security Protection Notice:</strong> Database credentials, encryption salts, and server session tokens are segregated inside protected configuration files and are never displayed in web administration forms.
                    </div>
                </div>

                <form method="POST" action="settings.php">
                    <?= csrfField() ?>

                    <!-- Branding Settings -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">1. Platform Branding & Identifiers</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="portal_name" class="form-label fw-semibold">Portal Brand Name</label>
                            <input type="text" name="portal_name" id="portal_name" class="form-control" value="<?= e($currentSettings['portal_name'] ?? 'SkillBridge') ?>" required>
                            <div class="form-text">Displayed on navigation header, footer, and titles.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="portal_tagline" class="form-label fw-semibold">Platform Tagline</label>
                            <input type="text" name="portal_tagline" id="portal_tagline" class="form-control" value="<?= e($currentSettings['portal_tagline'] ?? 'Connect Skills with Opportunities.') ?>" required>
                            <div class="form-text">Primary institutional motto displayed on the landing page.</div>
                        </div>
                    </div>

                    <!-- Campus Contact Information -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">2. Campus Career Cell Contact Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="contact_email" class="form-label fw-semibold">Official Contact Email</label>
                            <input type="email" name="contact_email" id="contact_email" class="form-control" value="<?= e($currentSettings['contact_email'] ?? 'careers@skillbridge.edu') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="contact_phone" class="form-label fw-semibold">Contact Telephone</label>
                            <input type="text" name="contact_phone" id="contact_phone" class="form-control" value="<?= e($currentSettings['contact_phone'] ?? '+91 80 2345 6789') ?>">
                        </div>

                        <div class="col-12">
                            <label for="organization_address" class="form-label fw-semibold">Campus Physical Address</label>
                            <input type="text" name="organization_address" id="organization_address" class="form-control" value="<?= e($currentSettings['organization_address'] ?? 'Knowledge Park, Campus Sector 4, Bangalore') ?>">
                        </div>
                    </div>

                    <!-- Operational & System Toggles -->
                    <h6 class="fw-bold text-navy mb-3 pb-2 border-bottom">3. Application Intake & Upload Limits</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="max_upload_size_mb" class="form-label fw-semibold">Maximum Resume Upload Size (MB)</label>
                            <input type="number" name="max_upload_size_mb" id="max_upload_size_mb" class="form-control" value="<?= e($currentSettings['max_upload_size_mb'] ?? '5') ?>" min="1" max="20">
                            <div class="form-text">Recommended: 5 MB (Strict PDF only).</div>
                        </div>

                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check form-switch mt-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="allow_applications" name="allow_applications" value="1" <?= (($currentSettings['allow_applications'] ?? '1') === '1') ? 'checked' : '' ?>>
                                <label class="form-check-label fw-semibold" for="allow_applications">
                                    Enable Internship Submissions
                                </label>
                                <div class="form-text">When toggled off, candidates cannot submit new applications.</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= url('admin/dashboard.php') ?>" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Save Configuration
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

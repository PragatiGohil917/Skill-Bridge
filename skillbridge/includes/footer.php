<?php
/**
 * SkillBridge - Global Footer Component
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

$portalName = getPortalSetting('portal_name', APP_NAME);
$tagline = getPortalSetting('portal_tagline', APP_TAGLINE);
$contactEmail = getPortalSetting('contact_email', 'careers@skillbridge.edu');
$contactPhone = getPortalSetting('contact_phone', '+91 80 2345 6789');
$address = getPortalSetting('organization_address', 'Knowledge Park, Campus Sector 4, Bangalore');
?>
</main> <!-- End Main -->

<!-- Footer Component -->
<footer class="sb-footer mt-auto">
    <div class="container">
        <div class="row g-4 mb-4">
            <!-- Brand Column -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="bg-primary text-white rounded-3 p-1 px-2 d-flex align-items-center justify-content-center" style="font-size: 1.1rem;">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                    <span class="fs-4 fw-bold text-white">Skill<span class="text-primary">Bridge</span></span>
                </div>
                <p class="text-secondary small mb-3">
                    <?= e($tagline) ?> A university-ready platform dedicated to connecting verified student technical competencies with high-impact internships.
                </p>
                <div class="d-flex gap-3 text-secondary small">
                    <span><i class="bi bi-shield-check text-primary me-1"></i>Verified Roles</span>
                    <span><i class="bi bi-award text-primary me-1"></i>Skill Matching</span>
                </div>
            </div>

            <!-- Student Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white fw-bold mb-3 small text-uppercase letter-spacing-1">Students</h6>
                <ul class="list-unstyled small d-flex flex-direction-column flex-column gap-2 mb-0">
                    <li><a href="<?= url('student/internships.php') ?>">Browse Internships</a></li>
                    <li><a href="<?= url('register.php') ?>">Create Student Account</a></li>
                    <li><a href="<?= url('student/dashboard.php') ?>">Student Dashboard</a></li>
                    <li><a href="<?= url('student/profile.php') ?>">Profile & Resume</a></li>
                    <li><a href="<?= url('student/skills.php') ?>">Skill Inventory</a></li>
                </ul>
            </div>

            <!-- Administration Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white fw-bold mb-3 small text-uppercase letter-spacing-1">Administration</h6>
                <ul class="list-unstyled small d-flex flex-direction-column flex-column gap-2 mb-0">
                    <li><a href="<?= url('login.php') ?>">Staff & Admin Sign In</a></li>
                    <li><a href="<?= url('admin/dashboard.php') ?>">Admin Portal</a></li>
                    <li><a href="<?= url('admin/internships.php') ?>">Post Internship</a></li>
                    <li><a href="<?= url('admin/reports.php') ?>">Reports & CSV Export</a></li>
                    <li><a href="<?= url('admin/settings.php') ?>">Portal Settings</a></li>
                </ul>
            </div>

            <!-- Contact & Institutional Info -->
            <div class="col-lg-4 col-md-6">
                <h6 class="text-white fw-bold mb-3 small text-uppercase letter-spacing-1">Campus Career Cell</h6>
                <ul class="list-unstyled small text-secondary d-flex flex-column gap-2 mb-0">
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-geo-alt-fill text-primary mt-1"></i>
                        <span><?= e($address) ?></span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-envelope-fill text-primary"></i>
                        <span><?= e($contactEmail) ?></span>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-telephone-fill text-primary"></i>
                        <span><?= e($contactPhone) ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="border-secondary opacity-25 my-4">

        <div class="row align-items-center small text-secondary">
            <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                &copy; <?= date('Y') ?> <strong><?= e($portalName) ?></strong>. Academic Demonstration Project. Built with Core PHP & MySQL.
            </div>
            <div class="col-md-6 text-center text-md-end">
                <span class="badge bg-secondary-subtle text-secondary px-2 py-1">XAMPP Localhost Ready</span>
                <span class="ms-2">UTF-8 Compliant</span>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="<?= url('assets/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>

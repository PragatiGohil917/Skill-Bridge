<?php
/**
 * SkillBridge - Student Panel Sidebar Component
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$activePage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
$unreadCount = $user ? getUnreadNotificationCount((int)$user['id']) : 0;
$completionPct = $user ? calculateProfileCompletion((int)$user['id']) : 0;
?>
<div class="sb-sidebar card shadow-sm mb-4">
    <div class="px-3 py-2 text-center border-bottom pb-3 mb-3">
        <div class="rounded-circle bg-primary-subtle text-primary fw-bold mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 58px; height: 58px; font-size: 1.4rem;">
            <?= strtoupper(substr($user['full_name'] ?? 'S', 0, 1)) ?>
        </div>
        <h6 class="fw-bold mb-0 text-navy"><?= e($user['full_name'] ?? 'Student') ?></h6>
        <small class="text-muted"><?= e($user['email'] ?? '') ?></small>

        <div class="mt-3 text-start">
            <div class="d-flex justify-content-between small text-muted mb-1">
                <span>Profile Strength</span>
                <span class="fw-bold text-navy"><?= $completionPct ?>%</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar <?= ($completionPct >= 80) ? 'bg-success' : (($completionPct >= 50) ? 'bg-primary' : 'bg-warning') ?>" role="progressbar" style="width: <?= $completionPct ?>%;" aria-valuenow="<?= $completionPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <?php if ($completionPct < 100): ?>
                <div class="text-center mt-2">
                    <a href="<?= url('student/profile.php') ?>" class="small text-primary text-decoration-none">Complete profile &rarr;</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="sidebar-heading">Student Portal</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'dashboard.php') ? 'active' : '' ?>" href="<?= url('student/dashboard.php') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'profile.php') ? 'active' : '' ?>" href="<?= url('student/profile.php') ?>">
                <i class="bi bi-person"></i>
                <span>My Profile</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'skills.php') ? 'active' : '' ?>" href="<?= url('student/skills.php') ?>">
                <i class="bi bi-award"></i>
                <span>My Skills</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'internships.php' || $activePage === 'internship-details.php' || $activePage === 'apply.php') ? 'active' : '' ?>" href="<?= url('student/internships.php') ?>">
                <i class="bi bi-search"></i>
                <span>Browse Internships</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'applications.php' || $activePage === 'application-details.php') ? 'active' : '' ?>" href="<?= url('student/applications.php') ?>">
                <i class="bi bi-file-earmark-text"></i>
                <span>My Applications</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'notifications.php') ? 'active' : '' ?>" href="<?= url('student/notifications.php') ?>">
                <i class="bi bi-bell"></i>
                <span>Notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger rounded-pill ms-auto"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        </li>
    </ul>

    <div class="sidebar-heading">Account</div>
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link text-danger" href="<?= url('logout.php') ?>">
                <i class="bi bi-box-arrow-right text-danger"></i>
                <span>Sign Out</span>
            </a>
        </li>
    </ul>
</div>

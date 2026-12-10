<?php
/**
 * SkillBridge - Admin Panel Sidebar Component
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$activePage = basename($_SERVER['PHP_SELF']);
$user = currentUser();
?>
<div class="sb-sidebar card shadow-sm mb-4">
    <div class="px-3 py-2 text-center border-bottom pb-3 mb-3">
        <div class="rounded-circle bg-danger-subtle text-danger fw-bold mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 58px; height: 58px; font-size: 1.4rem;">
            <?= strtoupper(substr($user['full_name'] ?? 'A', 0, 1)) ?>
        </div>
        <h6 class="fw-bold mb-0 text-navy"><?= e($user['full_name'] ?? 'Administrator') ?></h6>
        <span class="badge bg-danger-subtle text-danger px-2 py-1 mt-1">Platform Admin</span>
    </div>

    <div class="sidebar-heading">Operations</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'dashboard.php') ? 'active' : '' ?>" href="<?= url('admin/dashboard.php') ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Admin Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'applications.php' || $activePage === 'application-details.php') ? 'active' : '' ?>" href="<?= url('admin/applications.php') ?>">
                <i class="bi bi-file-earmark-check"></i>
                <span>Applications</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= (in_array($activePage, ['internships.php', 'internship-create.php', 'internship-edit.php'])) ? 'active' : '' ?>" href="<?= url('admin/internships.php') ?>">
                <i class="bi bi-briefcase"></i>
                <span>Internships</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= (in_array($activePage, ['students.php', 'student-details.php'])) ? 'active' : '' ?>" href="<?= url('admin/students.php') ?>">
                <i class="bi bi-people"></i>
                <span>Students</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'skills.php') ? 'active' : '' ?>" href="<?= url('admin/skills.php') ?>">
                <i class="bi bi-tags"></i>
                <span>Skills Directory</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'reports.php') ? 'active' : '' ?>" href="<?= url('admin/reports.php') ?>">
                <i class="bi bi-bar-chart-line"></i>
                <span>Reports & Analytics</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-heading">Configuration</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link <?= ($activePage === 'settings.php') ? 'active' : '' ?>" href="<?= url('admin/settings.php') ?>">
                <i class="bi bi-gear"></i>
                <span>Portal Settings</span>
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

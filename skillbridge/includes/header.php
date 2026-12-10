<?php
/**
 * SkillBridge - Global Header Component
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
$user = currentUser();
$unreadNotifs = $user ? getUnreadNotificationCount((int)$user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SkillBridge — Student Skill & Internship Portal. Connect verified student skills with curated internships.">
    <title><?= e($pageTitle) ?></title>

    <!-- Offline-First Local Stylesheets with CDN Fallbacks -->
    <link rel="stylesheet" href="<?= url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>

<!-- Main Application Navigation Bar -->
<nav class="navbar navbar-expand-lg sb-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url() ?>">
            <div class="bg-primary text-white rounded-3 p-1 px-2 d-flex align-items-center justify-content-center" style="font-size: 1.1rem;">
                <i class="bi bi-briefcase-fill"></i>
            </div>
            <span>Skill</span>Bridge
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <!-- Left / Center Links -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : '' ?>" href="<?= url() ?>">
                        <i class="bi bi-house me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'internship') !== false) ? 'active' : '' ?>" href="<?= url(isStudent() ? 'student/internships.php' : 'student/internships.php') ?>">
                        <i class="bi bi-search me-1"></i>Discover Internships
                    </a>
                </li>

                <?php if (isStudent()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : '' ?>" href="<?= url('student/dashboard.php') ?>">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($_SERVER['PHP_SELF'], 'application') !== false) ? 'active' : '' ?>" href="<?= url('student/applications.php') ?>">
                            <i class="bi bi-file-earmark-text me-1"></i>My Applications
                        </a>
                    </li>
                <?php elseif (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'dashboard.php') ? 'active' : '' ?>" href="<?= url('admin/dashboard.php') ?>">
                            <i class="bi bi-speedometer2 me-1"></i>Admin Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'reports.php') ? 'active' : '' ?>" href="<?= url('admin/reports.php') ?>">
                            <i class="bi bi-graph-up me-1"></i>Reports
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <!-- Right Actions (Auth / Profile) -->
            <ul class="navbar-nav align-items-lg-center gap-2">
                <?php if ($user): ?>
                    <?php if (isStudent()): ?>
                        <!-- Notifications Badge -->
                        <li class="nav-item me-lg-2">
                            <a class="nav-link position-relative p-2" href="<?= url('student/notifications.php') ?>" title="Notifications">
                                <i class="bi bi-bell fs-5"></i>
                                <?php if ($unreadNotifs > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                        <?= $unreadNotifs ?>
                                        <span class="visually-hidden">unread notifications</span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- User Account Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="userMenuDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-size: 0.85rem;">
                                <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                            </div>
                            <span class="d-none d-md-inline fw-semibold"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                            <span class="badge <?= isAdmin() ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> d-none d-md-inline-block text-capitalize" style="font-size: 0.7rem;">
                                <?= e($user['role']) ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="userMenuDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-navy"><?= e($user['full_name']) ?></div>
                                <div class="text-muted small"><?= e($user['email']) ?></div>
                            </li>
                            <?php if (isStudent()): ?>
                                <li><a class="dropdown-item py-2" href="<?= url('student/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Student Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('student/profile.php') ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('student/skills.php') ?>"><i class="bi bi-award me-2"></i>My Skills</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('student/applications.php') ?>"><i class="bi bi-file-earmark-check me-2"></i>Application Tracker</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item py-2" href="<?= url('admin/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Admin Dashboard</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('admin/internships.php') ?>"><i class="bi bi-briefcase me-2"></i>Manage Internships</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('admin/applications.php') ?>"><i class="bi bi-file-earmark-text me-2"></i>Manage Applications</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('admin/students.php') ?>"><i class="bi bi-people me-2"></i>Manage Students</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('admin/settings.php') ?>"><i class="bi bi-gear me-2"></i>Portal Settings</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-outline-primary px-3" href="<?= url('login.php') ?>">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-sm btn-primary px-3" href="<?= url('register.php') ?>">
                            <i class="bi bi-person-plus me-1"></i>Register as Student
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Main Page Content Container -->
<main class="py-4">
    <div class="container">
        <?= renderFlash() ?>
    </div>

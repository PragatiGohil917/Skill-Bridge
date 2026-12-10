<?php
/**
 * SkillBridge - Student In-App Notifications
 * Real-time notification center for application updates and status transitions.
 */

$pageTitle = 'Notifications';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$db = getDB();
$student = currentUser();
$studentId = (int)$student['id'];

// Handle Mark All as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_all_read') {
    requireValidCsrf();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$studentId]);
    setFlash('success', 'All notifications marked as read.');
    redirect('student/notifications.php');
}

// Handle Single Mark as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    requireValidCsrf();
    $notifId = (int)($_POST['notification_id'] ?? 0);
    if ($notifId > 0) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notifId, $studentId]);
    }
    redirect('student/notifications.php');
}

// Fetch all notifications for this student
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$studentId]);
$notifications = $stmt->fetchAll();

$unreadCount = getUnreadNotificationCount($studentId);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <div class="card shadow-sm border-0 mb-4 bg-white p-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-bell me-2 text-primary"></i>Notification Center</h4>
                    <p class="text-muted small mb-0">Stay informed about application reviews, status changes, and campus announcements.</p>
                </div>

                <?php if ($unreadCount > 0): ?>
                    <form method="POST" action="notifications.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-check2-all me-1"></i>Mark all as read
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-bell-slash"></i></div>
                    <h5 class="fw-bold text-navy">No notifications yet</h5>
                    <p class="text-muted small">You will receive notifications whenever an application status is updated.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm">
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item p-4 <?= ((int)$n['is_read'] === 0) ? 'bg-blue-50 border-start border-primary border-4' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="fw-bold text-navy mb-0"><?= e($n['title']) ?></h6>
                                        <?php if ((int)$n['is_read'] === 0): ?>
                                            <span class="badge bg-primary" style="font-size: 0.65rem;">New</span>
                                        <?php endif; ?>
                                        <span class="text-muted small">&bull; <?= timeAgo($n['created_at']) ?></span>
                                    </div>
                                    <p class="text-secondary small mb-2"><?= e($n['message']) ?></p>

                                    <?php if (!empty($n['link'])): ?>
                                        <a href="<?= url($n['link']) ?>" class="btn btn-sm btn-link p-0 text-primary text-decoration-none small fw-semibold">
                                            View Details &rarr;
                                        </a>
                                    <?php endif; ?>
                                </div>

                                <?php if ((int)$n['is_read'] === 0): ?>
                                    <form method="POST" action="notifications.php">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="notification_id" value="<?= $n['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0" title="Mark as Read" style="font-size: 0.75rem;">
                                            <i class="bi bi-check"></i> Read
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

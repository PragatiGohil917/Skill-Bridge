<?php
/**
 * SkillBridge - Reports & Analytics Controller
 * Generates platform summaries and CSV exports with spreadsheet formula sanitization.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = getDB();

// Date Filter Parameters
$fromDate = trim($_GET['from_date'] ?? date('Y-m-01', strtotime('-5 months')));
$toDate = trim($_GET['to_date'] ?? date('Y-m-d'));

// ============================================================================
// CSV EXPORT HANDLER
// ============================================================================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $reportType = trim($_GET['type'] ?? 'applications');
    $timestamp = date('Ymd_His');

    if ($reportType === 'students') {
        $filename = "skillbridge_students_report_{$timestamp}.csv";
        $headers = ['Student ID', 'Full Name', 'Email', 'Phone', 'Institution', 'Degree', 'Grad Year', 'Account Status', 'Registered Date'];

        $stmt = $db->prepare("
            SELECT u.id, u.full_name, u.email, u.phone, 
                   p.institution, p.degree, p.graduation_year,
                   IF(u.is_active = 1, 'Active', 'Deactivated') AS account_status,
                   u.created_at
            FROM users u
            LEFT JOIN student_profiles p ON u.id = p.user_id
            WHERE u.role = 'student' AND DATE(u.created_at) BETWEEN ? AND ?
            ORDER BY u.created_at DESC
        ");
        $stmt->execute([$fromDate, $toDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);

    } elseif ($reportType === 'internships') {
        $filename = "skillbridge_internships_report_{$timestamp}.csv";
        $headers = ['Internship ID', 'Title', 'Organization', 'Category', 'Work Mode', 'Location', 'Stipend', 'Openings', 'Deadline', 'Status', 'Total Applications'];

        $stmt = $db->prepare("
            SELECT i.id, i.title, i.organization_name, i.category, i.work_mode, i.location, i.stipend, i.openings, i.deadline, i.status,
                   (SELECT COUNT(*) FROM applications WHERE internship_id = i.id) AS app_count
            FROM internships i
            WHERE DATE(i.created_at) BETWEEN ? AND ?
            ORDER BY i.created_at DESC
        ");
        $stmt->execute([$fromDate, $toDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);

    } else { // default 'applications'
        $filename = "skillbridge_applications_report_{$timestamp}.csv";
        $headers = ['Application ID', 'Candidate Name', 'Candidate Email', 'Internship Title', 'Organization', 'Current Status', 'Applied Date', 'Last Updated'];

        $stmt = $db->prepare("
            SELECT a.id, u.full_name, u.email, i.title, i.organization_name, a.status, a.created_at, a.updated_at
            FROM applications a
            JOIN users u ON a.student_id = u.id
            JOIN internships i ON a.internship_id = i.id
            WHERE DATE(a.created_at) BETWEEN ? AND ?
            ORDER BY a.created_at DESC
        ");
        $stmt->execute([$fromDate, $toDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_NUM);
    }

    // Set headers for secure CSV download
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Output UTF-8 BOM so Microsoft Excel reads UTF-8 characters correctly
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);

    foreach ($rows as $row) {
        $safeRow = array_map('escapeCsvValue', $row);
        fputcsv($output, $safeRow);
    }

    fclose($output);
    exit;
}

// ============================================================================
// DASHBOARD REPORTS DATA RETRIEVAL
// ============================================================================
$pageTitle = 'Reports & Institutional Analytics';

// 1. Application Status Breakdown
$statusBreakdownStmt = $db->prepare("
    SELECT status, COUNT(*) AS count
    FROM applications
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status
");
$statusBreakdownStmt->execute([$fromDate, $toDate]);
$statusBreakdown = $statusBreakdownStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 2. Applications by Internship
$appsByIntStmt = $db->prepare("
    SELECT i.id, i.title, i.organization_name, i.openings, i.status,
           COUNT(a.id) AS total_applied,
           SUM(CASE WHEN a.status = 'Accepted' THEN 1 ELSE 0 END) AS accepted_count
    FROM internships i
    LEFT JOIN applications a ON i.id = a.internship_id AND DATE(a.created_at) BETWEEN ? AND ?
    GROUP BY i.id
    ORDER BY total_applied DESC
    LIMIT 8
");
$appsByIntStmt->execute([$fromDate, $toDate]);
$appsByInternship = $appsByIntStmt->fetchAll();

// 3. Monthly Applications Statistics (Past 6 Months)
$monthlyStmt = $db->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') AS month_label,
           COUNT(*) AS total_count
    FROM applications
    WHERE created_at >= (NOW() - INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");
$monthlyStats = $monthlyStmt->fetchAll();

// 4. Student Registration Trend
$regTrendStmt = $db->prepare("
    SELECT COUNT(*) AS total_registrations
    FROM users
    WHERE role = 'student' AND DATE(created_at) BETWEEN ? AND ?
");
$regTrendStmt->execute([$fromDate, $toDate]);
$periodRegistrations = (int)$regTrendStmt->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-3 col-md-4">
        <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-lg-9 col-md-8">
        <!-- Page Header & Filter Form -->
        <div class="card shadow-sm border-0 mb-4 bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-graph-up me-2 text-primary"></i>Reports & Analytics</h4>
                    <p class="text-muted small mb-0">Evaluate student application volumes, acceptance ratios, and export audit spreadsheets.</p>
                </div>
            </div>

            <!-- Date Range Filter Form -->
            <form method="GET" action="reports.php" class="row g-2 pt-2 border-top align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control form-control-sm" value="<?= e($fromDate) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control form-control-sm" value="<?= e($toDate) ?>">
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="bi bi-filter me-1"></i>Apply Filter
                    </button>
                    <a href="reports.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <!-- Export Action Buttons -->
        <div class="card shadow-sm border-0 mb-4 bg-light">
            <div class="card-body p-3">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div class="small text-navy fw-semibold">
                        <i class="bi bi-file-earmark-spreadsheet-fill text-success me-1 fs-5"></i>
                        Export Filtered Dataset to CSV (Formula Injection Protected)
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="reports.php?export=csv&type=applications&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>" class="btn btn-success btn-sm">
                            <i class="bi bi-download me-1"></i>Applications CSV
                        </a>
                        <a href="reports.php?export=csv&type=students&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-download me-1"></i>Students CSV
                        </a>
                        <a href="reports.php?export=csv&type=internships&from_date=<?= urlencode($fromDate) ?>&to_date=<?= urlencode($toDate) ?>" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-download me-1"></i>Internships CSV
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Breakdown & Metrics -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-primary"><?= $periodRegistrations ?></div>
                        <div class="stat-label">Students Registered</div>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-person-plus"></i></div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-warning"><?= ($statusBreakdown['Pending'] ?? 0) + ($statusBreakdown['Under Review'] ?? 0) ?></div>
                        <div class="stat-label">Applications In Review</div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-success"><?= $statusBreakdown['Accepted'] ?? 0 ?></div>
                        <div class="stat-label">Accepted Offers</div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-check-circle"></i></div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="stat-widget">
                    <div>
                        <div class="stat-number text-danger"><?= $statusBreakdown['Rejected'] ?? 0 ?></div>
                        <div class="stat-label">Declined Applications</div>
                    </div>
                    <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-x-circle"></i></div>
                </div>
            </div>
        </div>

        <!-- Applications by Internship Table -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-bar-chart me-2 text-primary"></i>Application Intake by Internship Role</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Role & Organization</th>
                                <th>Openings</th>
                                <th>Total Applied</th>
                                <th>Offers Accepted</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($appsByInternship)): ?>
                                <tr>
                                    <td colspan="5" class="text-center p-4 text-muted">No applications recorded in this period.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($appsByInternship as $row): ?>
                                    <tr>
                                        <td>
                                            <strong class="text-navy"><?= e($row['title']) ?></strong>
                                            <div class="text-muted small"><?= e($row['organization_name']) ?></div>
                                        </td>
                                        <td><?= (int)$row['openings'] ?></td>
                                        <td>
                                            <span class="badge bg-primary px-2 py-1"><?= (int)$row['total_applied'] ?> Applicants</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border px-2 py-1"><?= (int)$row['accepted_count'] ?> Accepted</span>
                                        </td>
                                        <td>
                                            <span class="badge <?= ($row['status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                                <?= e($row['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Monthly Trends Summary -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h6 class="fw-bold text-navy mb-0"><i class="bi bi-calendar3 me-2 text-primary"></i>Monthly Application Intake History</h6>
            </div>
            <div class="card-body p-4">
                <?php if (empty($monthlyStats)): ?>
                    <p class="text-muted small mb-0">No historical monthly data recorded yet.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($monthlyStats as $ms): ?>
                            <div class="col-sm-4 col-md-2 text-center">
                                <div class="p-3 bg-light rounded-3 border">
                                    <div class="text-muted small mb-1"><?= e($ms['month_label']) ?></div>
                                    <div class="fs-4 fw-bold text-navy"><?= (int)$ms['total_count'] ?></div>
                                    <span class="small text-secondary">Submissions</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

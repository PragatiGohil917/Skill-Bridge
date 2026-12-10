<?php
/**
 * SkillBridge - Internship Discovery & Search
 * Search, filter, and discover active internships with sorting and pagination.
 */

$pageTitle = 'Discover Internships';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getDB();
$student = currentUser();
$studentId = $student ? (int)$student['id'] : 0;

// Query Filters
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$workMode = trim($_GET['work_mode'] ?? '');
$location = trim($_GET['location'] ?? '');
$sortBy = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

// Build Dynamic SQL Query
$where = ["i.status = 'active'", "i.deadline >= CURRENT_DATE()"];
$params = [];

if (!empty($search)) {
    $where[] = "(i.title LIKE ? OR i.organization_name LIKE ? OR i.description LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($category)) {
    $where[] = "i.category = ?";
    $params[] = $category;
}

if (!empty($workMode)) {
    $where[] = "i.work_mode = ?";
    $params[] = $workMode;
}

if (!empty($location)) {
    $where[] = "i.location LIKE ?";
    $params[] = "%{$location}%";
}

$whereClause = "WHERE " . implode(' AND ', $where);

// Sorting
$orderBy = "i.created_at DESC";
if ($sortBy === 'deadline') {
    $orderBy = "i.deadline ASC";
} elseif ($sortBy === 'title') {
    $orderBy = "i.title ASC";
}

// 1. Get Total Count for Pagination
$countQuery = "SELECT COUNT(*) FROM internships i {$whereClause}";
$countStmt = $db->prepare($countQuery);
$countStmt->execute($params);
$totalRecords = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage);

// 2. Fetch Paginated Records with Required Skills & Application Status for Student
$dataQuery = "
    SELECT i.*,
           GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR '||') AS skills_list,
           app.id AS user_app_id,
           app.status AS user_app_status
    FROM internships i
    LEFT JOIN internship_skills isk ON i.id = isk.internship_id
    LEFT JOIN skills s ON isk.skill_id = s.id AND s.is_active = 1
    LEFT JOIN applications app ON (i.id = app.internship_id AND app.student_id = ?)
    {$whereClause}
    GROUP BY i.id
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
";

$dataParams = array_merge([$studentId], $params);
$dataStmt = $db->prepare($dataQuery);
$dataStmt->execute($dataParams);
$internships = $dataStmt->fetchAll();

// Fetch distinct categories and work modes for dropdowns
$categories = $db->query("SELECT DISTINCT category FROM internships WHERE status = 'active' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <?php if (isStudent()): ?>
        <div class="col-lg-3 col-md-4">
            <?php require_once __DIR__ . '/../includes/student_sidebar.php'; ?>
        </div>
        <div class="col-lg-9 col-md-8">
    <?php else: ?>
        <div class="col-12">
    <?php endif; ?>

        <!-- Page Header & Search Bar -->
        <div class="card shadow-sm border-0 mb-4 bg-white p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><i class="bi bi-briefcase me-2 text-primary"></i>Internship Opportunities</h4>
                    <p class="text-muted small mb-0">Browse through verified campus internship listings matching your interests.</p>
                </div>
                <div class="text-muted small">
                    Showing <strong><?= count($internships) ?></strong> of <strong><?= $totalRecords ?></strong> open roles
                </div>
            </div>

            <!-- Filter Form -->
            <form method="GET" action="internships.php" class="row g-2">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Search by role or company..." value="<?= e($search) ?>">
                    </div>
                </div>

                <div class="col-lg-3 col-md-3 col-6">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($category === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <select name="work_mode" class="form-select">
                        <option value="">Work Mode</option>
                        <option value="Remote" <?= ($workMode === 'Remote') ? 'selected' : '' ?>>Remote</option>
                        <option value="Hybrid" <?= ($workMode === 'Hybrid') ? 'selected' : '' ?>>Hybrid</option>
                        <option value="On-site" <?= ($workMode === 'On-site') ? 'selected' : '' ?>>On-site</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-6">
                    <select name="sort" class="form-select">
                        <option value="newest" <?= ($sortBy === 'newest') ? 'selected' : '' ?>>Latest Posted</option>
                        <option value="deadline" <?= ($sortBy === 'deadline') ? 'selected' : '' ?>>Closing Soon</option>
                        <option value="title" <?= ($sortBy === 'title') ? 'selected' : '' ?>>Title (A-Z)</option>
                    </select>
                </div>

                <div class="col-lg-1 col-md-2 col-6 d-grid">
                    <button type="submit" class="btn btn-primary" title="Filter results">
                        <i class="bi bi-funnel-fill"></i>
                    </button>
                </div>
            </form>

            <?php if (!empty($search) || !empty($category) || !empty($workMode) || $sortBy !== 'newest'): ?>
                <div class="mt-2 pt-2 border-top d-flex align-items-center gap-2 small">
                    <span class="text-muted">Active filters applied:</span>
                    <a href="internships.php" class="text-danger text-decoration-none"><i class="bi bi-x-circle me-1"></i>Clear all filters</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Listings Grid -->
        <?php if (empty($internships)): ?>
            <div class="card border-0 shadow-sm p-5 text-center">
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-search"></i></div>
                    <h5 class="fw-bold text-navy">No internships matched your criteria</h5>
                    <p class="text-muted small">Try adjusting your keywords, work mode, or category filters.</p>
                    <a href="internships.php" class="btn btn-outline-primary btn-sm mt-2">Reset Filters</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 mb-4">
                <?php foreach ($internships as $item): ?>
                    <?php
                    $skills = !empty($item['skills_list']) ? explode('||', $item['skills_list']) : [];
                    $hasApplied = !empty($item['user_app_id']);
                    ?>
                    <div class="col-lg-6">
                        <div class="card h-100 card-hover border-0 shadow-sm">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        <?= e($item['category']) ?>
                                    </span>
                                    <span class="badge bg-light text-dark border small">
                                        <i class="bi bi-clock me-1"></i>Deadline: <?= formatDate($item['deadline']) ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold text-navy mb-1"><?= e($item['title']) ?></h5>
                                <div class="text-muted small mb-3">
                                    <i class="bi bi-building me-1"></i><strong><?= e($item['organization_name']) ?></strong> &bull;
                                    <i class="bi bi-geo-alt me-1"></i><?= e($item['location']) ?> (<?= e($item['work_mode']) ?>)
                                </div>

                                <p class="text-secondary small mb-3 flex-grow-1">
                                    <?= e(mb_strimwidth($item['description'], 0, 150, '...')) ?>
                                </p>

                                <!-- Skills required pills -->
                                <div class="mb-3 d-flex flex-wrap gap-1">
                                    <?php foreach (array_slice($skills, 0, 4) as $sk): ?>
                                        <span class="badge bg-light text-secondary border small font-monospace"><?= e($sk) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($skills) > 4): ?>
                                        <span class="badge bg-light text-muted border small">+<?= count($skills) - 4 ?> more</span>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                                    <div>
                                        <span class="text-muted small d-block">Stipend & Duration</span>
                                        <strong class="text-navy"><?= e($item['stipend']) ?></strong>
                                        <span class="text-muted small">(<?= e($item['duration']) ?>)</span>
                                    </div>
                                    <div class="d-flex gap-2 align-items-center">
                                        <?php if ($hasApplied): ?>
                                            <?= getStatusBadge($item['user_app_status']) ?>
                                            <a href="<?= url('student/application-details.php?id=' . $item['user_app_id']) ?>" class="btn btn-outline-secondary btn-sm">
                                                View
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= url('student/internship-details.php?id=' . $item['id']) ?>" class="btn btn-primary btn-sm px-3 fw-semibold">
                                                Details & Apply &rarr;
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination Component -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Internship pagination" class="d-flex justify-content-center">
                    <ul class="pagination shadow-sm">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

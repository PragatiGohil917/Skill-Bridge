<?php
/**
 * SkillBridge — Student Skill & Internship Portal
 * Public Landing Page
 */

$pageTitle = 'Connect Skills with Opportunities';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$db = getDB();

// 1. Fetch Real Platform Statistics from Database
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_active = 1")->fetchColumn();
$activeInternships = (int)$db->query("SELECT COUNT(*) FROM internships WHERE status = 'active' AND deadline >= CURRENT_DATE()")->fetchColumn();
$totalSkills = (int)$db->query("SELECT COUNT(*) FROM skills WHERE is_active = 1")->fetchColumn();
$totalApplications = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();

// 2. Fetch Featured Internships from Database
$featStmt = $db->query("
    SELECT i.*, 
           GROUP_CONCAT(s.name ORDER BY s.name SEPARATOR '||') AS required_skills_list
    FROM internships i
    LEFT JOIN internship_skills isk ON i.id = isk.internship_id
    LEFT JOIN skills s ON isk.skill_id = s.id AND s.is_active = 1
    WHERE i.status = 'active' AND i.deadline >= CURRENT_DATE()
    GROUP BY i.id
    ORDER BY i.created_at DESC
    LIMIT 4
");
$featuredInternships = $featStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section mb-5 rounded-4 shadow-sm text-center text-lg-start position-relative">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="hero-badge mb-3">
                    <i class="bi bi-stars"></i> Campus Internship Portal 2026-2027
                </div>
                <h1 class="display-4 fw-bold mb-3 tracking-tight text-white">
                    Connect Your <span class="text-info">Skills</span> With Verified <span class="text-warning">Opportunities</span>
                </h1>
                <p class="lead text-light opacity-90 mb-4" style="max-width: 620px;">
                    SkillBridge empowers students to showcase technical competencies, discover curated internships matching their profile, and track applications with complete transparency.
                </p>

                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?= url(isStudent() ? 'student/dashboard.php' : 'admin/dashboard.php') ?>" class="btn btn-primary btn-lg px-4 shadow">
                            <i class="bi bi-speedometer2 me-2"></i>Go to My Dashboard
                        </a>
                        <a href="<?= url('student/internships.php') ?>" class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-search me-2"></i>Browse Internships
                        </a>
                    <?php else: ?>
                        <a href="<?= url('register.php') ?>" class="btn btn-primary btn-lg px-4 shadow">
                            <i class="bi bi-person-plus me-2"></i>Register as Student
                        </a>
                        <a href="<?= url('student/internships.php') ?>" class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-search me-2"></i>Explore Opportunities
                        </a>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-4 mt-5 pt-3 border-top border-light border-opacity-25 text-light small justify-content-center justify-content-lg-start">
                    <div><i class="bi bi-shield-check text-info me-1 fs-5"></i> 100% Verified Posts</div>
                    <div><i class="bi bi-file-earmark-pdf text-warning me-1 fs-5"></i> PDF Resume Intake</div>
                    <div><i class="bi bi-bell text-success me-1 fs-5"></i> Status Alerts</div>
                </div>
            </div>

            <div class="col-lg-5 d-none d-lg-block">
                <!-- Visual Card Displaying Real Platform Data -->
                <div class="card bg-navy border-secondary border-opacity-25 shadow-lg p-3 text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge bg-primary px-3 py-2">Platform Overview</span>
                            <span class="badge bg-success-subtle text-success"><i class="bi bi-circle-fill me-1 small"></i>Live Database</span>
                        </div>
                        <h5 class="fw-bold mb-4">Empowering Campus Careers</h5>
                        
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <div class="fs-3 fw-bold text-info"><?= $activeInternships ?></div>
                                    <div class="small text-secondary">Active Openings</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <div class="fs-3 fw-bold text-warning"><?= $totalStudents ?></div>
                                    <div class="small text-secondary">Enrolled Students</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <div class="fs-3 fw-bold text-success"><?= $totalSkills ?></div>
                                    <div class="small text-secondary">Catalogued Skills</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
                                    <div class="fs-3 fw-bold text-light"><?= $totalApplications ?></div>
                                    <div class="small text-secondary">Total Submissions</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top border-secondary border-opacity-25 small text-secondary d-flex justify-content-between align-items-center">
                            <span>Relational Schema Connected</span>
                            <span class="text-info font-monospace">MySQL / MariaDB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Quick Search & Discovery Banner -->
<section class="mb-5">
    <div class="card shadow-sm border-0 bg-white p-4">
        <form method="GET" action="<?= url('student/internships.php') ?>" class="row g-3 align-items-center">
            <div class="col-lg-5 col-md-6">
                <label class="form-label small fw-semibold text-muted mb-1">Keywords / Title / Organization</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="e.g. Web Development, Apex, Python...">
                </div>
            </div>
            <div class="col-lg-3 col-md-3 col-6">
                <label class="form-label small fw-semibold text-muted mb-1">Work Mode</label>
                <select name="work_mode" class="form-select">
                    <option value="">All Work Modes</option>
                    <option value="Remote">Remote</option>
                    <option value="Hybrid">Hybrid</option>
                    <option value="On-site">On-site</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <label class="form-label small fw-semibold text-muted mb-1">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <option value="Software Engineering">Software Engineering</option>
                    <option value="Frontend Development">Frontend Development</option>
                    <option value="Data & AI">Data & AI</option>
                    <option value="Design">Design</option>
                    <option value="Cloud & DevOps">Cloud & DevOps</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-12 d-grid">
                <label class="form-label d-none d-lg-block small mb-1">&nbsp;</label>
                <button type="submit" class="btn btn-primary py-2 fw-semibold">
                    <i class="bi bi-funnel me-1"></i>Find Roles
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Featured Internships Section -->
<section class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-navy mb-1">Featured Internships</h3>
            <p class="text-muted small mb-0">Recently published opportunities actively accepting student applications.</p>
        </div>
        <a href="<?= url('student/internships.php') ?>" class="btn btn-outline-primary btn-sm fw-semibold">
            View All Openings (<?= $activeInternships ?>) &rarr;
        </a>
    </div>

    <?php if (empty($featuredInternships)): ?>
        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-briefcase text-muted display-4 mb-3"></i>
            <h5>No Active Internships Found</h5>
            <p class="text-muted">New opportunities are published regularly by the campus career cell.</p>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($featuredInternships as $internship): ?>
                <?php
                $skills = !empty($internship['required_skills_list']) ? explode('||', $internship['required_skills_list']) : [];
                ?>
                <div class="col-md-6">
                    <div class="card h-100 card-hover border-0 shadow-sm">
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <?= e($internship['category']) ?>
                                </span>
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-clock me-1"></i>Apply by <?= formatDate($internship['deadline']) ?>
                                </span>
                            </div>

                            <h5 class="fw-bold text-navy mb-1"><?= e($internship['title']) ?></h5>
                            <div class="text-muted small mb-3">
                                <i class="bi bi-building me-1"></i><strong><?= e($internship['organization_name']) ?></strong> &bull;
                                <i class="bi bi-geo-alt me-1"></i><?= e($internship['location']) ?> (<?= e($internship['work_mode']) ?>)
                            </div>

                            <p class="text-secondary small mb-3 flex-grow-1">
                                <?= e(mb_strimwidth($internship['description'], 0, 140, '...')) ?>
                            </p>

                            <!-- Required Skills Badges -->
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
                                    <strong class="text-navy"><?= e($internship['stipend']) ?></strong>
                                    <span class="text-muted small">(<?= e($internship['duration']) ?>)</span>
                                </div>
                                <a href="<?= url('student/internship-details.php?id=' . $internship['id']) ?>" class="btn btn-outline-primary btn-sm fw-semibold">
                                    View Details &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- How It Works Section -->
<section class="py-5 my-5 bg-white rounded-4 shadow-sm px-4 px-md-5">
    <div class="text-center mb-5">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 mb-2">Step-by-Step Pathway</span>
        <h3 class="fw-bold text-navy">How SkillBridge Works</h3>
        <p class="text-muted small" style="max-width: 600px; margin: 0 auto;">A seamless, structured process for college students to bridge the gap between classroom theory and real-world internships.</p>
    </div>

    <div class="row g-4 text-center">
        <div class="col-md-3">
            <div class="p-3">
                <div class="rounded-circle bg-primary-subtle text-primary fw-bold mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 1.5rem;">
                    1
                </div>
                <h5 class="fw-bold text-navy">Create Profile</h5>
                <p class="text-muted small">Register with your college email, enter academic qualifications, and complete your bio.</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="p-3">
                <div class="rounded-circle bg-info-subtle text-info fw-bold mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 1.5rem;">
                    2
                </div>
                <h5 class="fw-bold text-navy">Add Skills</h5>
                <p class="text-muted small">Select your verified competencies from our categorized directory across programming, databases, and design.</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="p-3">
                <div class="rounded-circle bg-warning-subtle text-warning fw-bold mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 1.5rem;">
                    3
                </div>
                <h5 class="fw-bold text-navy">Apply with PDF</h5>
                <p class="text-muted small">Upload your resume in PDF format with an optional personalized cover letter before deadlines close.</p>
            </div>
        </div>

        <div class="col-md-3">
            <div class="p-3">
                <div class="rounded-circle bg-success-subtle text-success fw-bold mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 1.5rem;">
                    4
                </div>
                <h5 class="fw-bold text-navy">Track Status</h5>
                <p class="text-muted small">Receive transparent status updates (Pending, Under Review, Accepted, Rejected) with real-time audit history.</p>
            </div>
        </div>
    </div>
</section>

<!-- Student Benefits Section -->
<section class="mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-6">
            <span class="badge bg-info-subtle text-info border border-info-subtle px-3 py-2 mb-2">Why SkillBridge</span>
            <h3 class="fw-bold text-navy mb-3">Designed Exclusively for Higher Education Placement Cells</h3>
            <p class="text-secondary mb-4">Unlike generalized job boards inundated with spam, SkillBridge maintains high academic fidelity and direct institutional oversight.</p>
            
            <div class="d-flex flex-column gap-3">
                <div class="d-flex align-items-start gap-3">
                    <div class="bg-primary text-white rounded p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="bi bi-file-earmark-lock"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-navy mb-1">Tamper-Proof Resume Handling</h6>
                        <p class="text-muted small mb-0">PDF-only validation, random cryptographic storage filenames, and authorized download controllers.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-3">
                    <div class="bg-success text-white rounded p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-navy mb-1">Transparent Milestones</h6>
                        <p class="text-muted small mb-0">Every administrative action records an audit trail entry with reviewer timestamps and candidate notifications.</p>
                    </div>
                </div>

                <div class="d-flex align-items-start gap-3">
                    <div class="bg-warning text-dark rounded p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                        <i class="bi bi-shield-slash"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-navy mb-1">Zero Duplicate Submissions</h6>
                        <p class="text-muted small mb-0">Database-enforced unique constraints strictly prevent accidental duplicate applications to the same role.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 bg-light">
                <div class="card-body">
                    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-chat-quote-fill text-primary me-2"></i>Student Demonstrations & Feedback</h5>
                    <div class="alert alert-info border-0 py-2 small mb-4">
                        <i class="bi bi-info-circle me-1"></i>Sample institutional feedback demonstrating platform user experience:
                    </div>

                    <div class="card border-0 shadow-xs mb-3">
                        <div class="card-body p-3">
                            <p class="small text-secondary mb-2">"SkillBridge made applying for semester internships effortless. Knowing my application status was recorded with real-time timestamps gave me complete peace of mind."</p>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.8rem;">AS</div>
                                <div>
                                    <div class="fw-semibold small text-navy">Aarav Sharma</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">B.Tech CSE '27 (Sample Student Profile)</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-xs">
                        <div class="card-body p-3">
                            <p class="small text-secondary mb-2">"The skill tagging system accurately filtered opportunities matching my exact tech stack. Uploading resumes with PDF verification was super quick."</p>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.8rem;">RV</div>
                                <div>
                                    <div class="fw-semibold small text-navy">Riya Verma</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">MCA '26 (Sample Student Profile)</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<!-- Frequently Asked Questions (FAQ) -->
<section class="mb-5">
    <div class="text-center mb-4">
        <h3 class="fw-bold text-navy">Frequently Asked Questions</h3>
        <p class="text-muted small">Common questions regarding accounts, applications, and requirements.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="accordion shadow-sm" id="accordionFaq">
                <div class="accordion-item border-0 mb-2 rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="headingOne">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                            Who is eligible to register on SkillBridge?
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#accordionFaq">
                        <div class="accordion-body text-secondary small">
                            Any actively enrolled college student pursuing an undergraduate or postgraduate degree may register using their email address. Student accounts are immediately active upon registration.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-2 rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="headingTwo">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            What resume formats and file sizes are supported?
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFaq">
                        <div class="accordion-body text-secondary small">
                            For security and consistent visual formatting, SkillBridge strictly accepts PDF files (<code class="bg-light p-1">.pdf</code>) up to 5 MB in size. Other formats such as Word documents or executables are rejected by server-side MIME verification.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 mb-2 rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="headingThree">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            Can I apply more than once to the same internship listing?
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFaq">
                        <div class="accordion-body text-secondary small">
                            No. SkillBridge enforces a database-level unique constraint preventing duplicate submissions for the same opening. You can track your existing submission and withdraw it if necessary.
                        </div>
                    </div>
                </div>

                <div class="accordion-item border-0 rounded-3 overflow-hidden">
                    <h2 class="accordion-header" id="headingFour">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            How do administrators manage listings and review candidates?
                        </button>
                    </h2>
                    <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#accordionFaq">
                        <div class="accordion-body text-secondary small">
                            Administrators access a dedicated administrative dashboard with role-based access control. They can post openings, review candidate resumes securely, record status transitions with internal notes, and export CSV reports.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Footer Box -->
<section class="mb-5 text-center p-5 rounded-4 bg-navy text-white shadow-sm">
    <h2 class="fw-bold mb-3">Ready to Bridge the Gap Between Your Skills & Career?</h2>
    <p class="lead text-light opacity-90 mb-4" style="max-width: 600px; margin: 0 auto;">Join the platform today to organize your technical competencies and apply for curated internships.</p>
    <div class="d-flex justify-content-center gap-3">
        <?php if (!isLoggedIn()): ?>
            <a href="<?= url('register.php') ?>" class="btn btn-primary btn-lg px-4 fw-semibold">
                <i class="bi bi-person-plus me-1"></i>Create Student Account
            </a>
            <a href="<?= url('login.php') ?>" class="btn btn-outline-light btn-lg px-4">
                <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
            </a>
        <?php else: ?>
            <a href="<?= url('student/internships.php') ?>" class="btn btn-primary btn-lg px-4 fw-semibold">
                <i class="bi bi-search me-1"></i>Explore Open Roles
            </a>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

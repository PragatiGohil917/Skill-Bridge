# SkillBridge — Student Skill & Internship Portal
> **"Connect Skills with Opportunities."**

SkillBridge is a complete, full-stack, college-ready web application designed for campus placement cells and higher education institutions. It connects verified student competencies with curated internship opportunities, featuring transparent milestone tracking, tamper-resistant PDF resume intake, and comprehensive administrative analytics.

---

## 1. Project Overview & Problem Statement

### Problem Statement
Traditional higher education campus recruitment and internship drives frequently suffer from fragmented workflows:
- Students submit resumes via unorganized email threads or spreadsheets without status feedback.
- Placement cells lack structured oversight regarding student technical capabilities and verification.
- Insecure job boards are inundated with unverified external job advertisements, spam, and non-transparent hiring processes.
- Lack of centralized auditing results in lost records, duplicate submissions, and data privacy vulnerabilities.

### Objectives
1. **Centralized Platform:** Establish a unified portal for students and campus placement officers.
2. **Skill Verification:** Catalog competencies using a categorized taxonomy and many-to-many database relationships.
3. **Transparent Milestones:** Track application lifecycles (*Pending*, *Under Review*, *Accepted*, *Rejected*, *Withdrawn*) with reviewer notes and timestamps.
4. **Security by Design:** Enforce prepared statements, CSRF protection, strict PDF MIME upload validation, progressive brute-force login throttling, and role-based access control (RBAC).

---

## 2. Technology Stack

- **Server-Side Engine:** PHP 8.x (Core PHP, procedural & object-oriented helpers)
- **Database Architecture:** MySQL / MariaDB (InnoDB, UTF-8 `utf8mb4_unicode_ci`, Foreign Key constraints)
- **Database Abstraction:** Centralized PDO (PHP Data Objects) with Exception Mode and prepared statements
- **Frontend Presentation:** HTML5, CSS3, Vanilla JavaScript, Bootstrap 5.3 (Self-contained offline assets included)
- **Web Server:** Apache via XAMPP
- **No Heavy Frameworks:** Pure Core PHP without Laravel, React, or Node.js dependencies.

---

## 3. Directory Structure

```text
C:\xampp\htdocs\skillbridge\
├── index.php                      # Public responsive landing page
├── login.php                      # Multi-role authentication with progressive throttling
├── register.php                   # Student registration portal (public cannot create admin)
├── logout.php                     # Secure session termination controller
├── setup-admin.php                # CLI & one-time token browser admin initializer
├── serve-resume.php               # Authorized PDF resume streaming controller
├── test_suite.php                 # Automated test suite (15 integration checks)
├── config/
│   ├── config.php                 # Global constants, paths, and security headers
│   └── database.php               # Centralized PDO singleton with diagnostics
├── includes/
│   ├── auth.php                   # RBAC & authentication guards
│   ├── csrf.php                   # Cryptographic CSRF token generators & validators
│   ├── functions.php              # XSS escaping, profile scoring, notification helpers
│   ├── header.php                 # Global navbar & responsive header
│   ├── footer.php                 # Footer, institutional metadata & scripts
│   ├── student_sidebar.php        # Student panel side navigation
│   └── admin_sidebar.php          # Admin control panel side navigation
├── assets/
│   ├── css/
│   │   ├── bootstrap.min.css      # Offline Bootstrap 5.3 stylesheet
│   │   ├── bootstrap-icons.min.css# Offline Bootstrap Icons stylesheet
│   │   ├── style.css              # Custom SkillBridge design system
│   │   └── fonts/                 # WOFF & WOFF2 icon font binaries
│   └── js/
│       ├── bootstrap.bundle.min.js# Offline Bootstrap JavaScript bundle
│       └── app.js                 # Micro-interactions, confirmation dialogues, timers
├── student/
│   ├── dashboard.php              # Real student KPIs & application status feed
│   ├── profile.php                # Student academic & biographical dossier editor
│   ├── skills.php                 # Many-to-many technical skill assignments
│   ├── internships.php            # Search, filter, sort & paginated listings
│   ├── internship-details.php     # Comprehensive role overview & eligibility
│   ├── apply.php                  # Strict PDF upload & cover letter submission
│   ├── applications.php           # Status-tabbed application tracker
│   ├── application-details.php    # Milestone timeline & voluntary withdrawal
│   └── notifications.php          # In-app alerts & mark-as-read center
├── admin/
│   ├── dashboard.php              # Operational overview & live database KPI cards
│   ├── students.php               # Student directory & account activation toggles
│   ├── student-details.php        # Full student dossier, skills & application history
│   ├── internships.php            # Internship listings management & safe deletion
│   ├── internship-create.php      # Post new role with multi-skill mapping
│   ├── internship-edit.php        # Update role details & synchronize requirements
│   ├── applications.php           # Cross-role application evaluation list
│   ├── application-details.php    # Detailed candidate review, status commitment & notes
│   ├── skills.php                 # Skills catalog manager (prevents orphan relations)
│   ├── reports.php                # Analytics summaries & safe CSV export
│   └── settings.php               # Portal runtime parameters & brand text
├── database/
│   ├── schema.sql                 # Relational schema DDL (11 tables with constraints)
│   └── seed.sql                   # Realistic demonstration dataset
├── uploads/
│   └── resumes/
│       └── .htaccess              # Apache script execution deny rules
├── README.md                      # Project manual & installation guide
├── PROJECT_DOCUMENTATION.md       # College project report with Mermaid diagrams & DFD
└── VIVA_QUESTIONS.md              # Comprehensive PHP & MySQL viva preparation guide
```

---

## 4. Database Architecture Overview

SkillBridge utilizes **`skillbridge_db`** consisting of 11 relational tables:

| Table Name | Purpose | Primary Key | Key Foreign Keys & Constraints |
|---|---|---|---|
| `users` | Accounts for both Students and Admins | `id` | Unique `email`, indexed `role` |
| `student_profiles` | Academic background & portfolio | `id` | Unique `user_id` &rarr; `users(id)` ON DELETE CASCADE |
| `skills` | Global catalog of technical competencies | `id` | Unique `name` |
| `student_skills` | Student assigned skills & proficiencies | `id` | `student_id`, `skill_id`, Unique (`student_id`, `skill_id`) |
| `internships` | Posted internship openings | `id` | `created_by` &rarr; `users(id)` ON DELETE SET NULL |
| `internship_skills` | Prerequisite skills per internship | `id` | Unique (`internship_id`, `skill_id`) |
| `applications` | Student submissions & PDF references | `id` | Unique (`internship_id`, `student_id`) — Prevents duplicate applications |
| `application_status_history` | Audit trail of status transitions | `id` | `application_id`, `changed_by_user_id` |
| `notifications` | In-app alerts for candidates | `id` | `user_id` &rarr; `users(id)` |
| `settings` | Portal runtime configuration | `id` | Unique `setting_key` |
| `login_attempts` | IP & email progressive throttling | `id` | Indexed (`ip_address`, `attempted_at`) |

---

## 5. Installation & XAMPP Setup Instructions

### Prerequisites
- XAMPP with PHP 8.0+ and MySQL/MariaDB.
- Project folder placed at: `C:\xampp\htdocs\skillbridge`.

### Step 1: Start XAMPP Services
1. Open the **XAMPP Control Panel**.
2. Start both **Apache** and **MySQL**.

### Step 2: Import Database Schema and Seed Data
You can import the database using either **phpMyAdmin** or the **MySQL Command Line**:

#### Option A: Via Command Line (Fastest)
Open PowerShell or Command Prompt:
```cmd
cd C:\xampp\htdocs\skillbridge
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root skillbridge_db < database\seed.sql
```

#### Option B: Via phpMyAdmin
1. Open browser: [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/).
2. Create a new database named: `skillbridge_db` (Collation: `utf8mb4_unicode_ci`).
3. Click on **Import**, choose `database/schema.sql`, and execute.
4. Click on **Import**, choose `database/seed.sql`, and execute.

---

## 6. Secure Administrator Initialization

Public registration **strictly creates student accounts only** to prevent privilege escalation.

### Option A: Via PHP CLI (Recommended)
Run the automated CLI setup command:
```cmd
"C:\xampp\php\php.exe" setup-admin.php --name="Portal Administrator" --email="admin@skillbridge.edu" --password="Admin@12345"
```
Or interactively:
```cmd
"C:\xampp\php\php.exe" setup-admin.php
```

### Option B: Browser One-Time Token Fallback
If browser setup is preferred before any admin exists:
1. Navigate to: `http://localhost/skillbridge/setup-admin.php`.
2. Inspect the generated token inside `config/.setup_token`.
3. Complete the form. Upon creation, the setup token is deleted and web-based initialization is permanently locked.

---

## 7. How to Run & Verification Workflows

The local URL to access the portal is:
**[http://localhost/skillbridge/](http://localhost/skillbridge/)**

### Demonstration Credentials

| Role | Email | Password | Access Area |
|---|---|---|---|
| **Student (Pre-seeded)** | `student@skillbridge.edu` | `Student@123` | [Student Dashboard](http://localhost/skillbridge/login.php) |
| **Administrator** | `admin@skillbridge.edu` | `Admin@12345` | [Admin Panel](http://localhost/skillbridge/login.php) |

---

## 8. Guided Testing Workflows

### Student Workflow
1. Log in as `student@skillbridge.edu` with `Student@123`.
2. Visit **My Profile** (`student/profile.php`): Fill in degree, university, graduation year, and bio. Observe profile strength bar dynamically update.
3. Visit **My Skills** (`student/skills.php`): Add languages and frameworks (e.g. JavaScript, PHP).
4. Visit **Browse Internships** (`student/internships.php`): Use search keyword, filter by Remote or On-site, filter by category.
5. Click **Details & Apply** on an active role (e.g. "Full-Stack Web Development Intern").
6. Upload a test `.pdf` resume file (up to 5MB) and write a short cover letter. Click **Submit Application**.
7. Visit **My Applications** (`student/applications.php`): View the newly submitted application marked **Pending**.
8. Click **Details**: Inspect the milestone timeline. Test voluntary **Withdraw Application**.
9. Visit **Notifications** (`student/notifications.php`): Review in-app updates and mark as read.

### Administrator Workflow
1. Log in as `admin@skillbridge.edu` with `Admin@12345`.
2. Inspect the **Admin Dashboard** (`admin/dashboard.php`): View live KPIs populated from MySQL.
3. Visit **Manage Internships** (`admin/internships.php`):
   - Click **Post New Opening** (`admin/internship-create.php`): Publish a role with required skills.
   - Click **Edit**: Update deadline or openings.
   - Test Status Toggle (Active / Inactive).
4. Visit **Manage Applications** (`admin/applications.php`):
   - Filter by status or target role.
   - Click **Review** on a candidate.
   - Click **Open Resume in Viewer**: Inspect secure PDF streaming via `serve-resume.php`.
   - Change status to **Under Review** or **Accepted**, enter internal review feedback, and click **Commit Status Update**.
5. Check student notification: Log back into the student account to verify the instant status notification.
6. Visit **Reports & Analytics** (`admin/reports.php`):
   - Filter by date range.
   - Click **Applications CSV**, **Students CSV**, or **Internships CSV** to download spreadsheet reports with CSV formula injection protection.
7. Visit **Portal Settings** (`admin/settings.php`): Modify portal branding or toggle application intake.

---

## 9. Automated Test Suite

SkillBridge includes an automated test suite verifying all database relations and security utilities. Run it anytime via CLI:
```cmd
"C:\xampp\php\php.exe" test_suite.php
```

---

## 10. Security Controls Implemented

1. **SQL Injection Mitigation:** 100% prepared statements with parameterized queries across all database operations.
2. **Cross-Site Scripting (XSS):** Context-aware output escaping via `e()` helper using `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
3. **Cross-Site Request Forgery (CSRF):** Cryptographic session tokens validated on all POST state changes.
4. **Session Fixation Prevention:** Session identifiers are regenerated upon login using `session_regenerate_id(true)`.
5. **Secure Cookie Configuration:** `HttpOnly`, `SameSite=Lax`, and cookies-only session enforcement.
6. **File Upload Restrictions:**
   - Strict `.pdf` extension check.
   - Binary MIME verification (`application/pdf`, `application/x-pdf`).
   - 5 MB hard limit.
   - Files stored with randomized hexadecimal names (`resume_{student_id}_{internship_id}_{hex}.pdf`).
   - `.htaccess` rule inside `uploads/resumes/` disabling script execution (`php_flag engine off`, deny script execution).
   - Document access routed through `serve-resume.php` which verifies user authentication and ownership before streaming.
7. **Progressive Login Throttling:** Records IP and email attempts in `login_attempts` to lock out brute-force attacks after 5 consecutive failures.
8. **CSV Formula Injection Defense:** Values starting with `=`, `+`, `-`, or `@` are sanitized with leading apostrophes.

---

## 11. Common Errors and Troubleshooting

| Symptom | Probable Cause | Resolution |
|---|---|---|
| **Database Connection Notice (Port 3306)** | MySQL service is stopped in XAMPP | Open XAMPP Control Panel and start MySQL. |
| **Database 'skillbridge_db' does not exist** | Schema not imported | Run `mysql -u root < database\schema.sql`. |
| **"Session Security Verification Failed"** | Form submitted after session timeout or without token | Refresh page and re-submit form. |
| **File upload rejected: "Invalid file format"** | Non-PDF file uploaded | Upload valid PDF document ending in `.pdf`. |
| **"You have already applied for this position"** | Duplicate submission attempt | Expected behavior; candidates may only submit one application per opening. |

---

## 12. Future Enhancements

- Email notification dispatch via SMTP / PHPMailer.
- Multi-evaluator panel interview scoring.
- Automated resume skill keyword matching against internship required competencies.
- Certificate generation for completed internships.

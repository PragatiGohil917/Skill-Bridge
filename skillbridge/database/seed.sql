-- =====================================================================
-- SkillBridge Seed Data
-- Database Name: skillbridge_db
-- Realistic Demonstration Data for Testing
-- Note: Does NOT include a pre-seeded admin account to uphold security.
-- Use `php setup-admin.php` or the one-time browser setup token to create admin.
-- =====================================================================

USE `skillbridge_db`;

-- ---------------------------------------------------------------------
-- 1. Seed Skills (Categorized Directory)
-- ---------------------------------------------------------------------
INSERT INTO `skills` (`name`, `category`, `is_active`) VALUES
('PHP', 'Backend Development', 1),
('MySQL', 'Database', 1),
('JavaScript', 'Frontend Development', 1),
('HTML5 & CSS3', 'Frontend Development', 1),
('Bootstrap', 'Frontend Development', 1),
('React', 'Frontend Development', 1),
('Node.js', 'Backend Development', 1),
('Python', 'Programming Languages', 1),
('Data Analysis', 'Data & AI', 1),
('Machine Learning', 'Data & AI', 1),
('UI/UX Design', 'Design', 1),
('Figma', 'Design', 1),
('Git & GitHub', 'DevOps & Tools', 1),
('Docker', 'DevOps & Tools', 1),
('RESTful APIs', 'Backend Development', 1),
('Java', 'Programming Languages', 1),
('Spring Boot', 'Backend Development', 1),
('Android Development', 'Mobile Development', 1),
('Flutter', 'Mobile Development', 1),
('Cybersecurity Basics', 'Security', 1),
('Technical Writing', 'Content & Communication', 1),
('Cloud Computing (AWS/GCP)', 'Cloud', 1)
ON DUPLICATE KEY UPDATE `category` = VALUES(`category`);

-- ---------------------------------------------------------------------
-- 2. Seed Portal Settings
-- ---------------------------------------------------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`, `description`) VALUES
('portal_name', 'SkillBridge', 'Platform brand name displayed across the portal'),
('portal_tagline', 'Connect Skills with Opportunities.', 'Primary platform tagline'),
('contact_email', 'careers@skillbridge.edu', 'Official contact email for inquiries and support'),
('contact_phone', '+91 80 2345 6789', 'Support telephone line'),
('organization_address', 'Knowledge Park, Campus Sector 4, Bangalore, India', 'Physical institution or administrative address'),
('allow_applications', '1', 'System toggle (1 = enabled, 0 = maintenance mode)'),
('max_upload_size_mb', '5', 'Maximum permissible resume file size in megabytes')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- ---------------------------------------------------------------------
-- 3. Seed Sample Student Account for Immediate Testing
-- Credentials:
-- Email: student@skillbridge.edu
-- Password: Student@123
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `is_active`, `created_at`) VALUES
(1, 'Aarav Sharma', 'student@skillbridge.edu', '$2y$10$R6gc0LOUZCw2/zFaPFXFBOW7E2MwWzE4H.ILxYt8/Mi6xsQIWSBSS', '+91 9876543210', 'student', 1, NOW())
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- Student Profile
INSERT INTO `student_profiles` (`user_id`, `institution`, `degree`, `graduation_year`, `location`, `bio`, `portfolio_url`, `linkedin_url`) VALUES
(1, 'National Institute of Technology', 'B.Tech in Computer Science', 2027, 'Bangalore, Karnataka', 'Enthusiastic computer science undergraduate passionate about full-stack web development, relational database architecture, and building accessible web solutions.', 'https://github.com/aarav-sharma-demo', 'https://linkedin.com/in/aarav-sharma-demo')
ON DUPLICATE KEY UPDATE `institution` = VALUES(`institution`);

-- Student Skills
INSERT INTO `student_skills` (`student_id`, `skill_id`, `proficiency_level`) VALUES
(1, 1, 'Intermediate'), -- PHP
(1, 2, 'Intermediate'), -- MySQL
(1, 3, 'Advanced'),     -- JavaScript
(1, 4, 'Advanced'),     -- HTML5 & CSS3
(1, 13, 'Intermediate') -- Git & GitHub
ON DUPLICATE KEY UPDATE `proficiency_level` = VALUES(`proficiency_level`);

-- ---------------------------------------------------------------------
-- 4. Seed Realistic Internship Opportunities
-- ---------------------------------------------------------------------
INSERT INTO `internships` (`id`, `title`, `organization_name`, `category`, `location`, `work_mode`, `stipend`, `duration`, `description`, `eligibility`, `openings`, `deadline`, `status`) VALUES
(1, 'Full-Stack Web Development Intern', 'Apex Digital Innovations', 'Software Engineering', 'Bangalore, Karnataka', 'Hybrid', '₹18,000 / month', '6 Months', 'Join our core platform engineering team to build scalable enterprise web applications using modern PHP, relational databases, and dynamic frontend components. You will collaborate with senior developers on real-time dashboards and secure RESTful services.', 'Pre-final or final year B.Tech/BCA/MCA students with strong fundamentals in PHP, SQL, HTML/CSS, and JavaScript.', 4, DATE_ADD(CURRENT_DATE, INTERVAL 45 DAY), 'active'),

(2, 'Frontend React Developer Intern', 'PixelCraft Interactive Studio', 'Frontend Development', 'Remote', 'Remote', '₹15,000 / month', '3 Months', 'Work closely with our creative UI/UX team to translate high-fidelity designs into responsive, high-performance web interfaces. Focus on clean component architecture, cross-browser compatibility, and seamless animations.', 'Students pursuing Computer Science, IT, or related degrees with hands-on practice in JavaScript, CSS3, and React.', 3, DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY), 'active'),

(3, 'Data Analytics & Insights Intern', 'Cognitive Metrics Lab', 'Data & AI', 'Hyderabad, Telangana', 'On-site', '₹20,000 / month', '6 Months', 'Assist our analytics team in processing large-scale operational datasets, building interactive visualization dashboards, and writing optimized SQL queries for business intelligence reporting.', 'Undergraduate or postgraduate students in CS, Statistics, or Mathematics with strong SQL and Python skills.', 2, DATE_ADD(CURRENT_DATE, INTERVAL 60 DAY), 'active'),

(4, 'UI/UX Design Intern', 'Vanguard Human-Centered Labs', 'Design', 'Pune, Maharashtra', 'Hybrid', '₹14,000 / month', '4 Months', 'Participate in user research, wireframing, interactive prototyping, and design system maintenance. Work alongside product managers to optimize student onboarding and dashboard experiences.', 'Students with a portfolio demonstrating user empathy, wireframing skills, and proficiency in Figma or Adobe XD.', 2, DATE_ADD(CURRENT_DATE, INTERVAL 25 DAY), 'active'),

(5, 'Cloud Infrastructure & DevOps Intern', 'Skyward Networks', 'Cloud & DevOps', 'Remote', 'Remote', '₹22,000 / month', '6 Months', 'Learn cloud infrastructure provisioning, containerization with Docker, and CI/CD automation pipelines. Ideal for students aspiring to build careers in site reliability engineering.', 'Knowledge of Linux environments, Git, networking basics, and containerization fundamentals.', 2, DATE_ADD(CURRENT_DATE, INTERVAL 40 DAY), 'active'),

(6, 'Technical Content & Documentation Intern', 'CodeSphere Open Knowledge', 'Content & Communication', 'Remote', 'Remote', '₹12,000 / month', '3 Months', 'Draft comprehensive technical guides, API documentation, developer walkthroughs, and educational programming tutorials for student learning platforms.', 'Excellent written English, ability to explain complex technical concepts simply, and basic coding literacy.', 3, DATE_ADD(CURRENT_DATE, INTERVAL 20 DAY), 'active')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Map Required Skills to Seed Internships
INSERT INTO `internship_skills` (`internship_id`, `skill_id`) VALUES
(1, 1),  -- Full-Stack: PHP
(1, 2),  -- Full-Stack: MySQL
(1, 3),  -- Full-Stack: JavaScript
(1, 13), -- Full-Stack: Git & GitHub
(2, 3),  -- React Intern: JavaScript
(2, 4),  -- React Intern: HTML5 & CSS3
(2, 6),  -- React Intern: React
(3, 2),  -- Data Intern: MySQL
(3, 8),  -- Data Intern: Python
(3, 9),  -- Data Intern: Data Analysis
(4, 11), -- UI/UX: UI/UX Design
(4, 12), -- UI/UX: Figma
(5, 13), -- Cloud: Git & GitHub
(5, 14), -- Cloud: Docker
(5, 22), -- Cloud: Cloud Computing
(6, 21), -- Tech Content: Technical Writing
(6, 4)   -- Tech Content: HTML5 & CSS3
ON DUPLICATE KEY UPDATE `skill_id` = VALUES(`skill_id`);

-- Sample initial notification for the demonstration student
INSERT INTO `notifications` (`user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 'Welcome to SkillBridge!', 'Welcome to SkillBridge — Student Skill & Internship Portal. Complete your profile and add your skills to discover matching internship opportunities.', 'profile.php', 0, NOW());

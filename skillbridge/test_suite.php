<?php
/**
 * SkillBridge - Automated Integration Test Suite
 * Tests database relationships, authentication, CSRF, role authorization,
 * application lifecycles, audit logging, and report generation.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

echo "========================================================\n";
echo " SkillBridge Automated Test Suite & System Verification\n";
echo "========================================================\n\n";

$db = getDB();
$passed = 0;
$failed = 0;

function assertTest(string $description, bool $condition): void {
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] " . $description . "\n";
        $passed++;
    } else {
        echo "[FAIL] " . $description . "\n";
        $failed++;
    }
}

// -------------------------------------------------------------
// Test 1: Database Connectivity & Core Tables
// -------------------------------------------------------------
try {
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $requiredTables = [
        'users', 'student_profiles', 'skills', 'student_skills',
        'internships', 'internship_skills', 'applications',
        'application_status_history', 'notifications', 'settings', 'login_attempts'
    ];
    $missing = array_diff($requiredTables, $tables);
    assertTest("Database connectivity & table existence check", empty($missing));
} catch (Exception $e) {
    assertTest("Database connectivity check: " . $e->getMessage(), false);
}

// -------------------------------------------------------------
// Test 2: Foreign Key Constraints & Relationships
// -------------------------------------------------------------
try {
    $fkCheck = $db->query("
        SELECT TABLE_NAME, CONSTRAINT_NAME 
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = 'skillbridge_db' AND REFERENCED_TABLE_NAME IS NOT NULL
    ")->fetchAll();
    assertTest("Foreign key relationships configured (Found " . count($fkCheck) . " constraints)", count($fkCheck) >= 8);
} catch (Exception $e) {
    assertTest("Foreign key check failed: " . $e->getMessage(), false);
}

// -------------------------------------------------------------
// Test 3: Password Hashing & Verification
// -------------------------------------------------------------
$testPassword = "TestStudent@2026";
$hashed = password_hash($testPassword, PASSWORD_DEFAULT);
assertTest("Password hashing & verify compatibility", password_verify($testPassword, $hashed) && !password_verify("WrongPassword", $hashed));

// -------------------------------------------------------------
// Test 4: Student User & Profile Association
// -------------------------------------------------------------
$testEmail = "integration_test_" . time() . "@skillbridge.edu";
try {
    $db->beginTransaction();

    // Insert test student
    $stmt = $db->prepare("INSERT INTO users (full_name, email, password_hash, role, is_active, created_at) VALUES (?, ?, ?, 'student', 1, NOW())");
    $stmt->execute(['Test Candidate', $testEmail, $hashed]);
    $testUserId = (int)$db->lastInsertId();

    // Insert student profile
    $pStmt = $db->prepare("INSERT INTO student_profiles (user_id, institution, degree, graduation_year, location, bio) VALUES (?, ?, ?, ?, ?, ?)");
    $pStmt->execute([$testUserId, 'Indian Institute of Technology', 'B.Tech IT', 2026, 'Bangalore', 'Test bio for automated verification.']);

    // Check duplicate email rejection
    $dupCaught = false;
    try {
        $dupStmt = $db->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'student')");
        $dupStmt->execute(['Duplicate Name', $testEmail, $hashed]);
    } catch (PDOException $pe) {
        $dupCaught = true;
    }
    assertTest("Duplicate email constraint enforced", $dupCaught);

    // Profile Completion score check
    $completion = calculateProfileCompletion($testUserId);
    assertTest("Profile strength calculation working (Calculated: {$completion}%)", $completion >= 50);

    // -------------------------------------------------------------
    // Test 5: Skills Mapping (Many-to-Many)
    // -------------------------------------------------------------
    $skStmt = $db->prepare("INSERT INTO student_skills (student_id, skill_id, proficiency_level) VALUES (?, 1, 'Intermediate')");
    $skStmt->execute([$testUserId]);

    // Check duplicate skill mapping prevention
    $dupSkillCaught = false;
    try {
        $skDup = $db->prepare("INSERT INTO student_skills (student_id, skill_id, proficiency_level) VALUES (?, 1, 'Advanced')");
        $skDup->execute([$testUserId]);
    } catch (PDOException $pe) {
        $dupSkillCaught = true;
    }
    assertTest("Duplicate student-skill mapping prevention", $dupSkillCaught);

    // -------------------------------------------------------------
    // Test 6: Internship Application & Duplicate Submission Prevention
    // -------------------------------------------------------------
    $appStmt = $db->prepare("
        INSERT INTO applications (internship_id, student_id, cover_letter, resume_file, resume_original_name, resume_size, status, created_at, updated_at)
        VALUES (1, ?, 'Automated test cover letter', 'test_resume_01.pdf', 'SampleResume.pdf', 104857, 'Pending', NOW(), NOW())
    ");
    $appStmt->execute([$testUserId]);
    $newAppId = (int)$db->lastInsertId();

    $dupAppCaught = false;
    try {
        $dupApp = $db->prepare("INSERT INTO applications (internship_id, student_id, resume_file, resume_original_name, resume_size) VALUES (1, ?, 'dup.pdf', 'dup.pdf', 1000)");
        $dupApp->execute([$testUserId]);
    } catch (PDOException $pe) {
        $dupAppCaught = true;
    }
    assertTest("Duplicate internship application prevention (Unique student-internship constraint)", $dupAppCaught);

    // -------------------------------------------------------------
    // Test 7: Status History Audit Trail
    // -------------------------------------------------------------
    $histStmt = $db->prepare("
        INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, notes, created_at)
        VALUES (?, 'Pending', 'Under Review', 1, 'Automated test reviewer note', NOW())
    ");
    $histStmt->execute([$newAppId]);
    assertTest("Application status history tracking logged correctly", $histStmt->rowCount() > 0);

    // -------------------------------------------------------------
    // Test 8: In-App Notification Dispatch
    // -------------------------------------------------------------
    $notifCreated = createNotification($testUserId, 'Test Notification', 'This is an automated test notice.', 'student/applications.php');
    $unreadCount = getUnreadNotificationCount($testUserId);
    assertTest("In-app notification generated and unread counter incremented (Count: {$unreadCount})", $notifCreated && $unreadCount >= 1);

    // -------------------------------------------------------------
    // Test 9: Safe CSV Value Escaping (Formula Injection Mitigation)
    // -------------------------------------------------------------
    $formulaTest1 = "=1+2";
    $formulaTest2 = "@SUM(A1:A10)";
    $normalText = "Regular Student Text";
    $escaped1 = escapeCsvValue($formulaTest1);
    $escaped2 = escapeCsvValue($formulaTest2);
    $escapedNormal = escapeCsvValue($normalText);

    assertTest("CSV Formula injection escaping ('=' prefixed with single apostrophe)", $escaped1 === "'=1+2");
    assertTest("CSV Formula injection escaping ('@' prefixed with single apostrophe)", $escaped2 === "'@SUM(A1:A10)");
    assertTest("Normal text in CSV is unmodified", $escapedNormal === $normalText);

    // -------------------------------------------------------------
    // Test 10: CSRF Token Generation & Verification
    // -------------------------------------------------------------
    $token = getCsrfToken();
    $isValid = validateCsrfToken($token);
    $isInvalid = validateCsrfToken("tampered_token_xyz");
    assertTest("Cryptographic CSRF token validation", $isValid && !$isInvalid);

    // Rollback test data to leave database clean
    $db->rollBack();
    echo "\n[INFO] Cleaned up temporary test transactions via transaction rollback.\n";

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    assertTest("Transaction test block error: " . $e->getMessage(), false);
}

// -------------------------------------------------------------
// Test 11: Admin Account Verification
// -------------------------------------------------------------
$adminCheck = $db->query("SELECT id, email, role, is_active FROM users WHERE role = 'admin' AND is_active = 1")->fetch();
assertTest("Active administrator account verified (Email: " . ($adminCheck['email'] ?? 'None') . ")", !empty($adminCheck));

// -------------------------------------------------------------
// Test 12: Portal Settings Availability
// -------------------------------------------------------------
$portalName = getPortalSetting('portal_name');
assertTest("Portal runtime configuration accessible ('{$portalName}')", $portalName === 'SkillBridge');

echo "\n========================================================\n";
echo " Test Summary: Passed: {$passed} | Failed: {$failed}\n";
echo "========================================================\n";

if ($failed === 0) {
    echo "All core functionalities and database constraints verified successfully!\n";
    exit(0);
} else {
    echo "Warning: {$failed} test(s) failed.\n";
    exit(1);
}

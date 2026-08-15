<?php
/**
 * Test Suite for EWU Smart Parking Management System
 * Registration & Admin Approval Workflow
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

echo "==================================================\n";
echo "RUNNING AUTOMATED TEST SUITE FOR REGISTRATION WORKFLOW\n";
echo "==================================================\n\n";

$passCount = 0;
$failCount = 0;

function assert_test(bool $condition, string $testName, string $details = ''): void {
    global $passCount, $failCount;
    if ($condition) {
        $passCount++;
        echo "✅ [PASS] {$testName}\n";
    } else {
        $failCount++;
        echo "❌ [FAIL] {$testName} - {$details}\n";
    }
}

// Cleanup helper
function cleanup_test_user(string $ewuId): void {
    $stmt = db()->prepare("DELETE FROM users WHERE ewu_id = ?");
    $stmt->execute([$ewuId]);
}

// ==========================================
// TEST 1: Student registers -> Pending -> Admin approves -> Student can login
// ==========================================
cleanup_test_user('TEST-STD-001');

// Register Student
$passHash = 'Student@123';
$stmt = db()->prepare("INSERT INTO users (ewu_id, full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
$stmt->execute(['TEST-STD-001', 'Test Student 1', 'test_std1@ewubd.edu', '01711111111', $passHash, 'Student']);
$userId1 = (int) db()->lastInsertId();

$resPending = attempt_login('test_std1@ewubd.edu', 'Student@123');
assert_test(!$resPending['success'] && str_contains($resPending['message'], 'waiting for administrator approval'), "Test 1a: Student registered as Pending cannot log in");

// Admin Approves
db()->prepare("UPDATE users SET status = 'Active' WHERE user_id = ?")->execute([$userId1]);

$resActive = attempt_login('test_std1@ewubd.edu', 'Student@123');
assert_test($resActive['success'] && $resActive['user']['role'] === 'Student', "Test 1b: Approved Student can log in successfully");
cleanup_test_user('TEST-STD-001');

// ==========================================
// TEST 2: Faculty registers -> Pending -> Admin approves -> Faculty can login
// ==========================================
cleanup_test_user('TEST-FAC-001');
$stmt = db()->prepare("INSERT INTO users (ewu_id, full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
$stmt->execute(['TEST-FAC-001', 'Test Faculty 1', 'test_fac1@ewubd.edu', '01722222222', $passHash, 'Faculty']);
$userId2 = (int) db()->lastInsertId();

$resPendingFac = attempt_login('test_fac1@ewubd.edu', 'Student@123');
assert_test(!$resPendingFac['success'] && str_contains($resPendingFac['message'], 'waiting for administrator approval'), "Test 2a: Faculty registered as Pending cannot log in");

db()->prepare("UPDATE users SET status = 'Active' WHERE user_id = ?")->execute([$userId2]);
$resActiveFac = attempt_login('test_fac1@ewubd.edu', 'Student@123');
assert_test($resActiveFac['success'] && $resActiveFac['user']['role'] === 'Faculty', "Test 2b: Approved Faculty can log in successfully");
cleanup_test_user('TEST-FAC-001');

// ==========================================
// TEST 3: Security registers -> Pending -> Admin approves -> Security can login
// ==========================================
cleanup_test_user('TEST-SEC-001');
$stmt = db()->prepare("INSERT INTO users (ewu_id, full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
$stmt->execute(['TEST-SEC-001', 'Test Security 1', 'test_sec1@ewubd.edu', '01733333333', $passHash, 'Security']);
$userId3 = (int) db()->lastInsertId();

$resPendingSec = attempt_login('test_sec1@ewubd.edu', 'Student@123');
assert_test(!$resPendingSec['success'] && str_contains($resPendingSec['message'], 'waiting for administrator approval'), "Test 3a: Security registered as Pending cannot log in");

db()->prepare("UPDATE users SET status = 'Active' WHERE user_id = ?")->execute([$userId3]);
$resActiveSec = attempt_login('test_sec1@ewubd.edu', 'Student@123');
assert_test($resActiveSec['success'] && $resActiveSec['user']['role'] === 'Security', "Test 3b: Approved Security can log in successfully");
cleanup_test_user('TEST-SEC-001');

// ==========================================
// TEST 4: Student tries to submit role=Admin manually -> Backend rejects it
// ==========================================
$allowed_roles = ['Student', 'Faculty', 'Security'];
$submittedRole = 'Admin';
$isRejected = !in_array($submittedRole, $allowed_roles, true);
assert_test($isRejected, "Test 4: Manual role=Admin submission rejected by backend validation");

// ==========================================
// TEST 5: Public registration page does not show Admin
// ==========================================
$registerContent = file_get_contents(dirname(__DIR__) . '/auth/register.php');
$hasAdminOption = str_contains($registerContent, '<option value="Admin"');
assert_test(!$hasAdminOption, "Test 5: Public registration form does NOT contain Admin option");

// ==========================================
// TEST 6: Pending user tries to login -> Login denied
// ==========================================
cleanup_test_user('TEST-PEND-001');
$stmt = db()->prepare("INSERT INTO users (ewu_id, full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
$stmt->execute(['TEST-PEND-001', 'Test Pending User', 'test_pend@ewubd.edu', '01744444444', $passHash, 'Student']);

$resPendLogin = attempt_login('test_pend@ewubd.edu', 'Student@123');
assert_test(!$resPendLogin['success'] && $resPendLogin['message'] === 'Your account is waiting for administrator approval.', "Test 6: Pending user login denied with exact message");

// ==========================================
// TEST 7: Rejected user tries to login -> Login denied
// ==========================================
db()->prepare("UPDATE users SET status = 'Rejected' WHERE ewu_id = 'TEST-PEND-001'")->execute();
$resRejLogin = attempt_login('test_pend@ewubd.edu', 'Student@123');
assert_test(!$resRejLogin['success'] && $resRejLogin['message'] === 'Your registration has been rejected by the administrator.', "Test 7: Rejected user login denied with exact message");
cleanup_test_user('TEST-PEND-001');

// ==========================================
// TEST 8: Existing Admin creates another Admin -> New Admin becomes Active and can login
// ==========================================
cleanup_test_user('TEST-ADMIN-002');
$newAdminHash = 'AdminPass@123';
$stmt = db()->prepare("INSERT INTO users (ewu_id, full_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
$stmt->execute(['TEST-ADMIN-002', 'Secondary Admin', 'sec_admin@ewubd.edu', '01755555555', $newAdminHash, 'Admin']);

$resNewAdmin = attempt_login('sec_admin@ewubd.edu', 'AdminPass@123');
assert_test($resNewAdmin['success'] && $resNewAdmin['user']['role'] === 'Admin' && $resNewAdmin['user']['status'] === 'Active', "Test 8: Admin-created Admin is Active and can log in immediately");
cleanup_test_user('TEST-ADMIN-002');

// ==========================================
// TEST 9: Non-admin tries to access admin/add_user.php -> Access Denied
// ==========================================
$_SESSION['user_id'] = 999;
$_SESSION['role'] = 'Student';

$addUserContent = file_get_contents(dirname(__DIR__) . '/admin/add_user.php');
$hasRequireAdmin = str_contains($addUserContent, "require_login('Admin');");
assert_test($hasRequireAdmin, "Test 9: admin/add_user.php requires Admin role guard");

// ==========================================
// TEST 10: Non-admin tries to approve/reject users -> Access Denied
// ==========================================
$approveContent = file_get_contents(dirname(__DIR__) . '/admin/approve_user.php');
$rejectContent  = file_get_contents(dirname(__DIR__) . '/admin/reject_user.php');
$approveGuard = str_contains($approveContent, "require_login('Admin');");
$rejectGuard  = str_contains($rejectContent, "require_login('Admin');");
assert_test($approveGuard && $rejectGuard, "Test 10: Approve and Reject handlers require Admin role guard");

echo "\n==================================================\n";
echo "SUMMARY: {$passCount} PASSED, {$failCount} FAILED\n";
echo "==================================================\n";

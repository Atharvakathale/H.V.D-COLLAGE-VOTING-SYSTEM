<?php
// ============================================================
// EMERGENCY FIX SCRIPT
// Run this in browser ONCE to fix all issues:
// http://localhost/collage%20voting%20system/fix_passwords.php
// OR
// http://localhost/voting/fix_passwords.php
// ============================================================

$host = 'localhost';
$db   = 'college_voting_system';
$user = 'root';
$pass = '';

echo "<pre style='font-family:monospace;background:#111;color:#0f0;padding:20px;font-size:1rem'>";
echo "=== HVD College Voting System – Emergency Fix ===\n\n";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Fix Admin password
    $adminHash = password_hash('admin123', PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE admins SET password=? WHERE email='admin@college.edu'")->execute([$adminHash]);
    echo "✅ Admin password reset → admin123\n";

    // 2. Fix HOD password
    $hodHash = password_hash('hod123', PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE hods SET password=? WHERE email='hod.cs@college.edu'")->execute([$hodHash]);
    echo "✅ HOD password reset   → hod123\n";

    // 2.5 Fix/Add Teacher
    $teacherHash = password_hash('teacher123', PASSWORD_BCRYPT);
    
    // Get a valid department ID dynamically
    $dept = $pdo->query("SELECT id FROM departments LIMIT 1")->fetch();
    $deptId = $dept ? $dept['id'] : null;

    // Check if any teacher exists
    $tCheck = $pdo->query("SELECT id FROM teachers WHERE email='teacher.cs@college.edu'")->fetch();
    if (!$tCheck && $deptId) {
        $pdo->prepare("INSERT INTO teachers (teacher_id, full_name, email, password, department_id, is_active, is_approved, email_verified) VALUES (?, ?, ?, ?, ?, 1, 1, 1)")->execute([
            'TCH1001', 'Demo Teacher', 'teacher.cs@college.edu', $teacherHash, $deptId
        ]);
        echo "✅ Teacher created      → teacher.cs@college.edu\n";
    } else if ($tCheck) {
        $pdo->prepare("UPDATE teachers SET password=? WHERE email='teacher.cs@college.edu'")->execute([$teacherHash]);
    } else {
        echo "⚠️ Could not create teacher (No department found in DB!)\n";
    }
    echo "✅ Teacher password reset→ teacher123\n";

    // 3. Clear ALL failed login attempts
    $pdo->exec("DELETE FROM failed_logins");
    echo "✅ Failed login attempts cleared (no more 15-min block)\n";

    // 4. Clear expired OTPs
    $pdo->exec("DELETE FROM otp_verification WHERE expires_at < NOW()");
    echo "✅ Expired OTPs cleaned up\n";

    // 5. Verify passwords work
    $row = $pdo->query("SELECT password FROM admins WHERE email='admin@college.edu'")->fetch();
    $ok  = password_verify('admin123', $row['password']);
    echo "\n🔐 Admin password verify: " . ($ok ? "PASS ✅" : "FAIL ❌") . "\n";

    $hodRow = $pdo->query("SELECT password FROM hods WHERE email='hod.cs@college.edu'")->fetch();
    $hodOk  = password_verify('hod123', $hodRow['password']);
    echo "🔐 HOD password verify:  " . ($hodOk ? "PASS ✅" : "FAIL ❌") . "\n";

    echo "\n=== READY TO LOGIN ===\n";
    echo "Admin   → admin@college.edu      / admin123\n";
    echo "HOD     → hod.cs@college.edu     / hod123\n";
    echo "Teacher → teacher.cs@college.edu / teacher123\n";
    echo "\nLogin URL: <a href='login.php?role=teacher' style='color:#06b6d4'>login.php?role=teacher</a>\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Make sure MySQL is running and database is imported!\n";
}

echo "</pre>";

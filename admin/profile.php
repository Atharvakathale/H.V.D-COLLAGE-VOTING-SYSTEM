<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$adminId = $_SESSION['user_id'];

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        
        // Handle photo upload
        $photoName = $_SESSION['user_photo'] ?? 'default.png';
        if (!empty($_FILES['profile_photo']['name'])) {
            $up = uploadFile($_FILES['profile_photo'], UPLOAD_PROFILES);
            if ($up['success']) {
                $photoName = $up['filename'];
                $_SESSION['user_photo'] = $photoName;
            } else {
                setFlash('danger', 'Photo upload failed.');
            }
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE admins SET name=?, email=?, profile_photo=? WHERE id=?");
            $stmt->execute([$name, $email, $photoName, $adminId]);
            $_SESSION['user_name'] = $name;
            logActivity($pdo, 'admin', $adminId, 'PROFILE_UPDATED', 'Updated admin profile information');
            setFlash('success', 'Profile updated successfully.');
        } catch (PDOException $e) {
            setFlash('danger', 'Email might already be in use.');
        }
        header('Location: ' . BASE_URL . '/admin/profile.php');
        exit;
    }
    
    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        $admin = $pdo->prepare("SELECT password FROM admins WHERE id=?");
        $admin->execute([$adminId]);
        $hash = $admin->fetchColumn();
        
        if (!password_verify($current, $hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            setFlash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            setFlash('danger', 'New passwords do not match.');
        } else {
            $newHash = hashPassword($new);
            $pdo->prepare("UPDATE admins SET password=? WHERE id=?")->execute([$newHash, $adminId]);
            logActivity($pdo, 'admin', $adminId, 'PASSWORD_CHANGED', 'Admin changed password');
            setFlash('success', 'Password updated successfully.');
        }
        header('Location: ' . BASE_URL . '/admin/profile.php');
        exit;
    }
}

// Fetch current admin details
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id=?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

$pageTitle = 'Admin Profile';
$activeMenu = 'profile'; // Although not in sidebar explicitly, it highlights correctly if matching topbar
$sidebarLinks = [
  ['icon'=>'fas fa-tachometer-alt','label'=>'Dashboard','href'=>BASE_URL.'/admin/index.php','key'=>'dashboard'],
  ['section'=>'ELECTIONS'],
  ['icon'=>'fas fa-vote-yea','label'=>'Elections','href'=>BASE_URL.'/admin/elections.php','key'=>'elections'],
  ['icon'=>'fas fa-user-tie','label'=>'Candidates','href'=>BASE_URL.'/admin/candidates.php','key'=>'candidates'],
  ['icon'=>'fas fa-chart-bar','label'=>'Results','href'=>BASE_URL.'/admin/results.php','key'=>'results'],
  ['section'=>'MANAGEMENT'],
  ['icon'=>'fas fa-building','label'=>'Departments','href'=>BASE_URL.'/admin/departments.php','key'=>'departments'],
  ['icon'=>'fas fa-users','label'=>'Students','href'=>BASE_URL.'/admin/students.php','key'=>'students'],
  ['icon'=>'fas fa-chalkboard-teacher','label'=>'Teachers','href'=>BASE_URL.'/admin/teachers.php','key'=>'teachers'],
  ['icon'=>'fas fa-user-shield','label'=>'HODs','href'=>BASE_URL.'/admin/hods.php','key'=>'hods'],
  ['section'=>'SYSTEM'],
  ['icon'=>'fas fa-bullhorn','label'=>'Announcements','href'=>BASE_URL.'/admin/announcements.php','key'=>'announcements'],
  ['icon'=>'fas fa-bell','label'=>'Notifications','href'=>BASE_URL.'/admin/notification.php','key'=>'notifications'],
  ['icon'=>'fas fa-history','label'=>'Audit Logs','href'=>BASE_URL.'/admin/audit_logs.php','key'=>'auditlogs'],
  ['icon'=>'fas fa-database','label'=>'Backup','href'=>BASE_URL.'/admin/backup.php','key'=>'backup'],
  ['icon'=>'fas fa-cog','label'=>'Settings','href'=>BASE_URL.'/admin/settings.php','key'=>'settings'],
];
require_once __DIR__ . '/../includes/dashboard_header.php';
?>

<div style="margin-bottom:24px">
  <h2 style="font-size:1.4rem;margin-bottom:4px">Admin Profile</h2>
  <p style="color:var(--text-muted);font-size:0.85rem">Update your administrator account details</p>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Profile Update Form -->
  <div class="glass-card" style="padding:28px">
    <h4 style="font-size:1.1rem;margin-bottom:18px"><i class="fas fa-user-edit" style="color:var(--primary)"></i> Edit Profile</h4>
    
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update_profile">
      
      <!-- Photo -->
      <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px">
        <div style="position:relative">
          <img id="photoPreview" src="<?= BASE_URL ?>/uploads/profiles/<?= htmlspecialchars($admin['profile_photo'] ?? 'default.png') ?>"
               style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--primary)"
               onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
          <label for="photoInput" style="position:absolute;bottom:-4px;right:-4px;width:26px;height:26px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:0.7rem;color:#fff">
            <i class="fas fa-camera"></i>
          </label>
          <input type="file" id="photoInput" name="profile_photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">
        </div>
        <div>
          <div style="font-weight:700;font-size:1.1rem"><?= htmlspecialchars($admin['name']) ?></div>
          <div style="font-size:0.8rem;color:var(--accent)">Super Administrator</div>
          <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px">Click camera icon to change photo</div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($admin['name']) ?>">
      </div>
      
      <div class="form-group">
        <label class="form-label">Email Address *</label>
        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($admin['email']) ?>">
      </div>

      <button type="submit" class="btn btn-primary btn-full"><i class="fas fa-save"></i> Save Profile</button>
    </form>
  </div>

  <!-- Security Details -->
  <div>
    <!-- Change Password Form -->
    <div class="glass-card" style="padding:28px">
      <h4 style="font-size:1.1rem;margin-bottom:18px"><i class="fas fa-lock" style="color:var(--danger)"></i> Change Password</h4>
      
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        
        <div class="form-group">
          <label class="form-label">Current Password *</label>
          <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
        </div>
        
        <div class="form-group">
          <label class="form-label">New Password *</label>
          <input type="password" name="new_password" class="form-control" required placeholder="Min 8 chars" minlength="8">
        </div>
        
        <div class="form-group">
          <label class="form-label">Confirm New Password *</label>
          <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
        </div>

        <button type="submit" class="btn btn-danger btn-full"><i class="fas fa-key"></i> Update Password</button>
      </form>
    </div>
    
    <!-- Account Info -->
    <div class="glass-card" style="padding:24px;margin-top:20px">
        <h4 style="font-size:0.95rem;margin-bottom:14px"><i class="fas fa-info-circle" style="color:var(--accent)"></i> Account Status</h4>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
            <i class="fas fa-calendar-alt" style="color:var(--primary-light);width:16px"></i>
            <span style="font-size:0.8rem;color:var(--text-muted);min-width:100px">Member Since</span>
            <span style="font-size:0.88rem;font-weight:600"><?= date('M d, Y', strtotime($admin['created_at'])) ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
            <i class="fas fa-clock" style="color:var(--primary-light);width:16px"></i>
            <span style="font-size:0.8rem;color:var(--text-muted);min-width:100px">Last Login</span>
            <span style="font-size:0.88rem;font-weight:600"><?= $admin['last_login'] ? date('M d, Y \a\t H:i', strtotime($admin['last_login'])) : 'Never' ?></span>
        </div>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0">
            <i class="fas fa-shield-alt" style="color:var(--success);width:16px"></i>
            <span style="font-size:0.8rem;color:var(--text-muted);min-width:100px">Role Status</span>
            <span class="badge badge-success">Active Administrator</span>
        </div>
    </div>
  </div>
</div>

<script>
function previewPhoto(input) {
  if (!input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => document.getElementById('photoPreview').src = e.target.result;
  reader.readAsDataURL(input.files[0]);
}
</script>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>

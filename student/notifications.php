<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('student');

// Handle mark as read (if we want to do it individually, but getUnreadNotifications might handle global state or just fetch)
// In this system, notifications are often global or role-based, so 'is_read' might not be per-user in the current schema. 
// For now, we will simply list them nicely.

// The $userRole is defined in dashboard_header.php or we can use $_SESSION['user_role']
$role = 'student';
$userId = $_SESSION['user_id'];

// Get all notifications for this role (not just unread)
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE recipient_role IN ('all', ?) OR (recipient_role = ? AND recipient_id = ?)
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$role, $role, $userId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'My Notifications';
$activeMenu = 'notifications';

$sidebarLinks = [
  ['icon'=>'fas fa-tachometer-alt','label'=>'Dashboard','href'=>BASE_URL.'/student/index.php','key'=>'dashboard'],
  ['icon'=>'fas fa-vote-yea','label'=>'Elections','href'=>BASE_URL.'/student/elections.php','key'=>'elections'],
  ['icon'=>'fas fa-poll-h','label'=>'Results','href'=>BASE_URL.'/student/results.php','key'=>'results'],
  ['icon'=>'fas fa-user-circle','label'=>'My Profile','href'=>BASE_URL.'/student/profile.php','key'=>'profile'],
  ['icon'=>'fas fa-certificate','label'=>'Certificate','href'=>BASE_URL.'/student/certificate.php','key'=>'certificate'],
];
require_once __DIR__ . '/../includes/dashboard_header.php';
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
  <div>
    <h2 style="font-size:1.4rem;margin-bottom:4px">Notifications</h2>
    <p style="color:var(--text-muted);font-size:0.85rem">Stay updated with system alerts and announcements</p>
  </div>
</div>

<div style="display:flex;flex-direction:column;gap:14px">
  <?php foreach ($notifications as $n): ?>
    <div class="glass-card" style="padding:22px;display:flex;align-items:flex-start;gap:16px;">
      <?php
        $iconClass = 'fas fa-bell';
        $iconColor = '#3b82f6';
        if($n['type'] === 'success') { $iconClass = 'fas fa-check-circle'; $iconColor = '#10b981'; }
        if($n['type'] === 'warning') { $iconClass = 'fas fa-exclamation-triangle'; $iconColor = '#f59e0b'; }
        if($n['type'] === 'danger')  { $iconClass = 'fas fa-shield-alt'; $iconColor = '#ef4444'; }
      ?>
      <div style="width:46px;height:46px;border-radius:12px;background:rgba(<?= $n['type']==='danger'?'239,68,68':($n['type']==='success'?'16,185,129':($n['type']==='warning'?'245,158,11':'59,130,246')) ?>,0.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.2rem;color:<?= $iconColor ?>">
        <i class="<?= $iconClass ?>"></i>
      </div>
      <div style="flex:1;min-width:0">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;flex-wrap:wrap">
          <div style="font-weight:700;font-size:0.95rem"><?= htmlspecialchars($n['title']) ?></div>
          <span class="badge badge-default" style="font-size:0.68rem"><?= timeAgo($n['created_at']) ?></span>
        </div>
        <p style="font-size:0.88rem;color:var(--text-color);line-height:1.5;margin-bottom:4px"><?= htmlspecialchars($n['message']) ?></p>
        <div style="font-size:0.75rem;color:var(--text-muted)"><?= date('F j, Y, g:i a', strtotime($n['created_at'])) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
  
  <?php if (empty($notifications)): ?>
    <div class="glass-card" style="padding:50px;text-align:center">
      <div style="font-size:3.5rem;margin-bottom:16px;color:rgba(156,163,175,0.4)"><i class="fas fa-bell-slash"></i></div>
      <h3 style="margin-bottom:8px">No Notifications</h3>
      <p style="color:var(--text-muted)">You don't have any notifications at the moment.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>

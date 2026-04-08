<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

// Handle POST request to send new notification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'send') {
        $title = sanitize($_POST['title'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        $recipient_role = $_POST['recipient_role'] ?? 'all';
        $type = $_POST['type'] ?? 'info';

        // Insert notification
        $stmt = $pdo->prepare("INSERT INTO notifications (recipient_role, title, message, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$recipient_role, $title, $message, $type]);

        logActivity($pdo, 'admin', $_SESSION['user_id'], 'NOTIFICATION_SENT', "Sent notification: $title");
        setFlash('success', 'Notification sent successfully.');
        header('Location: ' . BASE_URL . '/admin/notification.php');
        exit;
    }
    if ($action === 'delete') {
        $id = (int)$_POST['notif_id'];
        $pdo->prepare("DELETE FROM notifications WHERE id=?")->execute([$id]);
        setFlash('success', 'Notification deleted.');
        header('Location: ' . BASE_URL . '/admin/notification.php');
        exit;
    }
}

// Fetch recently sent notifications
$notifications = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 50")->fetchAll();

$pageTitle  = 'Send Notifications';
$activeMenu = 'notifications';
$sidebarLinks = [
  ['icon'=>'fas fa-tachometer-alt','label'=>'Dashboard','href'=>BASE_URL.'/admin/index.php','key'=>'dashboard'],
  ['section'=>'SYSTEM'],
  ['icon'=>'fas fa-bullhorn','label'=>'Announcements','href'=>BASE_URL.'/admin/announcements.php','key'=>'announcements'],
  ['icon'=>'fas fa-bell','label'=>'Notifications','href'=>BASE_URL.'/admin/notification.php','key'=>'notifications'],
  ['icon'=>'fas fa-history','label'=>'Audit Logs','href'=>BASE_URL.'/admin/audit_logs.php','key'=>'auditlogs'],
];
require_once __DIR__ . '/../includes/dashboard_header.php';
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
  <div>
    <h2 style="font-size:1.4rem;margin-bottom:4px">Push Notifications</h2>
    <p style="color:var(--text-muted);font-size:0.85rem">Send direct alerts to user dashboards</p>
  </div>
  <button class="btn btn-primary" data-modal-open="notifModal"><i class="fas fa-paper-plane"></i> Send Notification</button>
</div>

<div class="glass-card" style="padding:0;overflow:hidden">
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Type</th>
          <th>To</th>
          <th>Title / Message</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($notifications as $n): ?>
          <tr>
            <td style="font-size:0.8rem;color:var(--text-muted)"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></td>
            <td>
              <?php
                $badgeClass = 'badge-info';
                if($n['type'] === 'success') $badgeClass = 'badge-success';
                if($n['type'] === 'warning') $badgeClass = 'badge-warning';
                if($n['type'] === 'danger') $badgeClass = 'badge-danger';
              ?>
              <span class="badge <?= $badgeClass ?>"><?= ucfirst(htmlspecialchars($n['type'])) ?></span>
            </td>
            <td><span class="badge badge-default"><?= ucfirst(htmlspecialchars($n['recipient_role'])) ?></span></td>
            <td>
              <div style="font-weight:600;font-size:0.9rem"><?= htmlspecialchars($n['title']) ?></div>
              <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px"><?= htmlspecialchars($n['message']) ?></div>
            </td>
            <td>
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete notification record?" title="Delete"><i class="fas fa-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($notifications)): ?>
          <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted)">No notifications sent yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Send Notification Modal -->
<div class="modal-overlay" id="notifModal" style="display:none">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title">Send Notification</h3>
      <button class="modal-close" data-modal-close="notifModal">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" action="">
        <input type="hidden" name="action" value="send">
        
        <div class="form-group">
          <label class="form-label">Recipient Role</label>
          <select name="recipient_role" class="form-control" required>
            <option value="all">All Users</option>
            <option value="student">Students Only</option>
            <option value="teacher">Teachers Only</option>
            <option value="hod">HODs Only</option>
          </select>
        </div>
        
        <div class="form-group">
          <label class="form-label">Notification Type</label>
          <select name="type" class="form-control" required>
            <option value="info">Info (Blue)</option>
            <option value="success">Success (Green)</option>
            <option value="warning">Warning (Yellow)</option>
            <option value="danger">Urgent / Alert (Red)</option>
          </select>
        </div>
        
        <div class="form-group">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" required placeholder="e.g. System Maintenance">
        </div>
        
        <div class="form-group">
          <label class="form-label">Message *</label>
          <textarea name="message" class="form-control" rows="3" required placeholder="Type the notification details here..."></textarea>
        </div>
        
        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px">
          <button type="button" class="btn btn-outline" data-modal-close="notifModal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>

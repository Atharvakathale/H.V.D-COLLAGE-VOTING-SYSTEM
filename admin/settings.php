<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

$pageTitle = 'System Settings';
$activeMenu = 'settings';
$sidebarLinks = [
  ['icon'=>'fas fa-tachometer-alt','label'=>'Dashboard','href'=>BASE_URL.'/admin/index.php','key'=>'dashboard'],
  ['section'=>'SYSTEM'],
  ['icon'=>'fas fa-bullhorn','label'=>'Announcements','href'=>BASE_URL.'/admin/announcements.php','key'=>'announcements'],
  ['icon'=>'fas fa-bell','label'=>'Notifications','href'=>BASE_URL.'/admin/notification.php','key'=>'notifications'],
  ['icon'=>'fas fa-history','label'=>'Audit Logs','href'=>BASE_URL.'/admin/audit_logs.php','key'=>'auditlogs'],
  ['icon'=>'fas fa-database','label'=>'Backup','href'=>BASE_URL.'/admin/backup.php','key'=>'backup'],
  ['icon'=>'fas fa-cog','label'=>'Settings','href'=>BASE_URL.'/admin/settings.php','key'=>'settings'],
];
require_once __DIR__ . '/../includes/dashboard_header.php';
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
  <div>
    <h2 style="font-size:1.4rem;margin-bottom:4px">System Configuration</h2>
    <p style="color:var(--text-muted);font-size:0.85rem">View and manage global variables and system utilities</p>
  </div>
</div>

<div class="grid-2">
  <!-- Global Configurations View -->
  <div class="glass-card" style="padding:24px">
    <h4 style="font-size:1.1rem;margin-bottom:18px"><i class="fas fa-sliders-h" style="color:var(--primary)"></i> Current Settings</h4>
    <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:15px">
      These variables are defined in <code>includes/config.php</code> and are loaded automatically.
    </p>
    
    <table class="table" style="box-shadow:none;border:1px solid var(--border)">
      <tbody>
        <tr>
          <td style="font-weight:600;width:40%">SITE_NAME</td>
          <td><code><?= htmlspecialchars(SITE_NAME) ?></code></td>
        </tr>
        <tr>
          <td style="font-weight:600">APP BASE_URL</td>
          <td><code><?= htmlspecialchars(BASE_URL) ?></code></td>
        </tr>
        <tr>
          <td style="font-weight:600">OTP EXPIRY</td>
          <td><?= OTP_EXPIRY_MINUTES ?> Minutes</td>
        </tr>
        <tr>
          <td style="font-weight:600">SESSION TIMEOUT</td>
          <td><?= SESSION_TIMEOUT_MINUTES ?> Minutes</td>
        </tr>
        <tr>
          <td style="font-weight:600">DATABASE NAME</td>
          <td><code><?= htmlspecialchars(DB_NAME) ?></code></td>
        </tr>
        <tr>
          <td style="font-weight:600">TIMEZONE</td>
          <td><code><?= date_default_timezone_get() ?></code></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- System Utilities -->
  <div class="glass-card" style="padding:24px">
    <h4 style="font-size:1.1rem;margin-bottom:18px"><i class="fas fa-tools" style="color:var(--warning)"></i> Utilities & Tools</h4>
    
    <div style="display:flex;flex-direction:column;gap:15px">
      <!-- Database Backup -->
      <div style="padding:16px;border:1px solid var(--border);border-radius:12px;display:flex;justify-content:space-between;align-items:center;background:var(--bg-glass)">
        <div>
          <div style="font-weight:600;margin-bottom:4px">Database Backup</div>
          <div style="font-size:0.8rem;color:var(--text-muted)">Export SQL dump of all votes and data.</div>
        </div>
        <a href="<?= BASE_URL ?>/admin/backup.php" class="btn btn-outline"><i class="fas fa-download"></i> Backup</a>
      </div>

      <!-- Test Email/OTP -->
      <div style="padding:16px;border:1px solid var(--border);border-radius:12px;display:flex;justify-content:space-between;align-items:center;background:var(--bg-glass)">
        <div>
          <div style="font-weight:600;margin-bottom:4px">Check System Debug</div>
          <div style="font-size:0.8rem;color:var(--text-muted)">View live debug logs and states.</div>
        </div>
        <a href="<?= BASE_URL ?>/debug.php" target="_blank" class="btn btn-outline"><i class="fas fa-bug"></i> Debug</a>
      </div>
      
      <!-- Fix Passwords Utility -->
      <div style="padding:16px;border:1px solid var(--border);border-radius:12px;display:flex;justify-content:space-between;align-items:center;background:rgba(239, 68, 68, 0.05)">
        <div>
          <div style="font-weight:600;margin-bottom:4px;color:var(--danger)">Fix Dummy Passwords</div>
          <div style="font-size:0.8rem;color:var(--text-muted)">Run setup script to ensure hashes are correct.</div>
        </div>
        <a href="<?= BASE_URL ?>/fix_passwords.php" target="_blank" class="btn btn-danger btn-sm"><i class="fas fa-tools"></i> Run Fix</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>

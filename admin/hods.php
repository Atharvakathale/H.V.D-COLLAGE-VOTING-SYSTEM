<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $teacher_id = sanitize($_POST['teacher_id']);
        $dept_id = (int)($_POST['department_id']);
        $mobile = sanitize($_POST['mobile']);
        // Default password for new HODs is their teacher ID, hashed
        $password = password_hash($teacher_id, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO hods (name, email, password, teacher_id, department_id, mobile) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $password, $teacher_id, $dept_id, $mobile]);
            logActivity($pdo, 'admin', $_SESSION['user_id'], 'HOD_ADDED', "Added HOD: $name");
            setFlash('success', 'HOD added successfully. Default password is their Teacher ID.');
        } catch (PDOException $e) {
            setFlash('danger', 'Error adding HOD. Ensure Email and Teacher ID are unique.');
        }
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['hod_id'];
        $pdo->prepare("UPDATE hods SET is_active=1-is_active WHERE id=?")->execute([$id]);
        setFlash('success', 'HOD status toggled.');
    } elseif ($action === 'delete') {
        $id = (int)$_POST['hod_id'];
        $pdo->prepare("DELETE FROM hods WHERE id=?")->execute([$id]);
        logActivity($pdo, 'admin', $_SESSION['user_id'], 'HOD_DELETED', "Deleted HOD ID: $id");
        setFlash('success', 'HOD deleted.');
    }
    header('Location: ' . BASE_URL . '/admin/hods.php');
    exit;
}

$search = trim($_GET['q'] ?? '');
$where = ['1=1'];
$params = [];
if ($search) {
    $where[] = '(h.name LIKE ? OR h.teacher_id LIKE ? OR h.email LIKE ?)';
    $like = "%{$search}%";
    $params = array_merge($params, [$like, $like, $like]);
}

$stmt = $pdo->prepare("
    SELECT h.*, d.name as dept_name 
    FROM hods h 
    LEFT JOIN departments d ON h.department_id = d.id 
    WHERE " . implode(' AND ', $where) . " 
    ORDER BY h.created_at DESC
");
$stmt->execute($params);
$hods = $stmt->fetchAll();

$departments = getDepartments($pdo);

$pageTitle = 'Manage HODs';
$activeMenu = 'hods';
$sidebarLinks = [
  ['icon'=>'fas fa-tachometer-alt','label'=>'Dashboard','href'=>BASE_URL.'/admin/index.php','key'=>'dashboard'],
  ['section'=>'ELECTIONS'],
  ['icon'=>'fas fa-vote-yea','label'=>'Elections','href'=>BASE_URL.'/admin/elections.php','key'=>'elections'],
  ['section'=>'MANAGEMENT'],
  ['icon'=>'fas fa-building','label'=>'Departments','href'=>BASE_URL.'/admin/departments.php','key'=>'departments'],
  ['icon'=>'fas fa-users','label'=>'Students','href'=>BASE_URL.'/admin/students.php','key'=>'students'],
  ['icon'=>'fas fa-chalkboard-teacher','label'=>'Teachers','href'=>BASE_URL.'/admin/teachers.php','key'=>'teachers'],
  ['icon'=>'fas fa-user-shield','label'=>'HODs','href'=>BASE_URL.'/admin/hods.php','key'=>'hods'],
];
require_once __DIR__ . '/../includes/dashboard_header.php';
?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px">
  <div>
    <h2 style="font-size:1.4rem;margin-bottom:4px">Manage HODs</h2>
    <p style="color:var(--text-muted);font-size:0.85rem">Add and manage Head of Departments</p>
  </div>
  <button class="btn btn-primary" data-modal-open="addHodModal"><i class="fas fa-plus"></i> Add HOD</button>
</div>

<div class="filter-row">
  <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <div style="position:relative">
      <i class="fas fa-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted)"></i>
      <input type="text" name="q" class="form-control" placeholder="Search HODs..." value="<?= htmlspecialchars($search) ?>" style="padding-left:44px;max-width:240px">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?>
      <a href="?q=" class="btn btn-outline btn-sm">Clear</a>
    <?php endif; ?>
  </form>
</div>

<div class="glass-card" style="padding:0;overflow:hidden;margin-top:20px">
  <div class="table-wrapper">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>HOD Info</th>
          <th>HOD ID</th>
          <th>Department</th>
          <th>Mobile</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hods as $h): ?>
          <tr class="<?= !$h['is_active'] ? 'opacity-50' : '' ?>">
            <td style="color:var(--text-muted);font-size:0.8rem"><?= $h['id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <img src="<?= BASE_URL ?>/uploads/profiles/<?= htmlspecialchars($h['profile_photo']) ?>"
                     style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--border)"
                     onerror="this.src='<?= BASE_URL ?>/assets/images/default-avatar.png'">
                <div>
                  <div style="font-weight:600;font-size:0.9rem"><?= htmlspecialchars($h['name']) ?></div>
                  <div style="font-size:0.75rem;color:var(--text-muted)"><?= htmlspecialchars($h['email']) ?></div>
                </div>
              </div>
            </td>
            <td><code style="font-size:0.8rem"><?= htmlspecialchars($h['teacher_id']) ?></code></td>
            <td><?= htmlspecialchars($h['dept_name'] ?? '—') ?></td>
            <td style="font-size:0.85rem"><?= htmlspecialchars($h['mobile'] ?? '—') ?></td>
            <td>
              <span class="badge <?= $h['is_active'] ? 'badge-success' : 'badge-danger' ?>">
                <?= $h['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div style="display:flex;gap:6px">
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="hod_id" value="<?= $h['id'] ?>">
                  <button type="submit" class="btn btn-sm <?= $h['is_active'] ? 'btn-warning' : 'btn-success' ?>" title="Toggle Status">
                    <i class="fas <?= $h['is_active'] ? 'fa-ban' : 'fa-check' ?>"></i>
                  </button>
                </form>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="hod_id" value="<?= $h['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger" data-confirm="Delete this HOD permanently?" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($hods)): ?>
          <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted)">No HODs found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add HOD Modal -->
<div class="modal-overlay" id="addHodModal" style="display:none">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <h3 class="modal-title">Add New HOD</h3>
      <button class="modal-close" data-modal-close="addHodModal">✕</button>
    </div>
    <div class="modal-body">
      <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="name" class="form-control" required placeholder="e.g. Dr. John Doe">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input type="email" name="email" class="form-control" required placeholder="hod@college.edu">
        </div>
        <div class="form-group">
          <label class="form-label">Teacher/HOD ID *</label>
          <input type="text" name="teacher_id" class="form-control" required placeholder="e.g. HOD-CS-001">
        </div>
        <div class="form-group">
          <label class="form-label">Mobile Number</label>
          <input type="text" name="mobile" class="form-control" placeholder="10-digit number">
        </div>
        <div class="form-group">
          <label class="form-label">Department *</label>
          <select name="department_id" class="form-control" required>
            <option value="">-- Select Department --</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <p style="font-size:0.8rem;color:var(--text-muted);margin-bottom:12px">Note: The default password will be the user's Teacher ID.</p>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button type="button" class="btn btn-outline" data-modal-close="addHodModal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add HOD</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/dashboard_footer.php'; ?>

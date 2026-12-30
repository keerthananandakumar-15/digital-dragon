<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Profile';
$pdo = getDB();

$eid = (int)$user['id'];

// Handle contact details update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_contact') {
    verify_csrf();
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');

    if ($full_name === '' || $email === '') {
        set_flash('error', 'Full name and email are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please enter a valid email address.');
    } else {
        // Ensure email isn't already used by another account
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $chk->execute([$email, $eid]);
        if ($chk->fetch()) {
            set_flash('error', 'That email address is already in use by another account.');
        } else {
            $initials = make_initials($full_name);
            $upd = $pdo->prepare("
                UPDATE users
                SET full_name = ?, email = ?, phone = ?, avatar_initials = ?
                WHERE id = ?
            ");
            $upd->execute([$full_name, $email, $phone ?: null, $initials, $eid]);

            // Keep session in sync if stored there
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['full_name']       = $full_name;
                $_SESSION['user']['email']           = $email;
                $_SESSION['user']['phone']           = $phone;
                $_SESSION['user']['avatar_initials'] = $initials;
            }

            log_activity($eid, 'Profile Updated', "{$full_name} updated contact details.");
            set_flash('success', 'Contact details updated successfully.');
        }
    }
    header('Location: ' . BASE_URL . '/employee/profile.php');
    exit;
}

// Fetch fresh profile + assigned manager name
$stmt = $pdo->prepare("
    SELECT u.*,
           (SELECT m.full_name
            FROM manager_employees me
            JOIN users m ON m.id = me.manager_id
            WHERE me.employee_id = u.id
            LIMIT 1) AS assigned_manager
    FROM users u
    WHERE u.id = ?
");
$stmt->execute([$eid]);
$profile = $stmt->fetch() ?: $user;

$initials     = $profile['avatar_initials'] ?: make_initials($profile['full_name']);
$is_intern    = (strcasecmp($profile['employment_type'] ?? '', 'Intern') === 0);
$role_label   = $is_intern ? 'Intern' : 'Employee';
$joined_fmt   = !empty($profile['joining_date']) ? date('j M Y', strtotime($profile['joining_date'])) : '—';
$status_label = ucfirst(strtolower($profile['status'] ?? 'active'));
$daily_target = (int)($profile['daily_target'] ?? 2);

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div style="margin-bottom:20px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My profile</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Your account details and sign-in credentials.
  </p>
</div>

<!-- Card 1: Profile Summary & 3-Column Details Grid -->
<div class="card" style="margin-bottom:20px;">
  <!-- Top Row: Avatar + Name / ID · Designation + Role Badge -->
  <div style="display:flex;align-items:center;gap:14px;padding-bottom:18px;border-bottom:1px solid var(--border-color);margin-bottom:18px;">
    <div style="
      width:52px;height:52px;border-radius:50%;flex-shrink:0;
      display:flex;align-items:center;justify-content:center;
      background:rgba(214,173,84,.18);border:1px solid var(--border-gold);
      color:var(--gold-light);font-weight:700;font-size:18px;
    ">
      <?= e($initials) ?>
    </div>
    <div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong style="font-size:18px;color:var(--text-white,#fff);"><?= e($profile['full_name']) ?></strong>
        <span class="badge" style="
          background:<?= $is_intern ? 'rgba(245,158,11,.15)' : 'rgba(214,173,84,.16)' ?>;
          color:<?= $is_intern ? '#fbbf24' : 'var(--gold-light)' ?>;
        "><?= e($role_label) ?></span>
      </div>
      <div style="font-size:12.5px;color:var(--text-muted);margin-top:3px;">
        <?= e($profile['user_code'] ?: '—') ?> &middot; <?= e($profile['designation'] ?: $role_label) ?>
      </div>
    </div>
  </div>

  <!-- 3-Column Metadata Grid -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px 24px;font-size:13.5px;">
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Employee ID</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['user_code'] ?: '—') ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Email</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['email']) ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Contact Number</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['phone'] ?: '—') ?></strong>
    </div>

    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Designation</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['designation'] ?: $role_label) ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Department</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['department'] ?: '—') ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Assigned Manager</div>
      <strong style="color:var(--text-white,#fff);"><?= e($profile['assigned_manager'] ?: '—') ?></strong>
    </div>

    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Joining Date</div>
      <strong style="color:var(--text-white,#fff);"><?= e($joined_fmt) ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Account Status</div>
      <strong style="color:<?= strcasecmp($status_label, 'Active') === 0 ? 'var(--success)' : 'var(--danger)' ?>;"><?= e($status_label) ?></strong>
    </div>
    <div>
      <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Daily Target</div>
      <strong style="color:var(--gold-light);"><?= $daily_target ?> <?= $daily_target === 1 ? 'deliverable' : 'deliverables' ?></strong>
    </div>
  </div>
</div>

<!-- Card 2: Edit Contact Details (Change Password Box Excluded) -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">Edit contact details</h3>
  </div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_contact">

    <div class="form-group">
      <label>Full name</label>
      <input type="text" name="full_name" class="form-control" value="<?= e($profile['full_name']) ?>" required>
    </div>

    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($profile['email']) ?>" required>
    </div>

    <div class="form-group">
      <label>Contact number</label>
      <input type="text" name="phone" class="form-control" value="<?= e($profile['phone'] ?? '') ?>" placeholder="+91 ...">
    </div>

    <button type="submit" class="btn btn-gold btn-sm">Save changes</button>
  </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'My Team';
$pdo = getDB();

$mid = (int)$user['id'];
$manager_name = $user['full_name'];

// Fetch strictly the employees/interns assigned to this manager
$stmt = $pdo->prepare("
    SELECT u.id,
           u.user_code,
           u.full_name,
           u.email,
           u.phone,
           u.designation,
           u.department,
           u.employment_type,
           u.joining_date,
           u.status,
           u.avatar_initials,
           -- ACTIVE: active tasks not yet completed/approved
           (SELECT COUNT(*)
            FROM tasks t
            WHERE t.assigned_employee_id = u.id
              AND t.assigned_manager_id = ?
              AND t.status NOT IN ('Completed', 'Approved')) AS active_count,
           -- DONE: completed/approved tasks
           (SELECT COUNT(*)
            FROM tasks t
            WHERE t.assigned_employee_id = u.id
              AND t.assigned_manager_id = ?
              AND t.status IN ('Completed', 'Approved')) AS done_count,
           -- OPEN: pending deliverables remaining across active tasks
           (SELECT COALESCE(SUM(GREATEST(t.deliverables_count - t.delivered_count, 0)), 0)
            FROM tasks t
            WHERE t.assigned_employee_id = u.id
              AND t.assigned_manager_id = ?
              AND t.status NOT IN ('Completed', 'Approved')) AS open_deliverables,
           -- LOAD: total deliverables assigned
           (SELECT COALESCE(SUM(t.deliverables_count), 0)
            FROM tasks t
            WHERE t.assigned_employee_id = u.id
              AND t.assigned_manager_id = ?) AS total_load
    FROM manager_employees me
    JOIN users u ON u.id = me.employee_id
    WHERE me.manager_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$mid, $mid, $mid, $mid, $mid]);
$team = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div style="margin-bottom:20px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My team</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Everyone assigned to you, with their current workload and delivery record.
  </p>
</div>

<?php if (empty($team)): ?>
  <div class="card" style="text-align:center;padding:42px 20px;color:var(--text-muted);">
    No employees or interns are assigned to you yet. Ask the Admin to assign team members.
  </div>
<?php else: ?>
  <div class="card-grid-3">
    <?php foreach ($team as $member):
      $initials   = $member['avatar_initials'] ?: make_initials($member['full_name']);
      $is_intern  = (strcasecmp($member['employment_type'] ?? '', 'Intern') === 0);
      $is_active  = (($member['status'] ?? 'active') === 'active');
      $role_label = $is_intern ? 'Intern' : 'Employee';
      $joined_fmt = !empty($member['joining_date']) ? date('j M Y', strtotime($member['joining_date'])) : '—';
    ?>
      <div class="proto-card" style="padding:20px;gap:14px;">
        <!-- Card Top: Avatar + Name/Code/Designation + Employee/Intern Badge -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
          <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            <div style="
              width:42px;height:42px;border-radius:50%;flex-shrink:0;
              display:flex;align-items:center;justify-content:center;
              background:rgba(214,173,84,.16);border:1px solid var(--border-gold);
              color:var(--gold-light);font-weight:700;font-size:14px;
            ">
              <?= e($initials) ?>
            </div>
            <div style="min-width:0;">
              <div style="font-size:15px;font-weight:700;color:var(--text-white,#fff);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= e($member['full_name']) ?>
              </div>
              <div style="font-size:12px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= e($member['user_code'] ?: '—') ?> &middot; <?= e($member['designation'] ?: $role_label) ?>
              </div>
            </div>
          </div>
          <span class="badge" style="
            flex-shrink:0;
            background:<?= $is_intern ? 'rgba(245,158,11,.15)' : 'rgba(214,173,84,.14)' ?>;
            color:<?= $is_intern ? '#fbbf24' : 'var(--gold-light)' ?>;
            border:1px solid <?= $is_intern ? 'rgba(245,158,11,.35)' : 'rgba(214,173,84,.3)' ?>;
          ">
            <?= e($role_label) ?>
          </span>
        </div>

        <!-- Card Body: Department, Reporting Manager, Email, Phone, Joined Date -->
        <div style="font-size:12.5px;color:var(--text-soft);line-height:1.75;display:flex;flex-direction:column;gap:2px;">
          <div>
            <?= e($member['department'] ?: 'General') ?> &middot; Reports to <strong style="color:var(--text-white,#fff);"><?= e($manager_name) ?></strong>
          </div>
          <div style="color:var(--text-muted);">
            &#9993; <?= e($member['email']) ?>
          </div>
          <div style="color:var(--text-muted);">
            &#9742; <?= e($member['phone'] ?: '—') ?>
          </div>
          <div style="color:var(--text-muted);">
            Joined <?= e($joined_fmt) ?>
          </div>
        </div>

        <!-- 4-Column Workload Stats Strip -->
        <div style="
          display:grid;grid-template-columns:repeat(4,1fr);text-align:center;
          padding:12px 0;
          border-top:1px solid var(--border-color);
          border-bottom:1px solid var(--border-color);
        ">
          <div>
            <div style="font-size:16px;font-weight:700;color:var(--text-white,#fff);"><?= (int)$member['active_count'] ?></div>
            <div style="font-size:10px;letter-spacing:.05em;color:var(--text-muted);margin-top:2px;">ACTIVE</div>
          </div>
          <div>
            <div style="font-size:16px;font-weight:700;color:var(--success);"><?= (int)$member['done_count'] ?></div>
            <div style="font-size:10px;letter-spacing:.05em;color:var(--text-muted);margin-top:2px;">DONE</div>
          </div>
          <div>
            <div style="font-size:16px;font-weight:700;color:var(--gold);"><?= (int)$member['open_deliverables'] ?></div>
            <div style="font-size:10px;letter-spacing:.05em;color:var(--text-muted);margin-top:2px;">OPEN</div>
          </div>
          <div>
            <div style="font-size:16px;font-weight:700;color:var(--gold-light);"><?= (int)$member['total_load'] ?></div>
            <div style="font-size:10px;letter-spacing:.05em;color:var(--text-muted);margin-top:2px;">LOAD</div>
          </div>
        </div>

        <!-- Card Footer: Status Pill -->
        <div>
          <?php if ($is_active): ?>
            <span class="badge" style="background:rgba(34,197,94,.14);color:#4ade80;">&#9679; Active</span>
          <?php else: ?>
            <span class="badge" style="background:rgba(239,68,68,.14);color:#f87171;">&#9679; Inactive</span>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

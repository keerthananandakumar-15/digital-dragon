<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Task Monitoring';
$pdo = getDB();

$mid = (int)$user['id'];
$tab = $_GET['tab'] ?? 'All';

$sql = "
    SELECT t.*,
           e.full_name AS employee_name,
           e.user_code AS emp_code,
           s.id AS latest_submission_id,
           s.drive_link AS emp_drive_link,
           s.review_status AS emp_review_status,
           s.submitted_at AS emp_submitted_at
    FROM tasks t
    JOIN users e ON e.id = t.assigned_employee_id
    LEFT JOIN submissions s ON s.id = (
        SELECT s2.id
        FROM submissions s2
        WHERE s2.task_id = t.id
        ORDER BY s2.submitted_at DESC, s2.id DESC
        LIMIT 1
    )
    WHERE t.assigned_manager_id = ?
";
$params = [$mid];

if ($tab === 'In progress') {
    $sql .= " AND t.status IN ('Yet to Start','Acknowledged','Going to Start','In Progress')";
} elseif ($tab === 'Awaiting review') {
    $sql .= " AND t.status = 'Submitted'";
} elseif ($tab === 'Postponed') {
    $sql .= " AND t.status = 'Postponed'";
} elseif ($tab === 'Approved') {
    $sql .= " AND t.status IN ('Approved','Completed')";
} elseif ($tab === 'Overdue') {
    $sql .= " AND t.deadline < CURDATE() AND t.status NOT IN ('Approved','Completed')";
}

$stmt = $pdo->prepare($sql . " ORDER BY t.deadline ASC, t.created_at DESC");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div style="margin-bottom:16px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">Task monitoring</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Track status, review submissions, share/verify Drive links and catch overdue work before it slips.
  </p>
</div>

<div class="proto-tabs">
  <?php foreach (['All','In progress','Awaiting review','Postponed','Approved','Overdue'] as $f): ?>
    <a href="?tab=<?= urlencode($f) ?>" class="btn btn-sm <?= $tab === $f ? 'btn-gold' : 'btn-outline' ?>"><?= e($f) ?></a>
  <?php endforeach; ?>
</div>

<div class="card" style="padding:8px 16px;">
  <?php if (empty($tasks)): ?>
    <div style="text-align:center;padding:34px 12px;color:var(--text-muted);font-size:13px;">No tasks match this filter.</div>
  <?php else: foreach ($tasks as $t):
    $is_overdue = ($t['deadline'] < date('Y-m-d') && !in_array($t['status'], ['Completed','Approved'], true));
  ?>
    <div onclick='openMonDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
         style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:14px 4px;border-bottom:1px solid var(--border-color);">
      <div style="min-width:220px;flex:1;">
        <strong style="color:var(--text-white,#fff);font-size:14px;"><?= e($t['title']) ?></strong>
        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
          <?= e($t['client_name']) ?> &middot; <?= e($t['category']) ?>
        </div>
      </div>
      <div style="min-width:140px;">
        <div style="font-size:13px;color:var(--text-soft);"><?= e($t['employee_name']) ?></div>
        <div style="font-size:11px;color:var(--text-muted);"><?= e($t['emp_code'] ?: '—') ?></div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:12px;">
        <span style="color:var(--text-soft);"><?= e(date('j M Y', strtotime($t['deadline']))) ?></span>
        <strong style="color:var(--gold-light);"><?= (int)$t['delivered_count'] ?>/<?= (int)$t['deliverables_count'] ?></strong>
        <?php if ($is_overdue): ?>
          <span class="badge" style="background:rgba(239,68,68,.2);color:#f87171;">Overdue</span>
        <?php endif; ?>
        <?= risk_badge($t['risk_level']) ?>
        <?= status_badge($t['status']) ?>
        <?php if (!empty($t['drive_link'])): ?>
          <span class="badge" style="background:rgba(214,173,84,.16);color:var(--gold-light);">Drive</span>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<!-- Slide-out Task Details + Drive Share & Verify Drawer -->
<div class="proto-drawer-backdrop" id="monDrawerBackdrop" onclick="closeMonDrawer()"></div>
<div class="proto-drawer" id="monDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 style="color:var(--gold-light);margin:0;">Task details</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeMonDrawer()">Close</button>
  </div>
  <div id="monDrawerBody" style="font-size:13px;line-height:1.7;color:var(--text-soft);margin-bottom:16px;"></div>

  <!-- Share, View & Verify Google Drive Link -->
  <div style="border-top:1px solid var(--border-color);padding-top:14px;">
    <h4 style="margin:0 0 8px 0;color:var(--gold-light);font-size:14px;">Google Drive Link (Share &amp; Verify)</h4>
    <div id="monDriveView" style="margin-bottom:10px;font-size:12.5px;"></div>
    <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_drive_verify">
      <input type="hidden" name="task_id" id="md_task_id">
      <div class="form-group">
        <label>Share / Update Drive Link</label>
        <input type="url" name="drive_link" id="md_drive_link" class="form-control" placeholder="https://drive.google.com/...">
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-outline btn-sm" style="flex:1;">Share / Save Link</button>
        <button type="submit" name="verify_drive" value="1" class="btn btn-gold btn-sm" style="flex:1;">Verify Drive Link</button>
      </div>
    </form>
  </div>
</div>
<!-- Employee's Submitted Drive Link (View & Verify) -->
  <div style="border-top:1px solid var(--border-color);padding-top:14px;margin-top:14px;">
    <h4 style="margin:0 0 8px 0;color:var(--gold-light);font-size:14px;">Employee's Submitted Drive Link</h4>
    <div id="monEmpDriveView" style="margin-bottom:10px;font-size:12.5px;"></div>
    <form action="<?= BASE_URL ?>/actions/task_action.php" method="POST" id="monEmpVerifyForm" style="display:none;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="verify_employee_drive">
      <input type="hidden" name="task_id" id="mev_task_id">
      <input type="hidden" name="submission_id" id="mev_submission_id">
      <button type="submit" class="btn btn-gold btn-sm" style="width:100%;">Verify Employee's Link</button>
    </form>
  </div>

<script>
function openMonDrawer(t) {
  document.getElementById('md_task_id').value = t.id;
  document.getElementById('md_drive_link').value = t.drive_link || '';
  document.getElementById('monDriveView').innerHTML = t.drive_link
    ? 'Current Link: <a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Google Drive &#8599;</a>'
    : '<span style="color:var(--text-muted);">No Drive link attached yet.</span>';

  document.getElementById('monDrawerBody').innerHTML =
    '<p><strong style="color:var(--gold-light);font-size:16px;">' + t.title + '</strong><br><small>' + (t.task_code || '') + ' • ' + (t.category || '') + '</small></p>' +
    '<p><strong>Client:</strong> ' + (t.client_name || '—') + '<br>' +
    '<strong>Employee / Intern:</strong> ' + (t.employee_name || '—') + ' (' + (t.emp_code || '') + ')<br>' +
    '<strong>Deadline:</strong> ' + (t.deadline || '—') + '<br>' +
    '<strong>Time Slot:</strong> ' + (t.time_slot || '—') + '<br>' +
    '<strong>Deliverables:</strong> ' + (t.delivered_count || 0) + ' / ' + (t.deliverables_count || 0) + '<br>' +
    '<strong>Priority:</strong> ' + (t.priority || '—') + ' • <strong>Risk:</strong> ' + (t.risk_level || '—') + '<br>' +
    '<strong>Status:</strong> ' + (t.status || '—') + '</p>' +
    '<p><strong>Instructions:</strong><br>' + (t.instructions || '—') + '</p>';
const empDriveView = document.getElementById('monEmpDriveView');
  const empVerifyForm = document.getElementById('monEmpVerifyForm');
  if (t.emp_drive_link) {
    const statusLabel = t.emp_review_status ? ' &middot; <strong>Status:</strong> ' + t.emp_review_status : '';
    const dateLabel = t.emp_submitted_at ? '<br><small style="color:var(--text-muted);">Submitted: ' + t.emp_submitted_at + '</small>' : '';
    empDriveView.innerHTML =
      '<a href="' + t.emp_drive_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Submitted Work &#8599;</a>' +
      statusLabel + dateLabel;
    document.getElementById('mev_task_id').value = t.id;
    document.getElementById('mev_submission_id').value = t.latest_submission_id || '';
    empVerifyForm.style.display = 'block';
  } else {
    empDriveView.innerHTML = '<span style="color:var(--text-muted);">No submission link uploaded by the employee yet.</span>';
    empVerifyForm.style.display = 'none';
  }
  document.getElementById('monDrawer').classList.add('open');
  document.getElementById('monDrawerBackdrop').classList.add('open');
}
function closeMonDrawer() {
  document.getElementById('monDrawer').classList.remove('open');
  document.getElementById('monDrawerBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Work Schedule';
$pdo = getDB();

$mid  = (int)$user['id'];
$view = in_array($_GET['view'] ?? '', ['day','week','month'], true) ? $_GET['view'] : 'week';
$date = $_GET['date'] ?? date('Y-m-d');
$ts = strtotime($date) ?: time();
$date = date('Y-m-d', $ts);

if ($view === 'day') {
    $start = $end = $date;
    $prev = date('Y-m-d', strtotime($date . ' -1 day'));
    $next = date('Y-m-d', strtotime($date . ' +1 day'));
    $heading = date('l, d F Y', $ts);
} elseif ($view === 'week') {
    $start = date('Y-m-d', strtotime('monday this week', $ts));
    $end   = date('Y-m-d', strtotime('sunday this week', $ts));
    $prev  = date('Y-m-d', strtotime($start . ' -7 days'));
    $next  = date('Y-m-d', strtotime($start . ' +7 days'));
    $heading = date('d M', strtotime($start)) . ' – ' . date('d M Y', strtotime($end));
} else {
    $start = date('Y-m-01', $ts);
    $end   = date('Y-m-t', $ts);
    $prev  = date('Y-m-01', strtotime($start . ' -1 month'));
    $next  = date('Y-m-01', strtotime($start . ' +1 month'));
    $heading = date('F Y', $ts);
}

$stmt = $pdo->prepare("
    SELECT t.*, e.full_name AS employee_name, e.user_code AS emp_code, m.full_name AS manager_name, m.user_code AS mgr_code
    FROM tasks t
    JOIN users e ON e.id = t.assigned_employee_id
    JOIN users m ON m.id = t.assigned_manager_id
    WHERE t.assigned_manager_id = ? AND t.deadline BETWEEN ? AND ?
    ORDER BY t.deadline ASC, t.time_slot ASC
");
$stmt->execute([$mid, $start, $end]);
$tasks = $stmt->fetchAll();

$by_date = [];
foreach ($tasks as $t) $by_date[$t['deadline']][] = $t;

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:10px;">
    <div style="display:flex;gap:6px;">
      <a href="?view=day&date=<?= e($date) ?>" class="btn btn-sm <?= $view==='day'?'btn-gold':'btn-outline' ?>">Day</a>
      <a href="?view=week&date=<?= e($date) ?>" class="btn btn-sm <?= $view==='week'?'btn-gold':'btn-outline' ?>">Week</a>
      <a href="?view=month&date=<?= e($date) ?>" class="btn btn-sm <?= $view==='month'?'btn-gold':'btn-outline' ?>">Month</a>
    </div>
    <div style="display:flex;align-items:center;gap:8px;">
      <a href="?view=<?= e($view) ?>&date=<?= e($prev) ?>" class="btn btn-outline btn-sm">&larr; Prev</a>
      <strong style="color:var(--gold-light);"><?= e($heading) ?></strong>
      <a href="?view=<?= e($view) ?>&date=<?= e($next) ?>" class="btn btn-outline btn-sm">Next &rarr;</a>
    </div>
  </div>

  <?php if ($view === 'day'):
    $slots = ['Morning' => [], 'Afternoon' => [], 'Evening' => []];
    foreach ($tasks as $t) {
        $s = stripos($t['time_slot'], 'Afternoon') !== false ? 'Afternoon' : (stripos($t['time_slot'], 'Evening') !== false ? 'Evening' : 'Morning');
        $slots[$s][] = $t;
    }
  ?>
    <div class="card-grid-3">
      <?php foreach ($slots as $slotName => $list): ?>
        <div class="proto-card">
          <strong style="color:var(--gold);"><?= e($slotName) ?></strong>
          <?php if (empty($list)): ?><small style="color:var(--text-muted);">No tasks scheduled.</small><?php endif; ?>
          <?php foreach ($list as $t): ?>
            <div onclick='openTaskDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                 style="cursor:pointer;padding:10px;border:1px solid var(--border-color);border-radius:8px;background:var(--bg-secondary,#171717);">
              <strong style="color:var(--gold-light);font-size:13px;"><?= e($t['title']) ?></strong>
              <div style="font-size:12px;color:var(--text-soft);"><?= e($t['employee_name']) ?> • <?= (int)$t['deliverables_count'] ?> unit(s)</div>
              <div style="margin-top:4px;"><?= status_badge($t['status']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($view === 'week'): ?>
    <div class="form-grid" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr));">
      <?php for ($i = 0; $i < 7; $i++):
        $d = date('Y-m-d', strtotime("{$start} +{$i} days"));
        $list = $by_date[$d] ?? [];
      ?>
        <div class="proto-card">
          <strong style="font-size:13px;color:<?= $d===date('Y-m-d')?'var(--gold-light)':'var(--text-soft)' ?>;"><?= date('D, d M', strtotime($d)) ?></strong>
          <?php if (empty($list)): ?><small style="color:var(--text-muted);">No tasks</small><?php endif; ?>
          <?php foreach ($list as $t): ?>
            <div onclick='openTaskDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                 style="cursor:pointer;padding:8px;border:1px solid var(--border-color);border-radius:6px;font-size:12px;">
              <strong><?= e($t['title']) ?></strong><br>
              <small style="color:var(--text-muted);"><?= e($t['employee_name']) ?> • <?= e($t['time_slot']) ?></small>
              <div style="margin-top:3px;"><?= status_badge($t['status']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>

  <?php else:
    $daysInMonth = (int)date('t', $ts);
    $firstDow = (int)date('N', strtotime($start));
  ?>
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;font-size:12px;">
      <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dn): ?>
        <div style="text-align:center;color:var(--gold);font-weight:700;padding:4px;"><?= $dn ?></div>
      <?php endforeach; ?>
      <?php for ($b = 1; $b < $firstDow; $b++): ?><div></div><?php endfor; ?>
      <?php for ($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++):
        $d = date('Y-m-', $ts) . str_pad((string)$dayNum, 2, '0', STR_PAD_LEFT);
        $list = $by_date[$d] ?? [];
      ?>
        <div style="min-height:82px;border:1px solid var(--border-color);border-radius:8px;padding:6px;background:var(--bg-primary);">
          <a href="?view=day&date=<?= e($d) ?>" style="font-weight:700;color:<?= $d===date('Y-m-d')?'var(--gold-light)':'var(--text-soft)' ?>;text-decoration:none;"><?= $dayNum ?></a>
          <?php foreach ($list as $t): ?>
            <div onclick='openTaskDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                 style="cursor:pointer;margin-top:4px;padding:3px 5px;border-radius:4px;background:rgba(214,173,84,.18);color:var(--gold-light);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= e($t['title']) ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>

<div class="proto-drawer-backdrop" id="taskDrawerBackdrop" onclick="closeTaskDrawer()"></div>
<div class="proto-drawer" id="taskDrawer">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 style="color:var(--gold-light);margin:0;">Task Details</h3>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeTaskDrawer()">Close</button>
  </div>
  <div id="taskDrawerBody" style="font-size:13px;line-height:1.7;color:var(--text-soft);"></div>
</div>

<script>
function openTaskDrawer(t) {
  const drive = t.drive_link ? '<p><strong>Google Drive:</strong> <a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);">Open Link</a></p>' : '';
  document.getElementById('taskDrawerBody').innerHTML =
    '<p><strong style="color:var(--gold-light);font-size:16px;">' + t.title + '</strong><br><small>' + (t.task_code || '') + ' • ' + (t.category || '') + '</small></p>' +
    '<p><strong>Client:</strong> ' + (t.client_name || '—') + '<br>' +
    '<strong>Employee / Intern:</strong> ' + (t.employee_name || '—') + ' (' + (t.emp_code || '') + ')<br>' +
    '<strong>Manager:</strong> ' + (t.manager_name || '—') + ' (' + (t.mgr_code || '') + ')<br>' +
    '<strong>Deadline:</strong> ' + (t.deadline || '—') + '<br>' +
    '<strong>Time Slot:</strong> ' + (t.time_slot || '—') + '<br>' +
    '<strong>Deliverables:</strong> ' + (t.delivered_count || 0) + ' / ' + (t.deliverables_count || 0) + '<br>' +
    '<strong>Priority:</strong> ' + (t.priority || '—') + ' • <strong>Risk:</strong> ' + (t.risk_level || '—') + '<br>' +
    '<strong>Status:</strong> ' + (t.status || '—') + '</p>' +
    '<p><strong>Instructions:</strong><br>' + (t.instructions || '—') + '</p>' + drive;
  document.getElementById('taskDrawer').classList.add('open');
  document.getElementById('taskDrawerBackdrop').classList.add('open');
}
function closeTaskDrawer() {
  document.getElementById('taskDrawer').classList.remove('open');
  document.getElementById('taskDrawerBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Schedule';
$pdo = getDB();

$eid  = (int)$user['id'];
$view = in_array($_GET['view'] ?? '', ['day', 'week', 'month'], true) ? $_GET['view'] : 'week';
$date = $_GET['date'] ?? date('Y-m-d');
$ts   = strtotime($date) ?: time();
$date = date('Y-m-d', $ts);

if ($view === 'day') {
    $start   = $end = $date;
    $prev    = date('Y-m-d', strtotime($date . ' -1 day'));
    $next    = date('Y-m-d', strtotime($date . ' +1 day'));
    $heading = date('j F Y', $ts);
} elseif ($view === 'week') {
    $start   = date('Y-m-d', strtotime('monday this week', $ts));
    $end     = date('Y-m-d', strtotime('sunday this week', $ts));
    $prev    = date('Y-m-d', strtotime($start . ' -7 days'));
    $next    = date('Y-m-d', strtotime($start . ' +7 days'));
    $heading = date('j M Y', strtotime($start)) . ' – ' . date('j M Y', strtotime($end));
} else {
    $start   = date('Y-m-01', $ts);
    $end     = date('Y-m-t', $ts);
    $prev    = date('Y-m-01', strtotime($start . ' -1 month'));
    $next    = date('Y-m-01', strtotime($start . ' +1 month'));
    $heading = date('F Y', $ts);
}

// Fetch strictly the logged-in employee/intern's tasks for the selected range
$stmt = $pdo->prepare("
    SELECT t.*,
           m.full_name AS manager_name,
           m.user_code AS mgr_code,
           c.full_name AS creator_name
    FROM tasks t
    LEFT JOIN users m ON m.id = t.assigned_manager_id
    LEFT JOIN users c ON c.id = t.created_by
    WHERE t.assigned_employee_id = ?
      AND COALESCE(t.postponed_to_date, t.deadline) BETWEEN ? AND ?
    ORDER BY COALESCE(t.postponed_to_date, t.deadline) ASC, t.time_slot ASC
");
$stmt->execute([$eid, $start, $end]);
$tasks = $stmt->fetchAll();

// Attach display fields + group by effective due date
$by_date = [];
foreach ($tasks as $t) {
    $t['emp_name']       = $user['full_name'];
    $t['emp_code']       = $user['user_code'] ?? '';
    $t['is_overdue']     = ($t['deadline'] < date('Y-m-d') && !in_array($t['status'], ['Completed', 'Approved'], true));
    $t['assigned_fmt']   = !empty($t['allocation_date']) ? date('j M Y', strtotime($t['allocation_date'])) : '—';
    $eff_date            = !empty($t['postponed_to_date']) ? $t['postponed_to_date'] : $t['deadline'];
    $t['deadline_fmt']   = !empty($eff_date) ? date('j M Y', strtotime($eff_date)) : '—';
    $t['updated_fmt']    = !empty($t['updated_at']) ? date('j M Y', strtotime($t['updated_at'])) : $t['assigned_fmt'];
    $t['created_fmt']    = !empty($t['created_at']) ? date('j M Y', strtotime($t['created_at'])) : $t['assigned_fmt'];
    $by_date[$eff_date][] = $t;
}

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div style="margin-bottom:18px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My schedule</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Your assignments by day, week and month, including time slots and deadlines.
  </p>
</div>

<!-- Controls Bar: Day / Week / Month + Prev / Heading / Next -->
<div class="card">
  <div class="card-header" style="flex-wrap:wrap;gap:12px;border-bottom:1px solid var(--border-color);padding-bottom:14px;">
    <div style="display:flex;gap:6px;">
      <a href="?view=day&date=<?= e($date) ?>" class="btn btn-sm <?= $view === 'day' ? 'btn-gold' : 'btn-outline' ?>">Day</a>
      <a href="?view=week&date=<?= e($date) ?>" class="btn btn-sm <?= $view === 'week' ? 'btn-gold' : 'btn-outline' ?>">Week</a>
      <a href="?view=month&date=<?= e($date) ?>" class="btn btn-sm <?= $view === 'month' ? 'btn-gold' : 'btn-outline' ?>">Month</a>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <a href="?view=<?= e($view) ?>&date=<?= e($prev) ?>" class="btn btn-outline btn-sm" aria-label="Previous">&lsaquo;</a>
      <strong style="color:var(--gold-light);min-width:165px;text-align:center;font-size:13.5px;"><?= e($heading) ?></strong>
      <a href="?view=<?= e($view) ?>&date=<?= e($next) ?>" class="btn btn-outline btn-sm" aria-label="Next">&rsaquo;</a>
    </div>
  </div>

  <?php if ($view === 'day'):
    $slots = [
      'Morning'   => ['time' => '9:00 – 13:00',  'items' => []],
      'Afternoon' => ['time' => '13:00 – 17:00', 'items' => []],
      'Evening'   => ['time' => '17:00 – 21:00', 'items' => []],
    ];
    foreach ($by_date[$date] ?? [] as $t) {
        $s = stripos($t['time_slot'], 'Afternoon') !== false ? 'Afternoon'
           : (stripos($t['time_slot'], 'Evening') !== false ? 'Evening' : 'Morning');
        $slots[$s]['items'][] = $t;
    }
  ?>
    <!-- Day View: Morning (9:00-13:00), Afternoon (13:00-17:00), Evening (17:00-21:00) -->
    <div style="display:flex;flex-direction:column;">
      <?php foreach ($slots as $slotName => $slotData): ?>
        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;padding:18px 4px;border-bottom:1px solid var(--border-color);align-items:flex-start;">
          <div>
            <div style="font-size:13.5px;font-weight:700;color:var(--text-white,#fff);"><?= e($slotName) ?></div>
            <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;"><?= e($slotData['time']) ?></div>
          </div>
          <div style="display:flex;flex-direction:column;gap:10px;">
            <?php if (empty($slotData['items'])): ?>
              <div style="font-size:13px;color:var(--text-muted);padding-top:4px;">Nothing scheduled</div>
            <?php else: foreach ($slotData['items'] as $t): ?>
              <div onclick='openSchedDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                   style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 14px;border:1px solid var(--border-color);border-radius:10px;background:var(--bg-primary);transition:border-color .2s;">
                <div>
                  <strong style="color:var(--text-white,#fff);font-size:14px;"><?= e($t['title']) ?></strong>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
                    <?= e($t['client_name']) ?> &middot; <?= (int)$t['deliverables_count'] ?> deliverables
                  </div>
                </div>
                <div><?= status_badge($t['status']) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($view === 'week'): ?>
    <!-- Week View: 7-Column MON–SUN Grid with Task Count Badge -->
    <div style="display:grid;grid-template-columns:repeat(7,minmax(130px,1fr));gap:10px;overflow-x:auto;padding-top:8px;">
      <?php for ($i = 0; $i < 7; $i++):
        $d        = date('Y-m-d', strtotime("{$start} +{$i} days"));
        $is_today = ($d === date('Y-m-d'));
        $list     = $by_date[$d] ?? [];
        $cnt      = count($list);
      ?>
        <div class="proto-card" style="min-height:190px;padding:12px;<?= $is_today ? 'border-color:var(--gold);background:rgba(214,173,84,.06);' : '' ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <a href="?view=day&date=<?= e($d) ?>" style="text-decoration:none;font-size:11.5px;font-weight:700;letter-spacing:.03em;color:<?= $is_today ? 'var(--gold-light)' : 'var(--text-soft)' ?>;">
              <?= strtoupper(date('D', strtotime($d))) ?> <?= date('j', strtotime($d)) ?>
            </a>
            <?php if ($cnt > 0): ?>
              <span style="min-width:18px;height:18px;border-radius:9px;padding:0 5px;background:rgba(214,173,84,.18);color:var(--gold-light);font-size:10.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">
                <?= $cnt ?>
              </span>
            <?php endif; ?>
          </div>

          <?php if (empty($list)): ?>
            <small style="color:var(--text-muted);font-size:11px;">&nbsp;</small>
          <?php else: foreach ($list as $t):
            $dot_color = $t['is_overdue'] ? '#ef4444' : ($t['status'] === 'Approved' || $t['status'] === 'Completed' ? '#22c55e' : ($t['status'] === 'Submitted' ? '#a855f7' : '#d6ad54'));
          ?>
            <div onclick='openSchedDrawer(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                 style="cursor:pointer;padding:9px;border:1px solid var(--border-color);border-radius:8px;font-size:11.5px;background:var(--bg-secondary,#171717);margin-bottom:6px;">
              <strong style="color:var(--text-white,#fff);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= e($t['title']) ?>
              </strong>
              <small style="color:var(--text-muted);display:block;margin-top:2px;">
                <?= e($t['emp_code'] ?: '—') ?> &middot; <?= (int)$t['deliverables_count'] ?> del.
              </small>
              <div style="margin-top:5px;">
                <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:<?= $dot_color ?>;"></span>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      <?php endfor; ?>
    </div>

  <?php else:
    $daysInMonth = (int)date('t', $ts);
    $firstDow    = (int)date('N', strtotime($start)); // 1=Mon..7=Sun
  ?>
    <!-- Month View: Full Calendar Grid with Task Count Labels -->
    <div style="display:grid;grid-template-columns:repeat(7,minmax(95px,1fr));gap:6px;font-size:12px;overflow-x:auto;padding-top:8px;">
      <?php foreach (['MON','TUE','WED','THU','FRI','SAT','SUN'] as $dn): ?>
        <div style="text-align:left;color:var(--text-muted);font-weight:700;padding:6px 8px;font-size:11px;letter-spacing:.04em;"><?= $dn ?></div>
      <?php endforeach; ?>
      <?php for ($b = 1; $b < $firstDow; $b++): ?><div></div><?php endfor; ?>
      <?php for ($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++):
        $d        = date('Y-m-', $ts) . str_pad((string)$dayNum, 2, '0', STR_PAD_LEFT);
        $is_today = ($d === date('Y-m-d'));
        $list     = $by_date[$d] ?? [];
        $cnt      = count($list);
      ?>
        <a href="?view=day&date=<?= e($d) ?>" style="text-decoration:none;display:block;min-height:86px;border:1px solid <?= $is_today ? 'var(--gold)' : 'var(--border-color)' ?>;border-radius:8px;padding:8px;background:<?= $is_today ? 'rgba(214,173,84,.07)' : 'var(--bg-primary)' ?>;">
          <div style="font-weight:700;font-size:12.5px;color:<?= $is_today ? 'var(--gold-light)' : 'var(--text-soft)' ?>;"><?= $dayNum ?></div>
          <?php if ($cnt > 0): ?>
            <div style="font-size:11px;color:var(--gold-light);margin-top:4px;font-weight:600;">
              <?= $cnt ?> <?= $cnt === 1 ? 'task' : 'tasks' ?>
            </div>
          <?php endif; ?>
        </a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Slide-out Task Details Drawer (exact prototype layout) -->
<div class="proto-drawer-backdrop" id="schedDrawerBackdrop" onclick="closeSchedDrawer()"></div>
<div class="proto-drawer" id="schedDrawer">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:16px;">
    <div>
      <h3 id="sd_title" style="color:var(--text-white,#fff);margin:0 0 8px 0;font-size:18px;"></h3>
      <div id="sd_badges" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
    </div>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeSchedDrawer()" aria-label="Close">&times;</button>
  </div>

  <!-- 2-Column Metadata Grid -->
  <div id="sd_meta" style="display:grid;grid-template-columns:1fr 1fr;gap:14px 12px;font-size:12.5px;padding-bottom:16px;border-bottom:1px solid var(--border-color);margin-bottom:16px;"></div>

  <!-- Instructions -->
  <div style="margin-bottom:16px;">
    <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">Instructions</div>
    <div id="sd_instructions" style="font-size:13px;color:var(--text-soft);line-height:1.6;"></div>
    <div id="sd_links" style="margin-top:8px;font-size:12.5px;"></div>
  </div>

  <!-- Action Buttons -->
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <a id="sd_submit_link" href="#" class="btn btn-gold btn-sm" style="flex:1;text-align:center;">Submit completion</a>
    <button type="button" class="btn btn-outline btn-sm" style="flex:1;" onclick="toggleSchedPostpone()">Postpone</button>
  </div>

  <!-- Inline Postpone Form -->
  <form id="sd_postpone_form" action="<?= BASE_URL ?>/actions/postpone_action.php" method="POST"
        style="display:none;border-top:1px solid var(--border-color);padding-top:14px;margin-bottom:16px;">
    <?= csrf_field() ?>
    <input type="hidden" name="task_id" id="sd_postpone_id">
    <div class="form-group">
      <label>Revised Due Date *</label>
      <input type="date" name="revised_date" class="form-control" required>
    </div>
    <div class="form-group">
      <label>Reason for Postponement *</label>
      <textarea name="reason" class="form-control" rows="2" placeholder="Explain why this task is being postponed..." required></textarea>
    </div>
    <button type="submit" class="btn btn-danger btn-sm btn-block">Confirm Postpone</button>
  </form>

  <!-- Task History Timeline -->
  <div style="border-top:1px solid var(--border-color);padding-top:14px;">
    <div style="font-size:10.5px;letter-spacing:.05em;color:var(--text-muted);text-transform:uppercase;margin-bottom:10px;">Task History</div>
    <div id="sd_history" style="font-size:12.5px;color:var(--text-soft);display:flex;flex-direction:column;gap:10px;"></div>
  </div>
</div>

<script>
function openSchedDrawer(t) {
  document.getElementById('sd_title').textContent = t.title || 'Task';

  let badges = '<span class="badge" style="background:rgba(214,173,84,.16);color:var(--gold-light);">' + (t.status || 'Yet to Start') + '</span>';
  if (t.priority) {
    badges += '<span class="badge" style="background:rgba(245,158,11,.16);color:#fbbf24;">' + t.priority + '</span>';
  }
  if (t.is_overdue) {
    badges += '<span class="badge" style="background:rgba(239,68,68,.2);color:#f87171;">Overdue</span>';
  }
  document.getElementById('sd_badges').innerHTML = badges;

  document.getElementById('sd_meta').innerHTML =
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">CLIENT</div><strong style="color:var(--text-white,#fff);">' + (t.client_name || '—') + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">CATEGORY</div><strong style="color:var(--text-white,#fff);">' + (t.category || '—') + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">DELIVERABLES</div><strong style="color:var(--text-white,#fff);">' + (t.delivered_count || 0) + '/' + (t.deliverables_count || 0) + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">TIME SLOT</div><strong style="color:var(--text-white,#fff);">' + (t.time_slot || '—') + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">ASSIGNED</div><strong style="color:var(--text-white,#fff);">' + (t.assigned_fmt || '—') + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">DEADLINE</div><strong style="color:var(--text-white,#fff);">' + (t.deadline_fmt || '—') + '</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">ASSIGNED TO</div><strong style="color:var(--text-white,#fff);">' + (t.emp_name || '—') + ' (' + (t.emp_code || '') + ')</strong></div>' +
    '<div><div style="font-size:10px;color:var(--text-muted);letter-spacing:.05em;">MANAGER</div><strong style="color:var(--text-white,#fff);">' + (t.manager_name || '—') + '</strong></div>';

  document.getElementById('sd_instructions').textContent = t.instructions || 'No instructions provided.';

  let links = '';
  if (t.drive_link) {
    links += '<a href="' + t.drive_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;margin-right:12px;">Open Google Drive &#8599;</a>';
  }
  if (t.reference_link) {
    links += '<a href="' + t.reference_link + '" target="_blank" style="color:var(--gold-light);text-decoration:underline;">Open Reference &#8599;</a>';
  }
  document.getElementById('sd_links').innerHTML = links;

  document.getElementById('sd_history').innerHTML =
    '<div style="display:flex;gap:8px;align-items:flex-start;">' +
      '<span style="width:6px;height:6px;border-radius:50%;background:var(--gold);margin-top:6px;flex-shrink:0;"></span>' +
      '<div><strong style="color:var(--text-white,#fff);">' + (t.status || 'Yet to Start') + '</strong> &middot; ' + (t.emp_name || '') +
      '<br><small style="color:var(--text-muted);">' + (t.updated_fmt || '') + '</small></div>' +
    '</div>' +
    '<div style="display:flex;gap:8px;align-items:flex-start;">' +
      '<span style="width:6px;height:6px;border-radius:50%;background:var(--text-muted);margin-top:6px;flex-shrink:0;"></span>' +
      '<div><strong style="color:var(--text-white,#fff);">Assigned</strong> &middot; ' + (t.creator_name || t.manager_name || 'Admin') +
      '<br><small style="color:var(--text-muted);">' + (t.created_fmt || '') + ' &middot; Work assigned</small></div>' +
    '</div>';

  document.getElementById('sd_submit_link').href = '<?= BASE_URL ?>/employee/submissions.php?task_id=' + t.id;
  document.getElementById('sd_postpone_id').value = t.id;
  document.getElementById('sd_postpone_form').style.display = 'none';
  document.getElementById('schedDrawer').classList.add('open');
  document.getElementById('schedDrawerBackdrop').classList.add('open');
}

function toggleSchedPostpone() {
  const f = document.getElementById('sd_postpone_form');
  f.style.display = (f.style.display === 'none') ? 'block' : 'none';
}

function closeSchedDrawer() {
  document.getElementById('schedDrawer').classList.remove('open');
  document.getElementById('schedDrawerBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

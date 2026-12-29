<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'Weekly Planner';
$pdo = getDB();

$start = date('Y-m-d', strtotime('monday this week'));
$end   = date('Y-m-d', strtotime('sunday this week'));

$stmt = $pdo->prepare("
    SELECT * FROM tasks
    WHERE assigned_employee_id = ? AND deadline BETWEEN ? AND ?
    ORDER BY deadline ASC, time_slot ASC
");
$stmt->execute([$user['id'], $start, $end]);
$by_day = [];
foreach ($stmt->fetchAll() as $t) $by_day[$t['deadline']][] = $t;

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">This Week (<?= date('d M', strtotime($start)) ?> – <?= date('d M Y', strtotime($end)) ?>)</h3></div>
  <div class="form-grid">
    <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("{$start} +{$i} days")); $day_tasks = $by_day[$d] ?? []; ?>
      <div style="border:1px solid var(--border-color);border-radius:10px;padding:14px;background:var(--bg-primary);">
        <div style="font-size:13px;font-weight:700;color:<?= $d === date('Y-m-d') ? 'var(--gold-light)' : 'var(--text-soft)' ?>;margin-bottom:8px;">
          <?= date('D, d M', strtotime($d)) ?>
        </div>
        <?php if (empty($day_tasks)): ?><small style="color:var(--text-muted);">No deadlines</small><?php endif; ?>
        <?php foreach ($day_tasks as $dt): ?>
          <div style="padding:8px;border:1px solid var(--border-color);border-radius:6px;margin-bottom:6px;font-size:12px;">
            <strong><?= e($dt['task_code']) ?></strong><br><?= e($dt['title']) ?><br>
            <small style="color:var(--text-muted);"><?= e($dt['time_slot']) ?></small>
            <div style="margin-top:4px;"><?= status_badge($dt['status']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

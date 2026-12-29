<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role(['admin', 'manager']);
$page_title = 'What-If Risk Simulator';
$pdo = getDB();

if ($user['role_slug'] === 'admin') {
    $employees = $pdo->query("SELECT id, full_name, designation FROM users WHERE role_id = 3 AND status = 'active' ORDER BY full_name")->fetchAll();
} else {
    $eStmt = $pdo->prepare("SELECT u.id, u.full_name, u.designation FROM manager_employees me JOIN users u ON u.id = me.employee_id WHERE me.manager_id = ? AND u.status = 'active' ORDER BY u.full_name");
    $eStmt->execute([$user['id']]);
    $employees = $eStmt->fetchAll();
}

$result = null; $selected_emp = null;
$form = ['employee_id' => (int)($_POST['employee_id'] ?? 0), 'estimated_hours' => (float)($_POST['estimated_hours'] ?? 4.0), 'difficulty' => (int)($_POST['difficulty'] ?? 3), 'deadline' => $_POST['deadline'] ?? date('Y-m-d', strtotime('+1 day')), 'time_slot' => trim($_POST['time_slot'] ?? '09:00 AM - 06:00 PM')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (in_array($form['employee_id'], array_column($employees, 'id'), true)) {
        foreach ($employees as $emp) if ((int)$emp['id'] === $form['employee_id']) { $selected_emp = $emp; break; }
        $result = simulate_workload_risk($form['employee_id'], $form['estimated_hours'], $form['difficulty'], $form['deadline'], $form['time_slot']);
    } else { set_flash('error', 'Select a valid employee from your authorized list.'); }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Simulate New Task Assignment</h3><span class="badge badge-gold">No DB Changes Saved</span></div>
  <form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>Employee *</label><select name="employee_id" class="form-control" required><option value="">-- Choose --</option><?php foreach ($employees as $emp): ?><option value="<?= (int)$emp['id'] ?>" <?= $form['employee_id'] === (int)$emp['id'] ? 'selected' : '' ?>><?= e($emp['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Deadline *</label><input type="date" name="deadline" class="form-control" value="<?= e($form['deadline']) ?>" required></div>
      <div class="form-group"><label>Time Slot *</label><select name="time_slot" class="form-control"><?php foreach (['09:00 AM - 06:00 PM', '09:00 AM - 01:00 PM', '02:00 PM - 06:00 PM', '06:00 PM - 10:00 PM'] as $slot): ?><option <?= $form['time_slot'] === $slot ? 'selected' : '' ?>><?= e($slot) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Est. Hours *</label><input type="number" step="0.5" min="0.5" max="40" name="estimated_hours" class="form-control" value="<?= e((string)$form['estimated_hours']) ?>" required></div>
      <div class="form-group"><label>Difficulty (1-5)</label><select name="difficulty" class="form-control"><?php for ($i=1;$i<=5;$i++): ?><option value="<?= $i ?>" <?= $form['difficulty']===$i?'selected':'' ?>><?= $i ?></option><?php endfor; ?></select></div>
    </div>
    <button type="submit" class="btn btn-gold">Run Simulation</button>
  </form>
</div>
<?php if ($result && $selected_emp): $b = $result['before']; $a = $result['after']; $has_col = !empty($result['collisions']); ?>
  <div class="alert <?= ($has_col || $a['level']==='High') ? 'alert-danger' : 'alert-success' ?>">
    <?php if ($has_col): ?><strong>Collision Detected!</strong> Existing task(s) on <?= e($form['deadline']) ?> (<?= e($form['time_slot']) ?>).
    <?php elseif ($a['level']==='High'): ?><strong>High Overload Risk (<?= $a['score'] ?>/100)!</strong> Consider rescheduling.
    <?php else: ?><strong>Safe to Assign:</strong> Projected workload is <?= e($a['level']) ?> Risk (<?= $a['score'] ?>/100).<?php endif; ?>
  </div>
  <div class="grid-2">
    <div class="card"><div class="card-header"><h3 class="card-title">Before</h3><?= risk_badge($b['level']) ?></div><div class="kpi-value"><?= $b['score'] ?> / 100</div><p style="font-size:13px;color:var(--text-soft);">Tasks: <?= $b['count'] ?> • Hours: <?= $b['hours'] ?> • Due 48h: <?= $b['due_soon'] ?></p></div>
    <div class="card" style="border-color:var(--border-gold);"><div class="card-header"><h3 class="card-title">After</h3><?= risk_badge($a['level']) ?></div><div class="kpi-value"><?= $a['score'] ?> / 100 <small style="font-size:14px;">(<?= $result['delta']>=0?'+'.$result['delta']:$result['delta'] ?> pts)</small></div><p style="font-size:13px;color:var(--text-soft);">Tasks: <?= $a['count'] ?> • Hours: <?= $a['hours'] ?> • Due 48h: <?= $a['due_soon'] ?></p></div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'Submit Deliverables';
$pdo = getDB();
$tStmt = $pdo->prepare("SELECT id, task_code, title FROM tasks WHERE assigned_employee_id = ? ORDER BY created_at DESC");
$tStmt->execute([$user['id']]);
$my_tasks = $tStmt->fetchAll();
$sStmt = $pdo->prepare("SELECT s.*, t.task_code, t.title, sr.feedback FROM submissions s JOIN tasks t ON t.id = s.task_id LEFT JOIN submission_reviews sr ON sr.submission_id = s.id WHERE s.employee_id = ? ORDER BY s.submitted_at DESC");
$sStmt->execute([$user['id']]);
$history = $sStmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Submit / Resubmit Work</h3></div>
  <form action="<?= BASE_URL ?>/actions/submission_action.php" method="POST"><?= csrf_field() ?>
    <div class="form-grid">
      <div class="form-group"><label>Select Task *</label><select name="task_id" class="form-control" required><option value="">-- Choose --</option><?php foreach ($my_tasks as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['task_code']) ?> — <?= e($t['title']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>Deliverables *</label><input type="number" name="deliverables_submitted" class="form-control" min="1" value="1" required></div>
      <div class="form-group"><label>Google Drive Link *</label><input type="url" name="drive_link" class="form-control" placeholder="https://drive.google.com/..." required></div>
    </div>
    <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div>
    <button type="submit" class="btn btn-gold">Submit for Review</button>
  </form>
</div>
<div class="card"><div class="card-header"><h3 class="card-title">Submission History</h3></div><div class="table-wrap"><table>
  <thead><tr><th>Task</th><th>Version</th><th>Units</th><th>Drive</th><th>Status</th><th>Feedback</th></tr></thead>
  <tbody><?php foreach ($history as $h): ?><tr><td><strong><?= e($h['task_code']) ?></strong><br><?= e($h['title']) ?></td><td>v<?= (int)$h['version_no'] ?></td><td><?= (int)$h['deliverables_submitted'] ?></td><td><a href="<?= e($h['drive_link']) ?>" target="_blank" class="btn btn-outline btn-sm">Open</a></td><td><?= status_badge($h['review_status']) ?></td><td><?= e($h['feedback'] ?: '—') ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
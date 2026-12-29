<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('manager');
$page_title = 'Submission Reviews';
$pdo = getDB();
$stmt = $pdo->prepare("SELECT s.*, t.task_code, t.title, u.full_name AS employee_name, sr.feedback AS review_feedback FROM submissions s JOIN tasks t ON t.id = s.task_id JOIN users u ON u.id = s.employee_id LEFT JOIN submission_reviews sr ON sr.submission_id = s.id WHERE t.assigned_manager_id = ? ORDER BY FIELD(s.review_status, 'Pending', 'Rejected', 'Approved'), s.submitted_at DESC");
$stmt->execute([$user['id']]);
$subs = $stmt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-header"><h3 class="card-title">Deliverable Submissions Queue</h3></div>
  <?php foreach ($subs as $s): ?>
    <div style="border:1px solid var(--border-color);border-radius:10px;padding:18px;margin-bottom:16px;background:var(--bg-primary);">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
        <div><strong style="color:var(--gold-light);"><?= e($s['task_code']) ?> — <?= e($s['title']) ?></strong> <span class="badge badge-muted">v<?= (int)$s['version_no'] ?></span><div style="font-size:12px;color:var(--text-soft);">By <strong><?= e($s['employee_name']) ?></strong> • <?= (int)$s['deliverables_submitted'] ?> unit(s)</div></div>
        <div><?= status_badge($s['review_status']) ?></div>
      </div>
      <p style="font-size:13px;color:var(--text-soft);margin-bottom:10px;"><strong>Notes:</strong> <?= e($s['notes'] ?: '—') ?></p>
      <a href="<?= e($s['drive_link']) ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-bottom:12px;">Open Google Drive Deliverable</a>
      <?php if ($s['review_status'] === 'Pending'): ?>
        <form action="<?= BASE_URL ?>/actions/review_action.php" method="POST" style="margin-top:8px;">
          <?= csrf_field() ?><input type="hidden" name="submission_id" value="<?= (int)$s['id'] ?>">
          <div class="form-group"><textarea name="feedback" class="form-control" style="min-height:60px;" placeholder="Optional for approval, REQUIRED if rejecting..."></textarea></div>
          <div style="display:flex;gap:10px;"><button type="submit" name="decision" value="Approved" class="btn btn-success btn-sm">Approve</button><button type="submit" name="decision" value="Rejected" class="btn btn-danger btn-sm">Reject</button></div>
        </form>
      <?php elseif ($s['review_feedback']): ?><div class="alert alert-info" style="margin-top:8px;"><strong>Feedback:</strong> <?= e($s['review_feedback']) ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
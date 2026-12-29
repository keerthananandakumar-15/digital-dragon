<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Portfolio';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_item') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $url = trim($_POST['work_url'] ?? '');
        $task_id = !empty($_POST['task_id']) ? (int)$_POST['task_id'] : null;
        if ($title !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
            $pdo->prepare("INSERT INTO portfolios (employee_id, task_id, title, category, description, work_url) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$user['id'], $task_id, $title, $category, $desc, $url]);
            set_flash('success', 'Portfolio item added.');
        } else {
            set_flash('error', 'Please enter a valid title and URL.');
        }
    } elseif ($action === 'delete_item') {
        $pdo->prepare("DELETE FROM portfolios WHERE id = ? AND employee_id = ?")
            ->execute([(int)$_POST['id'], $user['id']]);
        set_flash('success', 'Portfolio item removed.');
    }
    header('Location: ' . BASE_URL . '/employee/portfolio.php');
    exit;
}

$tStmt = $pdo->prepare("SELECT id, task_code, title FROM tasks WHERE assigned_employee_id = ? AND status = 'Completed'");
$tStmt->execute([$user['id']]);
$done_tasks = $tStmt->fetchAll();

$pStmt = $pdo->prepare("SELECT * FROM portfolios WHERE employee_id = ? ORDER BY created_at DESC");
$pStmt->execute([$user['id']]);
$items = $pStmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <div class="card-header"><h3 class="card-title">Add Work to Portfolio</h3></div>
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="add_item">
    <div class="form-grid">
      <div class="form-group"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
      <div class="form-group"><label>Category</label><input type="text" name="category" class="form-control" placeholder="Design, Video, Web"></div>
      <div class="form-group"><label>Work / Drive URL *</label><input type="url" name="work_url" class="form-control" required></div>
      <div class="form-group"><label>Linked Completed Task</label>
        <select name="task_id" class="form-control"><option value="">-- Optional --</option>
          <?php foreach ($done_tasks as $dt): ?><option value="<?= (int)$dt['id'] ?>"><?= e($dt['task_code'] . ' — ' . $dt['title']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-group"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
    <button type="submit" class="btn btn-gold">Add to Portfolio</button>
  </form>
</div>
<div class="grid-2">
  <?php if (empty($items)): ?><div class="card"><p style="color:var(--text-muted);">No portfolio items yet.</p></div><?php endif; ?>
  <?php foreach ($items as $it): ?>
    <div class="card">
      <div class="card-header"><h3 class="card-title"><?= e($it['title']) ?></h3><span class="badge badge-gold"><?= e($it['category'] ?: 'Work') ?></span></div>
      <p style="font-size:13px;color:var(--text-soft);margin-bottom:14px;"><?= e($it['description'] ?: 'No description.') ?></p>
      <div style="display:flex;gap:8px;">
        <a href="<?= e($it['work_url']) ?>" target="_blank" class="btn btn-outline btn-sm">View Work</a>
        <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="delete_item"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn btn-danger btn-sm">Remove</button></form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Portfolio';
$pdo = getDB();

$eid = (int)$user['id'];

// Handle new work sample submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_sample') {
    verify_csrf();
    $title       = trim($_POST['title'] ?? '');
    $client      = trim($_POST['client_name'] ?? '');
    $category    = trim($_POST['work_category'] ?? '');
    $comp_date   = $_POST['completion_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $image_url   = trim($_POST['preview_image_url'] ?? '');
    $work_link   = trim($_POST['work_link'] ?? '');

    if ($title === '') {
        set_flash('error', 'Please enter a project title.');
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO portfolio_samples (
                employee_id, title, client_name, work_category,
                completion_date, description, preview_image_url,
                work_link, approval_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([
            $eid,
            $title,
            $client ?: null,
            $category ?: null,
            $comp_date ?: date('Y-m-d'),
            $description ?: null,
            $image_url ?: null,
            $work_link ?: null
        ]);

        // Notify assigned manager(s) and admins for review
        $mgrStmt = $pdo->prepare("SELECT manager_id FROM manager_employees WHERE employee_id = ?");
        $mgrStmt->execute([$eid]);
        foreach ($mgrStmt->fetchAll() as $m) {
            create_notification(
                (int)$m['manager_id'],
                'New Portfolio Sample Submitted',
                "{$user['full_name']} submitted '{$title}' for portfolio review.",
                'portfolio',
                '/manager/review.php'
            );
        }
        foreach ($pdo->query("SELECT id FROM users WHERE role_id = 1")->fetchAll() as $adm) {
            create_notification(
                (int)$adm['id'],
                'New Portfolio Sample Submitted',
                "{$user['full_name']} submitted '{$title}' for portfolio review.",
                'portfolio',
                '/admin/tasks.php'
            );
        }

        set_flash('success', 'Work sample submitted for review. It will appear here once approved.');
    }
    header('Location: ' . BASE_URL . '/employee/portfolio.php');
    exit;
}

// Fetch strictly APPROVED portfolio samples for the logged-in employee/intern
$stmt = $pdo->prepare("
    SELECT *
    FROM portfolio_samples
    WHERE employee_id = ?
      AND approval_status = 'Approved'
    ORDER BY completion_date DESC, created_at DESC
");
$stmt->execute([$eid]);
$samples = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div>
    <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My portfolio</h2>
    <p style="margin:0;font-size:13px;color:var(--text-muted);">
      Approved work samples only. Submit new samples for review at any time.
    </p>
  </div>
  <button type="button" class="btn btn-gold btn-sm" onclick="openSampleModal()">Add work sample</button>
</div>

<!-- Approved Work Samples 3-Column Card Grid -->
<?php if (empty($samples)): ?>
  <div class="card" style="text-align:center;padding:42px 20px;color:var(--text-muted);font-size:13px;">
    No approved work samples yet. Click <strong>Add work sample</strong> to submit one for review.
  </div>
<?php else: ?>
  <div class="card-grid-3">
    <?php foreach ($samples as $s):
      $date_fmt = !empty($s['completion_date']) ? date('j M Y', strtotime($s['completion_date'])) : '—';
      $meta     = trim(($s['client_name'] ?: '') . ($s['client_name'] ? ' · ' : '') . $date_fmt);
    ?>
      <div class="proto-card" style="padding:0;overflow:hidden;display:flex;flex-direction:column;">
        <!-- Preview Image -->
        <div style="width:100%;height:175px;background:var(--bg-secondary,#171717);border-bottom:1px solid var(--border-color);overflow:hidden;">
          <?php if (!empty($s['preview_image_url'])): ?>
            <img src="<?= e($s['preview_image_url']) ?>"
                 alt="<?= e($s['title']) ?>"
                 style="width:100%;height:100%;object-fit:cover;display:block;">
          <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:12px;">
              No preview image
            </div>
          <?php endif; ?>
        </div>

        <!-- Card Body -->
        <div style="padding:16px;display:flex;flex-direction:column;gap:6px;flex:1;">
          <div style="font-size:15px;font-weight:700;color:var(--text-white,#fff);">
            <?= e($s['title']) ?>
          </div>
          <div style="font-size:12px;color:var(--text-muted);">
            <?= e($meta) ?>
          </div>
          <?php if (!empty($s['description'])): ?>
            <p style="margin:6px 0 0;font-size:12.5px;line-height:1.55;color:var(--text-soft);flex:1;">
              <?= e($s['description']) ?>
            </p>
          <?php endif; ?>
          <?php if (!empty($s['work_link'])): ?>
            <div style="margin-top:10px;">
              <a href="<?= e($s['work_link']) ?>" target="_blank" rel="noopener"
                 style="font-size:12.5px;font-weight:600;color:var(--gold-light);text-decoration:none;">
                Open work &#8599;
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Add a Work Sample Modal -->
<div class="proto-drawer-backdrop" id="sampleModalBackdrop" onclick="closeSampleModal()" style="z-index:1000;"></div>
<div id="sampleModal" style="
  display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);
  width:min(520px,92vw);max-height:90vh;overflow-y:auto;z-index:1001;
  background:var(--bg-card,#141414);border:1px solid var(--border-color);
  border-radius:12px;padding:24px;box-shadow:0 20px 50px rgba(0,0,0,.6);
">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:16px;">
    <div>
      <h3 style="margin:0 0 4px 0;color:var(--text-white,#fff);font-size:18px;">Add a work sample</h3>
      <p style="margin:0;font-size:12.5px;color:var(--text-muted);">
        Your manager or the admin approves samples before they appear in your portfolio.
      </p>
    </div>
    <button type="button" class="btn btn-outline btn-sm" onclick="closeSampleModal()" aria-label="Close">&times;</button>
  </div>

  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="submit_sample">

    <div class="form-group">
      <label>Project title *</label>
      <input type="text" name="title" class="form-control" placeholder="Nova Learning launch reels" required>
    </div>

    <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:12px;">
      <div class="form-group">
        <label>Client</label>
        <input type="text" name="client_name" class="form-control" placeholder="Nova Learning">
      </div>
      <div class="form-group">
        <label>Work category</label>
        <input type="text" name="work_category" class="form-control" placeholder="Video editing">
      </div>
    </div>

    <div class="form-group">
      <label>Completion date</label>
      <input type="date" name="completion_date" class="form-control" value="<?= date('Y-m-d') ?>">
    </div>

    <div class="form-group">
      <label>Description</label>
      <textarea name="description" class="form-control" rows="3" placeholder="Briefly describe the work delivered..."></textarea>
    </div>

    <div class="form-group">
      <label>Preview image URL</label>
      <input type="url" name="preview_image_url" class="form-control" placeholder="https://...">
    </div>

    <div class="form-group">
      <label>Work link</label>
      <input type="url" name="work_link" class="form-control" placeholder="https://drive.google.com/...">
    </div>

    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
      <button type="button" class="btn btn-outline btn-sm" onclick="closeSampleModal()">Cancel</button>
      <button type="submit" class="btn btn-gold btn-sm">Submit sample</button>
    </div>
  </form>
</div>

<script>
function openSampleModal() {
  document.getElementById('sampleModal').style.display = 'block';
  document.getElementById('sampleModalBackdrop').classList.add('open');
}
function closeSampleModal() {
  document.getElementById('sampleModal').style.display = 'none';
  document.getElementById('sampleModalBackdrop').classList.remove('open');
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

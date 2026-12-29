<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Workload Risk';
$wr = calculate_workload_risk((int)$user['id']);
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:560px;">
  <div class="card-header"><h3 class="card-title">Your Live Workload Risk Score</h3><?= risk_badge($wr['level']) ?></div>
  <div class="kpi-value" style="margin-bottom:10px;"><?= $wr['score'] ?> / 100</div>
  <div style="height:12px;background:#262626;border-radius:6px;margin-bottom:16px;overflow:hidden;">
    <div style="height:100%;width:<?= $wr['score'] ?>%;background:<?= $wr['level']==='High'?'var(--danger)':($wr['level']==='Medium'?'var(--gold)':'var(--success)') ?>;"></div>
  </div>
  <p style="font-size:13px;color:var(--text-soft);">Active Tasks: <strong><?= $wr['count'] ?></strong> • Estimated Hours: <strong><?= $wr['hours'] ?> hrs</strong> • Due Within 48h: <strong><?= $wr['due_soon'] ?></strong></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

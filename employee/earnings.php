<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('employee');
$page_title = 'My Earnings';
$pdo = getDB();

$eid = (int)$user['id'];

// Fetch earnings records strictly for the logged-in employee/intern
$stmt = $pdo->prepare("
    SELECT er.*,
           t.title AS task_title,
           t.category AS task_category,
           t.task_code
    FROM earnings er
    LEFT JOIN tasks t ON t.id = er.task_id
    WHERE er.employee_id = ?
    ORDER BY er.created_at DESC
");
$stmt->execute([$eid]);
$rows = $stmt->fetchAll();

// Calculate summary KPIs
$total_earned          = 0.0;
$total_paid            = 0.0;
$awaiting_payment      = 0.0;
$approved_deliverables = 0;

foreach ($rows as $r) {
    $amount   = (float)($r['total_amount'] ?? ((int)$r['deliverables_count'] * (float)$r['rate_per_deliverable']));
    $deliv    = (int)($r['deliverables_count'] ?? 0);
    $approval = strtolower(trim($r['approval_status'] ?? 'approved'));
    $payment  = strtolower(trim($r['payment_status'] ?? 'pending'));

    if ($approval === 'approved') {
        $total_earned          += $amount;
        $approved_deliverables += $deliv;
        if ($payment === 'paid') {
            $total_paid += $amount;
        } else {
            $awaiting_payment += $amount;
        }
    }
}

$currency = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '₹';

require __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div style="margin-bottom:20px;">
  <h2 style="margin:0 0 4px 0;font-size:24px;color:var(--text-white,#fff);">My earnings</h2>
  <p style="margin:0;font-size:13px;color:var(--text-muted);">
    Approved deliverables multiplied by your agreed rate. Rates are set by your administrator.
  </p>
</div>

<!-- 4 Summary KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Total Earned</div>
    <div class="kpi-value" style="color:var(--gold-light);"><?= $currency . number_format($total_earned, 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Paid</div>
    <div class="kpi-value" style="color:var(--success);"><?= $currency . number_format($total_paid, 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Awaiting Payment</div>
    <div class="kpi-value" style="color:var(--gold);"><?= $currency . number_format($awaiting_payment, 0) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Approved Deliverables</div>
    <div class="kpi-value"><?= $approved_deliverables ?></div>
  </div>
</div>

<!-- Earnings Statement Table -->
<div class="card">
  <div class="card-header" style="display:block;">
    <h3 class="card-title" style="margin-bottom:4px;">Earnings statement</h3>
    <p style="margin:0;font-size:12.5px;color:var(--text-muted);">
      Earnings appear once your manager or the admin approves submitted work.
    </p>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>WORK CATEGORY</th>
          <th>TASK</th>
          <th>DELIVERABLES</th>
          <th>RATE</th>
          <th>TOTAL</th>
          <th>MONTH</th>
          <th>APPROVAL</th>
          <th>PAYMENT</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" style="text-align:center;color:var(--text-muted);padding:28px;">
              No earnings records yet. Earnings will appear here once your submitted work is approved.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($rows as $r):
            $cat      = $r['task_category'] ?: ($r['work_category'] ?? '—');
            $task_lbl = $r['task_title'] ?: ($r['month_label'] ?? '—');
            $deliv    = (int)($r['deliverables_count'] ?? 0);
            $rate     = (float)($r['rate_per_deliverable'] ?? 0);
            $total    = (float)($r['total_amount'] ?? ($deliv * $rate));
            $month = $r['month_label'] ?? (!empty($r['created_at']) ? date('M Y', strtotime($r['created_at'])) : '—');
            $approval = $r['approval_status'] ?? 'Approved';
            $payment  = $r['payment_status'] ?? 'Pending';
            $is_app   = (strcasecmp($approval, 'Approved') === 0);
            $is_paid  = (strcasecmp($payment, 'Paid') === 0);
          ?>
            <tr>
              <td><strong style="color:var(--text-white,#fff);"><?= e($cat) ?></strong></td>
              <td style="color:var(--text-soft);"><?= e($task_lbl) ?></td>
              <td><?= $deliv ?></td>
              <td><?= $currency . number_format($rate, 0) ?></td>
              <td><strong style="color:var(--gold-light);"><?= $currency . number_format($total, 0) ?></strong></td>
              <td style="color:var(--text-muted);"><?= e($month) ?></td>
              <td>
                <span class="badge" style="
                  background:<?= $is_app ? 'rgba(34,197,94,.16)' : 'rgba(245,158,11,.16)' ?>;
                  color:<?= $is_app ? '#4ade80' : '#fbbf24' ?>;
                "><?= e($approval) ?></span>
              </td>
              <td>
                <span class="badge" style="
                  background:<?= $is_paid ? 'rgba(34,197,94,.16)' : 'rgba(214,173,84,.16)' ?>;
                  color:<?= $is_paid ? '#4ade80' : 'var(--gold-light)' ?>;
                "><?= e($payment) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

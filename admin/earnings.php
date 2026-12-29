<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$page_title = 'Earnings & Payroll';
$pdo = getDB();

// Handle Mark paid action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_paid') {
    verify_csrf();
    $eid = (int)($_POST['earning_id'] ?? 0);
    if ($eid > 0) {
        $pdo->prepare("UPDATE earnings SET payment_status = 'Paid', paid_at = NOW() WHERE id = ?")->execute([$eid]);
        log_activity((int)$user['id'], 'Payment Marked Paid', "Marked earning #{$eid} as Paid");
        set_flash('success', 'Payment status updated to Paid.');
    }
    $redirect_month = $_POST['current_month'] ?? 'all';
    header('Location: ' . BASE_URL . '/admin/earnings.php?month=' . urlencode($redirect_month));
    exit;
}

$month = $_GET['month'] ?? 'all';
$where = '';
if ($month !== 'all' && preg_match('/^\d{4}-\d{2}$/', $month)) {
    $where = "WHERE COALESCE(er.billing_month, DATE_FORMAT(er.recorded_at, '%Y-%m')) = :m";
}

$stmt = $pdo->prepare("
    SELECT er.*,
           COALESCE(er.billing_month, DATE_FORMAT(er.recorded_at, '%Y-%m')) AS ym,
           t.task_code,
           t.title,
           t.category,
           u.full_name AS employee_name,
           u.user_code
    FROM earnings er
    JOIN tasks t ON t.id = er.task_id
    JOIN users u ON u.id = er.employee_id
    {$where}
    ORDER BY ym DESC, er.recorded_at DESC
");
if ($where !== '') {
    $stmt->bindValue(':m', $month);
}
$stmt->execute();
$ledger = $stmt->fetchAll();

// Calculate summary cards
$total_earned = 0.0;
$paid_out = 0.0;
$pending_pay = 0.0;
$approved_units = 0;

foreach ($ledger as $row) {
    $amt = (float)$row['total_amount'];
    $total_earned += $amt;
    $approved_units += (int)$row['approved_deliverables'];
    if (($row['payment_status'] ?? 'Pending') === 'Paid') {
        $paid_out += $amt;
    } else {
        $pending_pay += $amt;
    }
}

$months = $pdo->query("
    SELECT DISTINCT COALESCE(billing_month, DATE_FORMAT(recorded_at, '%Y-%m')) AS ym
    FROM earnings
    ORDER BY ym DESC
")->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/../includes/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
  <div>
    <h2 style="margin:0 0 4px 0;color:var(--text-main,#fff);font-size:24px;">Earnings &amp; payroll</h2>
    <p style="margin:0;font-size:13px;color:var(--text-muted);">
      Approved deliverables multiplied by the agreed rate. No bank transfers are made here.
    </p>
  </div>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
    <form method="GET" style="margin:0;">
      <select name="month" class="form-control" style="width:auto;min-width:140px;" onchange="this.form.submit()">
        <option value="all" <?= $month === 'all' ? 'selected' : '' ?>>All months</option>
        <?php foreach ($months as $ym): ?>
          <option value="<?= e($ym) ?>" <?= $month === $ym ? 'selected' : '' ?>><?= e($ym) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <a href="<?= BASE_URL ?>/actions/export_payroll_csv.php" class="btn btn-outline btn-sm">Export CSV</a>
  </div>
</div>

<!-- 4 Summary KPI Cards -->
<div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Total Earnings</div>
    <div class="kpi-value"><?= format_money($total_earned) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Paid Out</div>
    <div class="kpi-value" style="color:var(--success);"><?= format_money($paid_out) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Pending Payment</div>
    <div class="kpi-value" style="color:var(--gold);"><?= format_money($pending_pay) ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label" style="text-transform:uppercase;letter-spacing:.04em;">Approved Deliverables</div>
    <div class="kpi-value"><?= $approved_units ?></div>
  </div>
</div>

<!-- Earnings Ledger Table -->
<div class="card">
  <div class="card-header" style="display:block;">
    <h3 class="card-title" style="margin-bottom:4px;">Earnings ledger</h3>
    <p style="margin:0;font-size:12px;color:var(--text-muted);">
      Earnings appear automatically once a manager or admin approves submitted work.
    </p>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>EMPLOYEE</th>
          <th>CATEGORY</th>
          <th>DELIVERABLES</th>
          <th>RATE</th>
          <th>TOTAL</th>
          <th>MONTH</th>
          <th>APPROVAL</th>
          <th>PAYMENT</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($ledger)): ?>
          <tr>
            <td colspan="9" style="text-align:center;color:var(--text-muted);padding:24px;">
              No approved earnings found for this month.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($ledger as $row):
            $is_paid = (($row['payment_status'] ?? 'Pending') === 'Paid');
          ?>
            <tr>
              <td>
                <strong><?= e($row['employee_name']) ?></strong><br>
                <small style="color:var(--text-muted);"><?= e($row['user_code'] ?: '—') ?></small>
              </td>
              <td><?= e($row['category'] ?: '—') ?></td>
              <td><?= (int)$row['approved_deliverables'] ?></td>
              <td><?= format_money((float)$row['rate_per_deliverable']) ?></td>
              <td style="font-weight:700;color:var(--gold-light);"><?= format_money((float)$row['total_amount']) ?></td>
              <td><?= e($row['ym']) ?></td>
              <td>
                <span class="badge" style="background:rgba(34,197,94,.16);color:#4ade80;">Approved</span>
              </td>
              <td>
                <?php if ($is_paid): ?>
                  <span class="badge" style="background:rgba(34,197,94,.16);color:#4ade80;">Paid</span>
                <?php else: ?>
                  <span class="badge" style="background:rgba(245,158,11,.16);color:#fbbf24;">Payment pending</span>
                <?php endif; ?>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <?php if (!$is_paid): ?>
                  <form method="POST" style="margin:0;display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_paid">
                    <input type="hidden" name="earning_id" value="<?= (int)$row['id'] ?>">
                    <input type="hidden" name="current_month" value="<?= e($month) ?>">
                    <button type="submit" class="btn btn-outline btn-sm" style="border-color:var(--border-gold);color:var(--gold-light);">
                      Mark paid
                    </button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

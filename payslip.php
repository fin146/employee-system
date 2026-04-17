<?php
// c:\xampp\htdocs\registration\payslip.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userId = $_SESSION['user_id'];

// month param in format YYYY-MM (optional)
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$periodStart = $month . '-01 00:00:00';
$dt = DateTime::createFromFormat('Y-m-d H:i:s', $periodStart);
$periodStartDt = new DateTime($month . '-01');
$periodEndDt = (clone $periodStartDt)->modify('last day of this month');
$periodEnd = $periodEndDt->format('Y-m-d') . ' 23:59:59';

$prevMonth = (clone $periodStartDt)->modify('-1 month')->format('Y-m');
$nextMonth = (clone $periodStartDt)->modify('+1 month')->format('Y-m');

// employee
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

// logs in period (use DATE() to be robust against time components)
$periodStartDate = $periodStartDt->format('Y-m-d');
$periodEndDate = $periodEndDt->format('Y-m-d');
$logStmt = $pdo->prepare('SELECT id, time_in, time_out FROM time_logs WHERE user_id = ? AND DATE(time_in) BETWEEN ? AND ? ORDER BY time_in ASC');
$logStmt->execute([$userId, $periodStartDate, $periodEndDate]);
$logs = $logStmt->fetchAll();

$rows = [];
$total_hours = 0.0;
$total_pay = 0.0;
foreach ($logs as $r) {
    $in_ts = strtotime($r['time_in']);
    $out_ts = $r['time_out'] ? strtotime($r['time_out']) : null;
    $hours = $out_ts ? round(($out_ts - $in_ts) / 3600, 2) : null;
    $pay = $hours ? round($hours * 100, 2) : null; // fixed $100/hr
    if ($hours !== null) { $total_hours += $hours; $total_pay += $pay; }
    $rows[] = [
        'date' => date('M d, Y', $in_ts),
        'in_time' => date('h:i A', $in_ts),
        'out_time' => $out_ts ? date('h:i A', $out_ts) : 'Active',
        'hours' => $hours,
        'pay' => $pay,
    ];
}

// payouts in period
$payoutStmt = $pdo->prepare('SELECT amount, note, paid_at FROM payouts WHERE user_id = ? AND paid_at BETWEEN ? AND ? ORDER BY paid_at ASC');
$payoutStmt->execute([$userId, $periodStart, $periodEnd]);
$payouts = $payoutStmt->fetchAll();
$payout_sum = 0.0;
foreach ($payouts as $p) { $payout_sum += (float)$p['amount']; }
$outstanding = round($total_pay - $payout_sum, 2);

?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payslip - <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> - <?php echo htmlspecialchars($month); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
@media print {
  .no-print { display: none !important; }
}
.payslip { max-width: 800px; margin: 0 auto; }
.table-sm td, .table-sm th { padding: .35rem .5rem; }
</style>
</head>
<body>
<div class="container payslip py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-0">Company Name</h4>
      <small class="text-muted">Payslip / DTR</small>
    </div>
    <div class="text-end no-print">
      <a class="btn btn-sm btn-outline-secondary" href="payslip.php?month=<?php echo $prevMonth; ?>">&laquo; Prev</a>
      <a class="btn btn-sm btn-outline-secondary" href="payslip.php?month=<?php echo $nextMonth; ?>">Next &raquo;</a>
      <button id="previewBtn" class="btn btn-secondary btn-sm">Preview</button>
      <button onclick="window.print()" class="btn btn-primary btn-sm">Print / Save as PDF</button>
      <a class="btn btn-outline-secondary btn-sm" href="dashboard.php" role="button">Back</a>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-6">
      <strong>Employee:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?><br>
      <strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?><br>
      <strong>Employment:</strong> <?php echo htmlspecialchars($user['employment_type']); ?><br>
    </div>
    <div class="col-6 text-end">
      <strong>Period:</strong> <?php echo $periodStartDt->format('F 1, Y') . ' - ' . $periodEndDt->format('F j, Y'); ?><br>
      <strong>Date Issued:</strong> <?php echo date('F j, Y'); ?><br>
    </div>
  </div>

  <h6 class="mb-2">Daily Time Record</h6>
  <table class="table table-bordered table-sm mb-3">
    <thead class="table-light small">
      <tr>
        <th>Date</th>
        <th>Time In</th>
        <th>Time Out</th>
        <th class="text-end">Hours</th>
        <th class="text-end">Pay</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="5" class="text-center text-muted">No records for this period.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><?php echo htmlspecialchars($r['date']); ?></td>
          <td><?php echo htmlspecialchars($r['in_time']); ?></td>
          <td><?php echo htmlspecialchars($r['out_time']); ?></td>
          <td class="text-end"><?php echo $r['hours'] !== null ? number_format($r['hours'],2) : '-'; ?></td>
          <td class="text-end"><?php echo $r['pay'] !== null ? '$' . number_format($r['pay'],2) : '-'; ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>

  <div class="row mb-3">
    <div class="col-6">
      <h6 class="small">Payouts</h6>
      <ul class="small list-unstyled">
        <?php if (empty($payouts)): ?>
          <li class="text-muted">No payouts recorded.</li>
        <?php else: foreach ($payouts as $p): ?>
          <li><?php echo date('M d, Y', strtotime($p['paid_at'])); ?> — $<?php echo number_format($p['amount'],2); ?><?php echo $p['note'] ? ' — ' . htmlspecialchars($p['note']) : ''; ?></li>
        <?php endforeach; endif; ?>
      </ul>
    </div>
    <div class="col-6 text-end">
      <p class="mb-1"><strong>Total Hours:</strong> <?php echo number_format($total_hours,2); ?></p>
      <p class="mb-1"><strong>Total Pay:</strong> $<?php echo number_format($total_pay,2); ?></p>
      <p class="mb-1"><strong>Payouts:</strong> $<?php echo number_format($payout_sum,2); ?></p>
      <h5 class="mt-2">Outstanding: $<?php echo number_format($outstanding,2); ?></h5>
    </div>
  </div>

  <div class="mt-4 small text-muted">This is a system-generated payslip.</div>
</div>
</body>
</html>

<!-- Preview Modal -->
<div class="modal fade" id="payslipPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Payslip Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="payslipPreviewBody" style="max-height:70vh; overflow:auto;"></div>
      <div class="modal-footer no-print">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button id="printPreviewBtn" type="button" class="btn btn-primary">Print Preview</button>
      </div>
    </div>
  </div>
</div>

<script>
  (function(){
    const previewBtn = document.getElementById('previewBtn');
    const previewModal = new bootstrap.Modal(document.getElementById('payslipPreviewModal'));
    const previewBody = document.getElementById('payslipPreviewBody');
    const printPreviewBtn = document.getElementById('printPreviewBtn');

    if (previewBtn) {
      previewBtn.addEventListener('click', () => {
        // clone payslip content
        const content = document.querySelector('.payslip');
        if (!content) return;
        // create a copy and remove interactive controls
        const clone = content.cloneNode(true);
        // remove elements with class no-print inside clone
        clone.querySelectorAll('.no-print, button, a').forEach(el => el.remove());
        previewBody.innerHTML = '';
        previewBody.appendChild(clone);
        previewModal.show();
      });
    }

    if (printPreviewBtn) {
      printPreviewBtn.addEventListener('click', () => {
        // Open a new window with the preview content and call print
        const newWin = window.open('', '_blank');
        if (!newWin) return alert('Popup blocked. Allow popups to print.');
        const html = `<html><head><title>Payslip Preview</title>` +
          '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">' +
          '<style>@media print{.no-print{display:none!important}} .payslip{max-width:800px;margin:0 auto;}</style>' +
          `</head><body>` + previewBody.innerHTML + `</body></html>`;
        newWin.document.open();
        newWin.document.write(html);
        newWin.document.close();
        newWin.focus();
        newWin.print();
      });
    }
  })();
</script>

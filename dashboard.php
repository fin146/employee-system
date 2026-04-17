<?php
// c:\xampp\htdocs\registration\dashboard.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$isAdmin = (!empty($_SESSION['username']) && $_SESSION['username'] === 'admin');
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();
// Handle payout form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'record_payout') {
    $amount = isset($_POST['amount']) ? (float) str_replace(',', '', $_POST['amount']) : 0.0;
    $note = trim($_POST['note'] ?? '');
    if ($amount > 0) {
        $ins = $pdo->prepare('INSERT INTO payouts (user_id, amount, note) VALUES (?, ?, ?)');
        $ins->execute([$userId, $amount, $note]);
    }
    header('Location: dashboard.php');
    exit;
}


// Determine filter: either a month (YYYY-MM) or a custom date range (start, end)
$isRange = false;
if (!empty($_GET['start']) && !empty($_GET['end'])) {
    // validate dates YYYY-MM-DD
    $s = $_GET['start'];
    $e = $_GET['end'];
    $sd = DateTime::createFromFormat('Y-m-d', $s);
    $ed = DateTime::createFromFormat('Y-m-d', $e);
    if ($sd && $ed) {
        $isRange = true;
        $periodStartDt = $sd;
        $periodEndDt = $ed;
        $start = $periodStartDt->format('Y-m-d') . ' 00:00:00';
        $end = $periodEndDt->format('Y-m-d') . ' 23:59:59';
        // For labels use start's month
        $monthStart = new DateTime($periodStartDt->format('Y-m-01'));
    }
}
if (!$isRange) {
    $month = $_GET['month'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = date('Y-m'); }
    $monthStart = new DateTime($month . '-01');
    $monthEnd = (clone $monthStart)->modify('last day of this month');
    $start = $monthStart->format('Y-m-d') . ' 00:00:00';
    $end = $monthEnd->format('Y-m-d') . ' 23:59:59';
}

$prevMonth = (clone $monthStart)->modify('-1 month')->format('Y-m');
$nextMonth = (clone $monthStart)->modify('+1 month')->format('Y-m');

$month_total_hours = 0.0;
$month_total_pay = 0.0;
$monthLogsStmt = $pdo->prepare("SELECT time_in, time_out FROM time_logs WHERE user_id = ? AND time_in BETWEEN ? AND ?");
$monthLogsStmt->execute([$userId, $start, $end]);
while ($lr = $monthLogsStmt->fetch()) {
    $in_ts = strtotime($lr['time_in']);
    $out_ts = $lr['time_out'] ? strtotime($lr['time_out']) : null;
    if ($out_ts) {
        $h = round(($out_ts - $in_ts) / 3600, 2);
        $month_total_hours += $h;
        $month_total_pay += round($h * 100, 2);
    }
}

$payoutSumStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as s FROM payouts WHERE user_id = ? AND paid_at BETWEEN ? AND ?");
$payoutSumStmt->execute([$userId, $start, $end]);
$month_payouts = (float) $payoutSumStmt->fetchColumn();
$outstanding = round($month_total_pay - $month_payouts, 2);

$recentPayoutsStmt = $pdo->prepare('SELECT amount, note, paid_at FROM payouts WHERE user_id = ? ORDER BY paid_at DESC LIMIT 10');
$recentPayoutsStmt->execute([$userId]);
$recent_payouts = $recentPayoutsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Employee System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Modern Color Variables */
        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --nav-bg: #ffffff;
        }

        /* Dark Mode Variables */
        [data-bs-theme="dark"] {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
            --nav-bg: #1e293b;
        }

        body { 
            background-color: var(--bg-body); 
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .navbar {
            background-color: var(--nav-bg);
            border-bottom: 1px solid var(--border);
            transition: background-color 0.3s ease;
        }

        .profile-hero {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            border-radius: 20px;
            padding: 2.5rem;
            color: white;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.3);
        }

        .app-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.2s ease, background-color 0.3s ease;
        }

        .table { color: inherit; }
        .table thead th { color: var(--text-muted); border-bottom-color: var(--border); }
        .table td { border-bottom-color: var(--border); }

        /* Custom Dark Mode Toggle Button */
        .theme-toggle {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid var(--border);
            background: var(--bg-card);
            color: var(--text-main);
        }

        .avatar-lg {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            border: 4px solid rgba(255,255,255,0.2);
            object-fit: cover;
        }
    </style>
</head>
<body>

<nav class="navbar py-3 mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand fw-bold text-primary fs-4" href="#">EmployeePortal</a>
        
        <div class="d-flex align-items-center gap-3">
            <button id="themeToggle" class="theme-toggle" title="Toggle Dark/Light Mode">
                <svg id="themeIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    </svg>
            </button>

            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    Account
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="settings.php">Settings</a></li>
                    <?php if($isAdmin): ?><li><a class="dropdown-item" href="users_list.php">Manage Workers</a></li><?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <div class="profile-hero mb-4">
        <div class="row align-items-center">
            <div class="col-md-auto text-center mb-3 mb-md-0">
                <?php if (!empty($user['avatar'])): ?>
                    <img src="uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" class="avatar-lg" alt="User">
                <?php else: ?>
                    <div class="avatar-lg bg-white bg-opacity-25 d-flex align-items-center justify-content-center fs-1 fw-bold">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md">
                <h1 class="h2 fw-bold mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
                <p class="opacity-75 mb-3">@<?php echo htmlspecialchars($user['username']); ?> • <?php echo htmlspecialchars($user['employment_type']); ?></p>
                <div class="d-flex gap-4">
                    <div><small class="d-block opacity-75">Email</small><strong><?php echo htmlspecialchars($user['email']); ?></strong></div>
                    <div><small class="d-block opacity-75">Phone</small><strong><?php echo htmlspecialchars($user['contact_number'] ?: 'N/A'); ?></strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="app-card">
                <h5 class="fw-bold mb-4">Activity Logs
                    <button class="btn btn-sm btn-outline-dark ms-2" type="button" data-bs-toggle="collapse" data-bs-target="#activityCollapse" aria-expanded="true" aria-controls="activityCollapse">Toggle</button>
                </h5>
                <p class="d-flex gap-2 align-items-center">
                    <a class="btn btn-sm btn-outline-secondary" href="dashboard.php?month=<?php echo $prevMonth; ?>">&laquo; Prev</a>
                    <a class="btn btn-sm btn-outline-secondary" href="dashboard.php?month=<?php echo $nextMonth; ?>">Next &raquo;</a>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#salaryCollapse" aria-expanded="false" aria-controls="salaryCollapse">
                        Salary System
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#calendarCollapse" aria-expanded="false" aria-controls="calendarCollapse">
                        Calendar
                    </button>
                    <div class="small text-muted ms-2"><?php echo $monthStart->format('F Y'); ?></div>
                </p>
                <div class="collapse show" id="activityCollapse">
                <div class="collapse" id="salaryCollapse">
                    <div class="card card-body mb-3">
                        <div id="salarySummary">
                            <p><strong>Month Total Hours:</strong> <?php echo number_format($month_total_hours, 2); ?></p>
                            <p><strong>Month Total Pay:</strong> $<?php echo number_format($month_total_pay, 2); ?></p>
                            <p><strong>Payouts this month:</strong> $<?php echo number_format($month_payouts, 2); ?></p>
                            <p><strong>Outstanding:</strong> $<?php echo number_format($outstanding, 2); ?></p>

                            <form method="post" class="row g-2 align-items-center mt-2">
                                <input type="hidden" name="action" value="record_payout">
                                <div class="col-auto">
                                    <input name="amount" class="form-control form-control-sm" placeholder="Amount (e.g. <?php echo number_format($outstanding,2); ?>)">
                                </div>
                                <div class="col-auto">
                                    <input name="note" class="form-control form-control-sm" placeholder="Note (optional)">
                                </div>
                                <div class="col-auto">
                                    <button class="btn btn-sm btn-primary" type="submit">Record Payout</button>
                                </div>
                                <div class="col-auto">
                                    <button type="button" id="payOutBtn" class="btn btn-sm btn-outline-danger">Pay Out / Withdraw</button>
                                </div>
                            </form>

                            <hr>
                            <div class="mb-2 no-print">
                                <a class="btn btn-sm btn-outline-success" target="_blank" href="payslip.php?month=<?php echo $monthStart->format('Y-m'); ?>">Print Payslip</a>
                            </div>
                            <h6 class="small mb-2">Recent Payouts</h6>
                            <ul class="list-unstyled small mb-0">
                                <?php if (!empty($recent_payouts)): foreach ($recent_payouts as $p): ?>
                                    <li><?php echo date('M d, Y', strtotime($p['paid_at'])); ?> — $<?php echo number_format($p['amount'], 2); ?><?php echo $p['note'] ? ' — ' . htmlspecialchars($p['note']) : ''; ?></li>
                                <?php endforeach; else: ?>
                                    <li class="text-muted">No payouts yet.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                    <div class="collapse" id="calendarCollapse">
                        <div class="card card-body mb-3">
                            <?php
                            // Calendar: use $monthStart/$start/$end already computed above
                            $dayStmt = $pdo->prepare("SELECT DATE(time_in) as d FROM time_logs WHERE user_id = ? AND DATE(time_in) BETWEEN ? AND ? GROUP BY DATE(time_in)");
                            $dayStmt->execute([$userId, substr($start,0,10), substr($end,0,10)]);
                            $worked_days = [];
                            while ($r = $dayStmt->fetch()) { $worked_days[$r['d']] = true; }
                            $worked_count = count($worked_days);
                            ?>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <h6 class="fw-semibold mb-0">Calendar — <?php echo $monthStart->format('F Y'); ?></h6>
                                            <div class="btn-group btn-group-sm ms-2" role="group" aria-label="View toggle">
                                                <button type="button" id="viewGridBtn" class="btn btn-outline-secondary active">Grid</button>
                                                <button type="button" id="viewListBtn" class="btn btn-outline-secondary">List</button>
                                            </div>
                                        </div>
                                        <form method="get" class="row g-2 align-items-center">
                                            <div class="col-auto">
                                                <label class="small text-muted d-block mb-0">Month</label>
                                                <input type="month" name="month" value="<?php echo $monthStart->format('Y-m'); ?>" class="form-control form-control-sm">
                                            </div>
                                            <div class="col-auto">
                                                <label class="small text-muted d-block mb-0">Or Range</label>
                                                <div class="d-flex gap-1">
                                                    <input type="date" name="start" value="<?php echo isset($periodStartDt) ? $periodStartDt->format('Y-m-d') : ''; ?>" class="form-control form-control-sm">
                                                    <input type="date" name="end" value="<?php echo isset($periodEndDt) ? $periodEndDt->format('Y-m-d') : ''; ?>" class="form-control form-control-sm">
                                                </div>
                                            </div>
                                            <div class="col-auto align-self-end">
                                                <button class="btn btn-sm btn-primary" type="submit">Apply</button>
                                            </div>
                                        </form>
                                    </div>

                                    <?php if (!$isRange): ?>
                                    <div id="calendarGrid">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light"><tr>
                                            <th class="text-center">Sun</th>
                                            <th class="text-center">Mon</th>
                                            <th class="text-center">Tue</th>
                                            <th class="text-center">Wed</th>
                                            <th class="text-center">Thu</th>
                                            <th class="text-center">Fri</th>
                                            <th class="text-center">Sat</th>
                                        </tr></thead>
                                        <tbody>
                                        <?php
                                        $firstWeekday = (int)$monthStart->format('w');
                                        $daysInMonth = (int)$monthStart->format('t');
                                        $day = 1;
                                        while ($day <= $daysInMonth) {
                                            echo '<tr>';
                                            for ($dow = 0; $dow < 7; $dow++) {
                                                if ($day === 1 && $dow < $firstWeekday) {
                                                    echo '<td></td>';
                                                } elseif ($day > $daysInMonth) {
                                                    echo '<td></td>';
                                                } else {
                                                    $dateKey = $monthStart->format('Y-m-') . str_pad($day, 2, '0', STR_PAD_LEFT);
                                                    $worked = isset($worked_days[$dateKey]);
                                                    $isToday = ($dateKey === date('Y-m-d')) ? ' today' : '';
                                                    echo '<td class="align-top' . $isToday . '" style="min-width:48px;">';
                                                    echo '<div class="small text-muted">' . $day . '</div>';
                                                    if ($worked) {
                                                        echo '<div class="badge bg-success mt-1">Worked</div>';
                                                    }
                                                    echo '</td>';
                                                    $day++;
                                                }
                                            }
                                            echo '</tr>';
                                        }
                                        ?>
                                        </tbody>
                                    </table>
                                    </div>
                                    <div id="calendarList" style="display:none;">
                                        <ul class="list-unstyled small mb-2">
                                        <?php
                                        // list all days in month with worked marker
                                        $dList = new DateTime($monthStart->format('Y-m-01'));
                                        $endList = (clone $dList)->modify('last day of this month');
                                        while ($dList <= $endList) {
                                            $k = $dList->format('Y-m-d');
                                            $worked = isset($worked_days[$k]);
                                            echo '<li>' . $dList->format('M d, Y');
                                            if ($worked) echo ' <span class="badge bg-success ms-2">Worked</span>';
                                            echo '</li>';
                                            $dList->modify('+1 day');
                                        }
                                        ?>
                                        </ul>
                                    </div>
                                    <?php else: ?>
                                        <div class="mb-2">
                                            <strong>Range:</strong> <?php echo htmlspecialchars(substr($start,0,10) . ' to ' . substr($end,0,10)); ?>
                                        </div>
                                        <ul class="list-unstyled small">
                                        <?php
                                            $d = new DateTime(substr($start,0,10));
                                            $endD = new DateTime(substr($end,0,10));
                                            while ($d <= $endD) {
                                                $k = $d->format('Y-m-d');
                                                $worked = isset($worked_days[$k]);
                                                echo '<li>' . $k;
                                                if ($worked) echo ' <span class="badge bg-success ms-2">Worked</span>';
                                                echo '</li>';
                                                $d->modify('+1 day');
                                            }
                                        ?>
                                        </ul>
                                    <?php endif; ?>

                                    <div class="small text-muted">Days worked in selection: <strong><?php echo $worked_count; ?></strong></div>
                                </div>
                        </div>
                        <div class="collapse" id="payslipCollapse">
                            <div class="card card-body mb-3">
                                <div class="mb-2 d-flex justify-content-between align-items-center">
                                    <div><strong>Payslip Preview — <?php echo $monthStart->format('F Y'); ?></strong></div>
                                    <div class="no-print">
                                        <a class="btn btn-sm btn-outline-secondary" target="_blank" href="payslip.php?month=<?php echo $monthStart->format('Y-m'); ?>">Open in new tab</a>
                                    </div>
                                </div>
                                <iframe src="payslip.php?month=<?php echo $monthStart->format('Y-m'); ?>" style="width:100%;height:640px;border:0;" title="Payslip Preview"></iframe>
                            </div>
                        </div>
                    </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>In Date</th>
                                <th>In Time</th>
                                <th>Out Date</th>
                                <th>Out Time</th>
                                <th>Hours</th>
                                <th class="text-end">Pay</th>
                            </tr>
                        </thead>
                        <tbody>
                                <?php
                                $logStmt = $pdo->prepare('SELECT time_in, time_out FROM time_logs WHERE user_id = ? ORDER BY id DESC LIMIT 5');
                                $logStmt->execute([$userId]);
                                $logs = $logStmt->fetchAll();

                                $total_hours = 0;
                                $total_pay = 0;

                                foreach ($logs as $row):
                                    $in_ts = strtotime($row['time_in']);
                                    $out_ts = $row['time_out'] ? strtotime($row['time_out']) : null;
                                    $hours = $out_ts ? round(($out_ts - $in_ts) / 3600, 2) : null;
                                    $pay = $hours ? round($hours * 100, 2) : null; // $100/hr fixed
                                    if ($hours !== null) { $total_hours += $hours; $total_pay += $pay; }
                                ?>
                                <tr>
                                    <td><?php echo date('M d, Y', $in_ts); ?></td>
                                    <td class="text-success fw-medium"><?php echo date('h:i A', $in_ts); ?></td>
                                    <td><?php echo $out_ts ? date('M d, Y', $out_ts) : '-'; ?></td>
                                    <td class="text-secondary"><?php echo $out_ts ? date('h:i A', $out_ts) : 'Active'; ?></td>
                                    <td><?php echo $hours !== null ? $hours : '-'; ?></td>
                                    <td class="text-end"><?php echo $pay !== null ? '$' . number_format($pay, 2) : '-'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                                <?php
                                // Previously we injected the summary via JS which replaced the
                                // entire `#salarySummary` content (removing buttons). Keep
                                // server-rendered content intact — no JS overwrite here.
                                ?>
                        </table>
                    </div> <!-- /#activityCollapse -->
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="app-card">
                <h6 class="fw-bold mb-3">Personal Information</h6>
                <div class="mb-3">
                    <label class="small text-muted d-block">Education</label>
                    <span><?php echo htmlspecialchars($user['educational_attainment'] ?: 'Not set'); ?></span>
                </div>
                <div class="mb-3">
                    <label class="small text-muted d-block">Skills</label>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><?php echo htmlspecialchars($user['skills'] ?: 'N/A'); ?></span>
                </div>
                    <div class="mb-3">
                        <label class="small text-muted d-block">Salary</label>
                        <span class="fw-semibold">$100.00 / hour</span>
                    </div>
                    <div class="mb-2">
                        <button id="payslipBtn" data-url="payslip.php?month=<?php echo $monthStart->format('Y-m'); ?>" class="btn btn-sm btn-outline-info">Payslip</button>
                        <a class="btn btn-sm btn-outline-success ms-2" target="_blank" href="payslip.php?month=<?php echo $monthStart->format('Y-m'); ?>">Open Payslip</a>
                    </div>
                <div>
                    <label class="small text-muted d-block">Address</label>
                    <span class="small"><?php echo nl2br(htmlspecialchars($user['address'] ?: 'Not set')); ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const htmlElement = document.documentElement;

    // Icons
    const sunIcon = `<path d="M8 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm0 1a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM8 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 0zm0 13a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 13zm8-5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2a.5.5 0 0 1 .5.5zM3 8a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2A.5.5 0 0 1 3 8zm10.657-5.657a.5.5 0 0 1 0 .707l-1.414 1.415a.5.5 0 1 1-.707-.708l1.414-1.414a.5.5 0 0 1 .707 0zm-9.193 9.193a.5.5 0 0 1 0 .707L3.05 13.657a.5.5 0 0 1-.707-.707l1.414-1.414a.5.5 0 0 1 .707 0zm9.193 2.121a.5.5 0 0 1-.707 0l-1.414-1.414a.5.5 0 0 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .707zM4.464 4.465a.5.5 0 0 1-.707 0L2.343 3.05a.5.5 0 1 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .708z"/>`;
    const moonIcon = `<path d="M6 .278a.768.768 0 0 1 .08.858 7.208 7.208 0 0 0-.878 3.46c0 4.021 3.278 7.277 7.318 7.277.527 0 1.04-.055 1.533-.16a.787.787 0 0 1 .81.316.733.733 0 0 1-.031.893A8.349 8.349 0 0 1 8.344 16C3.734 16 0 12.286 0 7.71 0 4.266 2.114 1.312 5.124.06a.752.752 0 0 1 .876.218z"/>`;

    function setTheme(theme) {
        htmlElement.setAttribute('data-bs-theme', theme);
        themeIcon.innerHTML = theme === 'dark' ? sunIcon : moonIcon;
        localStorage.setItem('theme', theme);
    }

    // Initialize Theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    setTheme(savedTheme);

    themeToggle.addEventListener('click', () => {
        const currentTheme = htmlElement.getAttribute('data-bs-theme');
        setTheme(currentTheme === 'dark' ? 'light' : 'dark');
    });

    // Payslip button: show payslip modal and hide salary/calendar
    const payslipBtn = document.getElementById('payslipBtn');
    if (payslipBtn) {
        payslipBtn.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            const payslipEl = document.getElementById('payslipCollapse');
            const salaryEl = document.getElementById('salaryCollapse');
            const calendarEl = document.getElementById('calendarCollapse');

            // Force-hide salary/calendar by removing 'show' class and updating toggle aria
            [salaryEl, calendarEl].forEach(el => {
                if (!el) return;
                if (el.classList.contains('show')) {
                    el.classList.remove('show');
                    el.style.height = null;
                }
                const toggle = document.querySelector('[data-bs-target="#' + el.id + '"]');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            });

            // Open modal with payslip iframe
            const modalEl = document.getElementById('dashboardPayslipModal');
            const iframe = document.getElementById('dashboardPayslipIframe');
            const url = payslipBtn.getAttribute('data-url') || ('payslip.php?month=' + '<?php echo $monthStart->format('Y-m'); ?>');
            if (iframe) { iframe.src = url; }
            if (modalEl) { bootstrap.Modal.getOrCreateInstance(modalEl).show(); }
        });
    }
    // Calendar view toggle (Grid/List)
    (function(){
        const gridBtn = document.getElementById('viewGridBtn');
        const listBtn = document.getElementById('viewListBtn');
        const gridEl = document.getElementById('calendarGrid');
        const listEl = document.getElementById('calendarList');
        if (!gridBtn || !listBtn || !gridEl || !listEl) return;
        function showGrid(){ gridEl.style.display='block'; listEl.style.display='none'; gridBtn.classList.add('active'); listBtn.classList.remove('active'); localStorage.setItem('calView','grid'); }
        function showList(){ gridEl.style.display='none'; listEl.style.display='block'; gridBtn.classList.remove('active'); listBtn.classList.add('active'); localStorage.setItem('calView','list'); }
        gridBtn.addEventListener('click', showGrid);
        listBtn.addEventListener('click', showList);
        const saved = localStorage.getItem('calView') || 'grid';
        if (saved === 'list') showList(); else showGrid();
    })();
</script>
</body>
</html>

<!-- Payslip Modal (Dashboard) -->
<div class="modal fade" id="dashboardPayslipModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Payslip Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="dashboardPayslipIframe" src="" style="width:100%;height:80vh;border:0;"></iframe>
            </div>
            <div class="modal-footer no-print">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button id="dashboardPayslipPrint" type="button" class="btn btn-primary">Print Payslip</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Print button inside dashboard modal
    (function(){
        const printBtn = document.getElementById('dashboardPayslipPrint');
        if (!printBtn) return;
        printBtn.addEventListener('click', () => {
            const iframe = document.getElementById('dashboardPayslipIframe');
            if (!iframe || !iframe.contentWindow) return alert('Preview not loaded yet');
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        });
    })();
</script>

            <!-- Payout Modal -->
            <div class="modal fade" id="payOutModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Pay Out / Withdraw Salary</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post">
                            <input type="hidden" name="action" value="record_payout">
                            <div class="modal-body">
                                <div class="mb-2">
                                    <label class="form-label small">Amount</label>
                                    <input id="payOutAmount" name="amount" type="text" class="form-control" placeholder="Amount">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Note (optional)</label>
                                    <input id="payOutNote" name="note" type="text" class="form-control" placeholder="e.g. Partial payout">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger btn-sm">Confirm Payout</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                (function(){
                    const payOutBtn = document.getElementById('payOutBtn');
                    const payOutModalEl = document.getElementById('payOutModal');
                    if (!payOutBtn || !payOutModalEl) return;
                    const payOutModal = new bootstrap.Modal(payOutModalEl);
                    payOutBtn.addEventListener('click', () => {
                        // Prefill amount with outstanding value
                        const amountInput = document.getElementById('payOutAmount');
                        const noteInput = document.getElementById('payOutNote');
                        const outstanding = <?php echo json_encode($outstanding); ?> || 0;
                        amountInput.value = outstanding > 0 ? outstanding.toFixed(2) : '';
                        noteInput.value = outstanding > 0 ? 'Payout for ' + '<?php echo $monthStart->format('F Y'); ?>' : '';
                        payOutModal.show();
                    });
                })();
            </script>
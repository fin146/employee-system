<?php
// c:\xampp\htdocs\registration\time_record.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$userId = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$action = $_POST['action'] ?? 'in';

// optional manual date/time from dashboard: date in YYYY-MM-DD and time in HH:MM
$date = trim($_POST['date'] ?? '');
$time = trim($_POST['time'] ?? '');
$useManual = false;
$manualDatetime = null;
if ($date !== '' && $time !== '') {
    $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $time);
    if ($dt !== false) {
        $useManual = true;
        $manualDatetime = $dt->format('Y-m-d H:i:00');
    }
}

try {
    if ($action === 'in') {
        if ($useManual) {
            $ins = $pdo->prepare('INSERT INTO time_logs (user_id, time_in, created_at) VALUES (?, ?, NOW())');
            $ins->execute([$userId, $manualDatetime]);
        } else {
            $ins = $pdo->prepare('INSERT INTO time_logs (user_id, time_in, created_at) VALUES (?, NOW(), NOW())');
            $ins->execute([$userId]);
        }
    } else {
        if ($useManual) {
            $upd = $pdo->prepare('UPDATE time_logs SET time_out = ? WHERE user_id = ? AND time_out IS NULL ORDER BY id DESC LIMIT 1');
            $upd->execute([$manualDatetime, $userId]);
        } else {
            $upd = $pdo->prepare('UPDATE time_logs SET time_out = NOW() WHERE user_id = ? AND time_out IS NULL ORDER BY id DESC LIMIT 1');
            $upd->execute([$userId]);
        }
    }
} catch (Exception $e) {
    // ignore errors for now
}

header('Location: dashboard.php');
exit;

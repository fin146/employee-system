<?php
// c:\xampp\htdocs\registration\logout.php
session_start();
require_once __DIR__ . '/config.php';
// record time out if possible
$userId = $_SESSION['user_id'] ?? null;
if ($userId) {
    try {
        $upd = $pdo->prepare('UPDATE time_logs SET time_out = NOW() WHERE user_id = ? AND time_out IS NULL ORDER BY id DESC LIMIT 1');
        $upd->execute([$userId]);
    } catch (Exception $e) {
        // ignore
    }
}

// clear session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();
header('Location: index.php');
exit;

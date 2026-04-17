<?php
// c:\xampp\htdocs\registration\authenticate.php
session_start();
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: index.php?error=' . urlencode('Please fill both fields'));
    exit;
}

// Look up user by username
$sql = 'SELECT id, username, password FROM users WHERE username = ? LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    // Prefer hashed passwords, but allow plain-text fallback if necessary
    if (password_verify($password, $user['password']) || $password === $user['password']) {
        // authenticated
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        // record time in
        try {
            $ins = $pdo->prepare('INSERT INTO time_logs (user_id, time_in, created_at) VALUES (?, NOW(), NOW())');
            $ins->execute([$user['id']]);
        } catch (Exception $e) {
            // ignore logging errors
        }
        header('Location: dashboard.php');
        exit;
    }
}

header('Location: index.php?error=' . urlencode('Invalid credentials'));
exit;

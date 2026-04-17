<?php
// c:\xampp\htdocs\registration\register_process.php
session_start();
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// profile fields
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$date_of_birth = $_POST['date_of_birth'] ?? null;
$contact_number = trim($_POST['contact_number'] ?? '');
$address = trim($_POST['address'] ?? '');
$educational_attainment = trim($_POST['educational_attainment'] ?? '');
$skills = trim($_POST['skills'] ?? '');
$employment_type = $_POST['employment_type'] ?? 'regular';

if ($username === '' || $password === '') {
    header('Location: register.php?error=' . urlencode('Username and password required'));
    exit;
}

if ($password !== $password_confirm) {
    header('Location: register.php?error=' . urlencode('Passwords do not match'));
    exit;
}

// Check for existing username or email
$sql = 'SELECT id FROM users WHERE username = ? OR (email IS NOT NULL AND email = ?) LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    header('Location: register.php?error=' . urlencode('Username or email already exists'));
    exit;
}

// Hash password
$hashed = password_hash($password, PASSWORD_DEFAULT);

$insert = 'INSERT INTO users (username, password, first_name, last_name, email, date_of_birth, contact_number, address, educational_attainment, skills, employment_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
$stmt = $pdo->prepare($insert);
try {
    $stmt->execute([$username, $hashed, $first_name, $last_name, $email, $date_of_birth ?: null, $contact_number, $address, $educational_attainment, $skills, $employment_type]);
} catch (Exception $e) {
    header('Location: register.php?error=' . urlencode('Registration failed'));
    exit;
}

// Redirect to login with success message
header('Location: index.php?success=' . urlencode('Registration successful — please login'));
exit;

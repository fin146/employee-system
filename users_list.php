<?php
// c:\xampp\htdocs\registration\users_list.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id']) || ($_SESSION['username'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->query('SELECT id, username, first_name, last_name, email, employment_type FROM users ORDER BY id DESC');
$users = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Workers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css?v=2" rel="stylesheet">
  </head>
  <body>
    <div class="container py-4">
      <h2>Workers</h2>
      <div class="table-responsive app-card mt-3">
        <table class="table table-striped mb-0">
          <thead>
            <tr><th>ID</th><th>Username</th><th>Name</th><th>Email</th><th>Employment</th><th>Actions</th></tr>
          </thead>
          <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?php echo $u['id']; ?></td>
              <td><?php echo htmlspecialchars($u['username']); ?></td>
              <td><?php echo htmlspecialchars(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')); ?></td>
              <td><?php echo htmlspecialchars($u['email']); ?></td>
              <td><?php echo htmlspecialchars($u['employment_type']); ?></td>
              <td><a class="btn btn-sm btn-outline-primary" href="edit_user.php?id=<?php echo $u['id']; ?>">Edit</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="mt-3"><a class="btn btn-link" href="dashboard.php">Back to Dashboard</a></p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

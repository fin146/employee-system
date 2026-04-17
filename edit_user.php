<?php
// c:\xampp\htdocs\registration\edit_user.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id']) || ($_SESSION['username'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: users_list.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?: null;
    $contact_number = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $educational_attainment = trim($_POST['educational_attainment'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $employment_type = $_POST['employment_type'] ?? 'regular';

    // check username/email uniqueness (exclude current id)
    $chk = $pdo->prepare('SELECT id FROM users WHERE (username = ? OR (email IS NOT NULL AND email = ?)) AND id != ? LIMIT 1');
    $chk->execute([$username, $email, $id]);
    if ($chk->fetch()) {
        header('Location: edit_user.php?id=' . $id . '&error=' . urlencode('Username or email already in use'));
        exit;
    }

    $params = [$first_name, $last_name, $email, $date_of_birth ?: null, $contact_number, $address, $educational_attainment, $skills, $employment_type, $id];
    $sql = 'UPDATE users SET first_name = ?, last_name = ?, email = ?, date_of_birth = ?, contact_number = ?, address = ?, educational_attainment = ?, skills = ?, employment_type = ? WHERE id = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($username !== '') {
        $uStmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
        $uStmt->execute([$username, $id]);
    }
    if ($password !== '') {
        $h = password_hash($password, PASSWORD_DEFAULT);
        $pStmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $pStmt->execute([$h, $id]);
    }

    header('Location: users_list.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    header('Location: users_list.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css?v=2" rel="stylesheet">
  </head>
  <body>
    <div class="container py-4">
      <div class="app-card">
        <h4>Edit User #<?php echo $user['id']; ?></h4>
        <?php if (!empty($_GET['error'])): ?>
          <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input name="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>">
          </div>

          <div class="mb-3">
            <label class="form-label">New Password (leave blank to keep)</label>
            <input name="password" type="password" class="form-control">
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">First Name</label>
              <input name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Last Name</label>
              <input name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Date of Birth</label>
              <input name="date_of_birth" type="date" class="form-control" value="<?php echo htmlspecialchars($user['date_of_birth']); ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Contact Number</label>
              <input name="contact_number" class="form-control" value="<?php echo htmlspecialchars($user['contact_number']); ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Employment Type</label>
              <select name="employment_type" class="form-select">
                <option value="regular" <?php if (($user['employment_type'] ?? '') === 'regular') echo 'selected'; ?>>Regular</option>
                <option value="contractual" <?php if (($user['employment_type'] ?? '') === 'contractual') echo 'selected'; ?>>Contractual</option>
                <option value="job order" <?php if (($user['employment_type'] ?? '') === 'job order') echo 'selected'; ?>>Job Order</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" rows="2" class="form-control"><?php echo htmlspecialchars($user['address']); ?></textarea>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Educational Attainment</label>
              <input name="educational_attainment" class="form-control" value="<?php echo htmlspecialchars($user['educational_attainment']); ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Skills (comma separated)</label>
              <input name="skills" class="form-control" value="<?php echo htmlspecialchars($user['skills']); ?>">
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Save</button>
          <a class="btn btn-link" href="users_list.php">Back to list</a>
        </form>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>

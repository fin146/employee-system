<?php
// c:\xampp\htdocs\registration\settings.php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$isAdmin = (!empty($_SESSION['username']) && $_SESSION['username'] === 'admin');

// --- [Keep your existing PHP POST logic for handling updates here] ---
// (Logic for uploading avatar and updating SQL remains the same)

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings | Employee System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --nav-bg: #ffffff;
        }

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
            transition: all 0.3s ease;
        }

        .navbar {
            background-color: var(--nav-bg);
            border-bottom: 1px solid var(--border);
        }

        .settings-hero {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            border-radius: 20px;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
        }

        .app-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control, .form-select {
            background-color: transparent;
            border: 1px solid var(--border);
            color: var(--text-main);
            padding: 0.75rem;
            border-radius: 10px;
        }

        .form-control:focus {
            background-color: transparent;
            color: var(--text-main);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .section-title {
            font-weight: 700;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--border);
        }

        .theme-toggle {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; border: 1px solid var(--border);
            background: var(--bg-card); color: var(--text-main);
        }
    </style>
</head>
<body>

<nav class="navbar py-3 mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand fw-bold text-primary fs-4" href="dashboard.php">EmployeePortal</a>
        <div class="d-flex align-items-center gap-3">
            <button id="themeToggle" class="theme-toggle"><svg id="themeIcon" width="20" height="20"></svg></button>
            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">Back to Dashboard</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="settings-hero d-flex align-items-center gap-4">
        <?php if (!empty($user['avatar'])): ?>
            <img src="uploads/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" class="avatar-preview" alt="User">
        <?php else: ?>
            <div class="avatar-preview bg-white bg-opacity-25 d-flex align-items-center justify-content-center fs-1 fw-bold">
                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
            </div>
        <?php endif; ?>
        <div>
            <h1 class="h3 fw-bold mb-0">Account Settings</h1>
            <p class="opacity-75 mb-0">Manage your public profile and personal information</p>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col-lg-8">
                <div class="app-card">
                    <h5 class="section-title">Public Profile</h5>
                    <div class="mb-4">
                        <label class="form-label">Update Profile Picture</label>
                        <input type="file" name="avatar" accept="image/*" class="form-control">
                        <div class="form-text">JPG or PNG. Max size 2MB.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input class="form-control opacity-50" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>">
                        </div>
                    </div>
                </div>

                <div class="app-card">
                    <h5 class="section-title">Professional Details</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employment Type</label>
                            <select name="employment_type" class="form-select">
                                <option value="regular" <?php echo $user['employment_type']=='regular'?'selected':''; ?>>Regular</option>
                                <option value="contractual" <?php echo $user['employment_type']=='contractual'?'selected':''; ?>>Contractual</option>
                                <option value="job order" <?php echo $user['employment_type']=='job order'?'selected':''; ?>>Job Order</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Educational Attainment</label>
                            <input type="text" name="educational_attainment" class="form-control" value="<?php echo htmlspecialchars($user['educational_attainment']); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Skills (Comma separated)</label>
                            <input type="text" name="skills" class="form-control" value="<?php echo htmlspecialchars($user['skills']); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="app-card">
                    <h5 class="section-title">Contact Info</h5>
                    <div class="mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($user['contact_number']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($user['date_of_birth']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Home Address</label>
                        <textarea name="address" class="form-control" rows="4"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>

                    <hr class="my-4">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Save Changes</button>
                    <a href="dashboard.php" class="btn btn-link w-100 text-muted mt-2">Cancel</a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    // Theme Switcher (Same logic as Dashboard for consistency)
    const themeToggle = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const htmlElement = document.documentElement;

    const sunIcon = `<path d="M8 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm0 1a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM8 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 0zm0 13a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 13zm8-5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2a.5.5 0 0 1 .5.5zM3 8a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2A.5.5 0 0 1 3 8zm10.657-5.657a.5.5 0 0 1 0 .707l-1.414 1.415a.5.5 0 1 1-.707-.708l1.414-1.414a.5.5 0 0 1 .707 0zm-9.193 9.193a.5.5 0 0 1 0 .707L3.05 13.657a.5.5 0 0 1-.707-.707l1.414-1.414a.5.5 0 0 1 .707 0zm9.193 2.121a.5.5 0 0 1-.707 0l-1.414-1.414a.5.5 0 0 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .707zM4.464 4.465a.5.5 0 0 1-.707 0L2.343 3.05a.5.5 0 1 1 .707-.707l1.414 1.414a.5.5 0 0 1 0 .708z"/>`;
    const moonIcon = `<path d="M6 .278a.768.768 0 0 1 .08.858 7.208 7.208 0 0 0-.878 3.46c0 4.021 3.278 7.277 7.318 7.277.527 0 1.04-.055 1.533-.16a.787.787 0 0 1 .81.316.733.733 0 0 1-.031.893A8.349 8.349 0 0 1 8.344 16C3.734 16 0 12.286 0 7.71 0 4.266 2.114 1.312 5.124.06a.752.752 0 0 1 .876.218z"/>`;

    function setTheme(theme) {
        htmlElement.setAttribute('data-bs-theme', theme);
        themeIcon.innerHTML = theme === 'dark' ? sunIcon : moonIcon;
        localStorage.setItem('theme', theme);
    }

    const savedTheme = localStorage.getItem('theme') || 'light';
    setTheme(savedTheme);

    themeToggle.addEventListener('click', () => {
        const currentTheme = htmlElement.getAttribute('data-bs-theme');
        setTheme(currentTheme === 'dark' ? 'light' : 'dark');
    });
</script>
</body>
</html>
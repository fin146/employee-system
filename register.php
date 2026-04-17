<?php
// c:\xampp\htdocs\registration\register.php
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account | Employee System</title>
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
        }

        [data-bs-theme="dark"] {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
        }

        body { 
            background-color: var(--bg-body); 
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .registration-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1rem;
        }

        .app-card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 800px;
        }

        .brand-logo {
            font-weight: 800;
            color: var(--primary);
            font-size: 1.5rem;
            letter-spacing: -1px;
            text-decoration: none;
        }

        .section-label {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--primary);
            margin-bottom: 1.5rem;
            display: block;
            border-bottom: 1px solid var(--border);
            padding-bottom: 0.5rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .form-control, .form-select {
            background-color: transparent;
            border: 1px solid var(--border);
            color: var(--text-main);
            padding: 0.6rem 1rem;
            border-radius: 10px;
        }

        .form-control:focus, .form-select:focus {
            background-color: transparent;
            color: var(--text-main);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .btn-primary {
            background-color: var(--primary);
            border: none;
            padding: 0.8rem 2rem;
            font-weight: 700;
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background-color: #4f46e5;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .theme-toggle {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; border: 1px solid var(--border);
            background: var(--bg-card); color: var(--text-main);
            position: fixed; top: 20px; right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>

    <button id="themeToggle" class="theme-toggle" title="Toggle theme">
        <svg id="themeIcon" width="20" height="20" fill="currentColor" viewBox="0 0 16 16"></svg>
    </button>

    <div class="registration-container">
        <div class="app-card">
            <div class="text-center mb-5">
                <a href="index.php" class="brand-logo mb-2 d-block">EmployeePortal</a>
                <h4 class="fw-bold">Create Account</h4>
                <p class="text-muted small">Join our system by filling out the information below</p>
            </div>

            <?php if (!empty($_GET['error'])): ?>
                <div class="alert alert-danger border-0 mb-4" style="border-radius: 12px;">
                    <small><?php echo htmlspecialchars($_GET['error']); ?></small>
                </div>
            <?php endif; ?>

            <form action="register_process.php" method="post">
                <span class="section-label">Account Credentials</span>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username</label>
                        <input name="username" class="form-control" placeholder="johndoe123" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email Address</label>
                        <input name="email" type="email" class="form-control" placeholder="john@company.com" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password</label>
                        <input name="password" type="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="col-md-6 mb-4">
                        <label class="form-label">Confirm Password</label>
                        <input name="password_confirm" type="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <span class="section-label">Personal Information</span>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name</label>
                        <input name="first_name" class="form-control" placeholder="John">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name</label>
                        <input name="last_name" class="form-control" placeholder="Doe">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input name="date_of_birth" type="date" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input name="contact_number" class="form-control" placeholder="0912 345 6789">
                    </div>
                    <div class="col-md-4 mb-4">
                        <label class="form-label">Employment Type</label>
                        <select name="employment_type" class="form-select">
                            <option value="regular">Regular</option>
                            <option value="contractual">Contractual</option>
                            <option value="job order">Job Order</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Home Address</label>
                    <textarea name="address" rows="2" class="form-control" placeholder="Unit, Street, City, Province"></textarea>
                </div>

                <span class="section-label">Professional Background</span>
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label">Educational Attainment</label>
                        <input name="educational_attainment" class="form-control" placeholder="e.g. BS in Computer Science">
                    </div>
                    <div class="col-md-6 mb-4">
                        <label class="form-label">Skills (comma separated)</label>
                        <input name="skills" class="form-control" placeholder="PHP, JavaScript, Management">
                    </div>
                </div>

                <div class="d-grid d-md-flex justify-content-md-between align-items-center mt-2">
                    <a href="index.php" class="text-primary small fw-bold text-decoration-none order-2 order-md-1">Already have an account? Sign In</a>
                    <button type="submit" class="btn btn-primary order-1 order-md-2 mb-3 mb-md-0">Create Account</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Shared Theme Engine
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
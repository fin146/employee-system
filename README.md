# PHP Login (connected to `employee` database)

Files added to `c:\xampp\htdocs\registration`:

- `config.php` — PDO connection to database `employee`.
- `index.php` — simple login form.
- `authenticate.php` — validates credentials and starts session.
- `dashboard.php` — protected page shown after login.
- `logout.php` — destroys session and logs out user.

Database setup (example):

SQL to create a `users` table and insert a sample user (replace password hash with one you generate):

See the prepared SQL file: [registration/setup.sql](registration/setup.sql)

Or create the table directly with this SQL:

```sql
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  first_name VARCHAR(100),
  last_name VARCHAR(100),
  email VARCHAR(150) UNIQUE,
  date_of_birth DATE,
  contact_number VARCHAR(50),
  address TEXT,
  educational_attainment VARCHAR(255),
  skills TEXT,
  employment_type ENUM('regular','contractual','job order') DEFAULT 'regular'
);

-- Example insert (replace `<HASHED_PASSWORD>` with output of PHP's password_hash('secret', PASSWORD_DEFAULT))
INSERT INTO users (username, password, first_name, last_name, email, date_of_birth, contact_number, address, educational_attainment, skills, employment_type)
VALUES ('admin', '<HASHED_PASSWORD>', 'Admin', 'User', 'admin@example.com', '1990-01-01', '09171234567', '123 Main St', 'Bachelor', 'php,mysql', 'regular');
```

Quick way to generate the password hash using PHP (run once):

```php
<?php
echo password_hash('secret', PASSWORD_DEFAULT) . PHP_EOL;
```

Notes:
- `config.php` uses host `127.0.0.1`, DB `employee`, user `root` and empty password — update if your MySQL credentials differ.
- The authentication prefers hashed passwords (recommended) but falls back to plain-text comparison if your table stores unhashed passwords — consider migrating to hashed passwords.

To test:
1. Import the `users` table into the `employee` database.
2. Place the files in `c:\xampp\htdocs\registration` (already done).
3. Open http://localhost/registration/ in your browser.

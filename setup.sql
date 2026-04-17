-- c:\xampp\htdocs\registration\setup.sql
-- Create `users` table with profile fields requested by the user
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  first_name VARCHAR(100),
  last_name VARCHAR(100),
  avatar VARCHAR(255) DEFAULT NULL,
  email VARCHAR(150) UNIQUE,
  date_of_birth DATE,
  contact_number VARCHAR(50),
  address TEXT,
  educational_attainment VARCHAR(255),
  skills TEXT,
  employment_type ENUM('regular','contractual','job order') DEFAULT 'regular'
);

-- Example insert (replace <HASHED_PASSWORD> with password_hash output):
INSERT INTO users (username, password, first_name, last_name, email, date_of_birth, contact_number, address, educational_attainment, skills, employment_type)
VALUES ('admin', '<HASHED_PASSWORD>', 'Admin', 'User', 'admin@example.com', '1990-01-01', '09171234567', '123 Main St', 'Bachelor', 'php,mysql', 'regular');

-- Table to store time in/out records
CREATE TABLE IF NOT EXISTS time_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  time_in DATETIME DEFAULT NULL,
  time_out DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table to record payouts to users
CREATE TABLE IF NOT EXISTS payouts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  note VARCHAR(255) DEFAULT NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

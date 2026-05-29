<?php
require_once __DIR__ . '/config.php';

$connection = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($connection->connect_error) {
    die('Connection failed: ' . $connection->connect_error);
}

$createDatabase = sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;', DB_NAME);
if (!$connection->query($createDatabase)) {
    die('Database creation failed: ' . $connection->error);
}

$connection->select_db(DB_NAME);

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('admin','teacher','student') NOT NULL,
  identifier VARCHAR(64) NOT NULL,
  full_name VARCHAR(191) NOT NULL,
  email VARCHAR(191) NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_role_identifier (role, identifier),
  UNIQUE KEY unique_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(64) NOT NULL UNIQUE,
  full_name VARCHAR(191) NOT NULL,
  email VARCHAR(191) NOT NULL,
  class VARCHAR(64) DEFAULT 'Grade 10',
  status VARCHAR(32) DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id VARCHAR(64) NOT NULL UNIQUE,
  full_name VARCHAR(191) NOT NULL,
  email VARCHAR(191) NOT NULL,
  department VARCHAR(128) DEFAULT 'General',
  qualification VARCHAR(128) DEFAULT '',
  status VARCHAR(32) DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(32) NOT NULL UNIQUE,
  name VARCHAR(191) NOT NULL,
  description TEXT DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(128) NOT NULL UNIQUE,
  teacher_id VARCHAR(64) DEFAULT NULL,
  description TEXT DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS grades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(64) NOT NULL,
  subject_id INT NOT NULL,
  term VARCHAR(32) NOT NULL,
  score INT NOT NULL,
  comments TEXT DEFAULT '',
  teacher_id VARCHAR(64) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(student_id),
  INDEX(subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(64) NOT NULL,
  date DATE NOT NULL,
  status ENUM('Present','Absent','Late') NOT NULL DEFAULT 'Present',
  remarks TEXT DEFAULT '',
  teacher_id VARCHAR(64) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(191) NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  category VARCHAR(64) DEFAULT 'Campus',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(191) NOT NULL,
  content TEXT NOT NULL,
  published_at DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  applicant_name VARCHAR(191) NOT NULL,
  email VARCHAR(191) NOT NULL,
  status VARCHAR(64) DEFAULT 'Pending',
  notes TEXT DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;

if (!$connection->multi_query($sql)) {
    die('Table creation failed: ' . $connection->error);
}
while ($connection->next_result()) {
    // flush multi_query
}

// Insert default sample data only if users table is empty.
$result = $connection->query('SELECT COUNT(*) AS count FROM users');
$row = $result->fetch_assoc();
if ($row['count'] == 0) {
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $teacherPassword = password_hash('teacher123', PASSWORD_DEFAULT);
    $studentPassword = password_hash('student123', PASSWORD_DEFAULT);

    $connection->query("INSERT INTO users (role, identifier, full_name, email, password) VALUES
      ('admin', 'ADMIN', 'School Administrator', 'admin@fiba.edu.lr', '{$connection->real_escape_string($adminPassword)}'),
      ('teacher', 'TCH-1001', 'Samuel Doe', 'teacher1@fiba.edu.lr', '{$connection->real_escape_string($teacherPassword)}'),
      ('student', 'STU-1001', 'Jane Doe', 'student1@fiba.edu.lr', '{$connection->real_escape_string($studentPassword)}')");

    $connection->query("INSERT INTO teachers (teacher_id, full_name, email, department, qualification) VALUES
      ('TCH-1001', 'Samuel Doe', 'teacher1@fiba.edu.lr', 'Mathematics', 'BEd Mathematics')");

    $connection->query("INSERT INTO students (student_id, full_name, email, class) VALUES
      ('STU-1001', 'Jane Doe', 'student1@fiba.edu.lr', 'Grade 10')");

    $connection->query("INSERT INTO subjects (code, name, description) VALUES
      ('MATH', 'Mathematics', 'Core math curriculum'),
      ('ENG', 'English', 'English language and literature')");

    $connection->query("INSERT INTO news (title, content, published_at) VALUES
      ('Welcome back to school', 'Our school year starts with renewed focus and faith.', '2026-01-15')");

    $connection->query("INSERT INTO gallery (title, image_path, category) VALUES
      ('Campus Life', 'images/hero1.jpeg', 'Campus')");
}

echo '<h1>FIBA Database Install Complete</h1>';
echo '<p>Database <strong>' . htmlspecialchars(DB_NAME) . '</strong> is ready.</p>';
echo '<p>Default login credentials:</p>';
echo '<ul>';
echo '<li>Admin: <strong>admin@fiba.edu.lr</strong> / <strong>admin123</strong></li>';
echo '<li>Teacher: <strong>TCH-1001</strong> / <strong>teacher123</strong></li>';
echo '<li>Student: <strong>STU-1001</strong> / <strong>student123</strong></li>';
echo '</ul>';

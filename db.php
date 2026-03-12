<?php
// ============================================================
//  db.php — Advanced Database Connection & Auto Setup
// ============================================================
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "student_management";

// Connect to MySQL server first (without DB selection)
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Ensure database exists
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);

// ============================================================
// Auto-Setup: Ensure all advanced tables exist
// ============================================================

// 1. Users Table with bcrypt passwords
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin','teacher') NOT NULL DEFAULT 'teacher',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Insert default Admin and Teacher users if not present (using simple passwords)
$conn->query("INSERT IGNORE INTO users (username, password, full_name, role) VALUES 
    ('admin', 'admin123', 'System Administrator', 'admin'),
    ('teacher', 'teacher123', 'Mr. Rahul Gupta', 'teacher')");

// 2. Students Table
$conn->query("CREATE TABLE IF NOT EXISTS students (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    course VARCHAR(50) NOT NULL,
    enrollment_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Insert demo students if table is empty
$res = $conn->query("SELECT COUNT(*) as c FROM students");
if ($res->fetch_assoc()['c'] == 0) {
    $conn->query("INSERT INTO students (name, email, phone, course, enrollment_date) VALUES 
        ('Aarav Sharma', 'aarav@email.com', '9876543210', 'B.Tech CS', '2023-08-01'),
        ('Priya Patel', 'priya@email.com', '9876543211', 'MBA', '2023-08-05'),
        ('Rohan Verma', 'rohan@email.com', '9876543212', 'B.Sc Physics', '2023-08-10')");
}

// 3. Marks Table (Academic Module)
$conn->query("CREATE TABLE IF NOT EXISTS marks (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) UNSIGNED NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    marks_obtained DECIMAL(5,2) NOT NULL,
    max_marks DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    exam_type VARCHAR(50) NOT NULL,
    exam_date DATE NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 4. Attendance Table (Academic Module)
$conn->query("CREATE TABLE IF NOT EXISTS attendance (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT(11) UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present','Absent','Late') NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (student_id, attendance_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

?>

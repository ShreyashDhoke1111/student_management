

CREATE DATABASE  student_management;
USE student_management;

-- --------------------------------------------------------
-- 1. Users Table (Authentication)
-- --------------------------------------------------------

CREATE TABLE users (
    id          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)      NOT NULL UNIQUE,
    password    VARCHAR(255)     NOT NULL,
    full_name   VARCHAR(100)     NOT NULL,
    role        ENUM('admin','teacher') NOT NULL DEFAULT 'teacher',
    created_at  TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Passwords are plain text for simplicity
INSERT INTO users (username, password, full_name, role) VALUES
('admin', 'admin123', 'System Administrator', 'admin'),
('teacher', 'teacher123', 'Mr. Rahul Gupta', 'teacher');

-- --------------------------------------------------------
-- 2. Students Table
-- --------------------------------------------------------
CREATE TABLE students (
    id              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    phone           VARCHAR(20) NOT NULL,
    course          VARCHAR(50) NOT NULL,
    enrollment_date DATE NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO students (name, email, phone, course, enrollment_date) VALUES 
('Aarav Sharma', 'aarav@email.com', '9876543210', 'B.Tech CS', '2023-08-01'),
('Priya Patel', 'priya@email.com', '9876543211', 'MBA', '2023-08-05'),
('Rohan Verma', 'rohan@email.com', '9876543212', 'B.Sc Physics', '2023-08-10');

-- --------------------------------------------------------
-- 3. Marks Table
-- --------------------------------------------------------

CREATE TABLE marks (
    id              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id      INT(11) UNSIGNED NOT NULL,
    subject_name    VARCHAR(100) NOT NULL,
    marks_obtained  DECIMAL(5,2) NOT NULL,
    max_marks       DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    exam_type       VARCHAR(50) NOT NULL,
    exam_date       DATE NOT NULL,
    recorded_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO marks (student_id, subject_name, marks_obtained, max_marks, exam_type, exam_date) VALUES
(1, 'Mathematics', 85, 100, 'Midterms', '2024-10-15'),
(1, 'Physics', 92, 100, 'Midterms', '2024-10-18'),
(2, 'Management', 78, 100, 'Finals', '2024-12-10'),
(2, 'Accounting', 88, 100, 'Finals', '2024-12-12'),
(3, 'Quantum Mechanics', 95, 100, 'Midterms', '2024-10-20');

-- --------------------------------------------------------
-- 4. Attendance Table
-- --------------------------------------------------------

CREATE TABLE attendance (
    id              INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id      INT(11) UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status          ENUM('Present','Absent','Late') NOT NULL,
    recorded_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY (student_id, attendance_date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO attendance (student_id, attendance_date, status) VALUES
(1, '2024-03-01', 'Present'),
(1, '2024-03-02', 'Present'),
(1, '2024-03-03', 'Absent'),
(2, '2024-03-01', 'Present'),
(2, '2024-03-02', 'Late'),
(3, '2024-03-01', 'Present');

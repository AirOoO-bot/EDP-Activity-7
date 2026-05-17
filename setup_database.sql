-- Tutoroo Tutoring Platform - Activity 5 Database Setup
-- Run in phpMyAdmin or: mysql -u root tutoroo_db < setup_database.sql

USE tutoroo_db;

-- Remove legacy book/inventory tables from earlier versions
DROP TABLE IF EXISTS inventory_counts;
DROP TABLE IF EXISTS sales_transactions;
DROP TABLE IF EXISTS book_borrowings;
DROP TABLE IF EXISTS books;

CREATE TABLE IF NOT EXISTS subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL,
    subject_name VARCHAR(255) NOT NULL,
    hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_subject_code (subject_code)
);

CREATE TABLE IF NOT EXISTS tutoring_sessions (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_id INT NOT NULL,
    tutor_user_id INT NOT NULL,
    student_user_id INT NOT NULL,
    session_date DATE NOT NULL,
    session_time TIME NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 60,
    status ENUM('Scheduled','Completed','Cancelled','No-Show') NOT NULL DEFAULT 'Scheduled',
    processed_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id),
    FOREIGN KEY (tutor_user_id) REFERENCES users(user_id),
    FOREIGN KEY (student_user_id) REFERENCES users(user_id),
    FOREIGN KEY (processed_by) REFERENCES users(user_id)
);

CREATE TABLE IF NOT EXISTS student_enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT NOT NULL,
    subject_id INT NOT NULL,
    package_hours INT NOT NULL DEFAULT 10,
    tuition_fee DECIMAL(10,2) NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('Active','Completed','Withdrawn') NOT NULL DEFAULT 'Active',
    processed_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_user_id) REFERENCES users(user_id),
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id),
    FOREIGN KEY (processed_by) REFERENCES users(user_id)
);

CREATE TABLE IF NOT EXISTS progress_records (
    progress_id INT AUTO_INCREMENT PRIMARY KEY,
    student_user_id INT NOT NULL,
    subject_id INT NOT NULL,
    session_date DATE NOT NULL,
    assessment_score INT NOT NULL,
    performance_level ENUM('Excellent','Good','Needs Improvement') NOT NULL,
    notes VARCHAR(500) DEFAULT '',
    recorded_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_user_id) REFERENCES users(user_id),
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

INSERT INTO subjects (subject_code, subject_name, hourly_rate) VALUES
('MATH-101', 'Algebra & Equations', 450.00),
('ENG-101', 'English Communication', 400.00),
('SCI-101', 'General Science', 420.00),
('CS-101', 'Programming Fundamentals', 550.00),
('FIL-101', 'Filipino Language', 380.00)
ON DUPLICATE KEY UPDATE subject_name = VALUES(subject_name), hourly_rate = VALUES(hourly_rate);

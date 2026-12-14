CREATE DATABASE IF NOT EXISTS langkaan_waste_monitoring;
USE langkaan_waste_monitoring;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    address VARCHAR(255) NULL,
    age TINYINT UNSIGNED NULL,
    phone VARCHAR(30) NULL,
    role ENUM('resident', 'barangay_staff', 'barangay_official', 'cleanup_personnel', 'environmental_officer', 'admin') NOT NULL DEFAULT 'resident',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE waste_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(255) NOT NULL,
    waste_type VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Assigned', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
    admin_notes TEXT NULL,
    verified_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_resident FOREIGN KEY (resident_id) REFERENCES users(user_id),
    CONSTRAINT fk_reports_verifier FOREIGN KEY (verified_by) REFERENCES users(user_id),
    INDEX idx_reports_status (status),
    INDEX idx_reports_location (location)
);

CREATE TABLE cleanup_tasks (
    task_id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    personnel_id INT NULL,
    task_title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    location VARCHAR(255) NOT NULL,
    status ENUM('Assigned', 'In Progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Assigned',
    progress_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    completion_image VARCHAR(255) NULL,
    completion_notes TEXT NULL,
    assigned_by INT NOT NULL,
    scheduled_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_report FOREIGN KEY (report_id) REFERENCES waste_reports(report_id),
    CONSTRAINT fk_tasks_personnel FOREIGN KEY (personnel_id) REFERENCES users(user_id),
    CONSTRAINT fk_tasks_assigner FOREIGN KEY (assigned_by) REFERENCES users(user_id)
);

CREATE TABLE cleanup_schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    location VARCHAR(255) NOT NULL,
    schedule_date DATE NOT NULL,
    schedule_time TIME NOT NULL,
    created_by INT NOT NULL,
    status ENUM('Scheduled', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_schedules_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
);

CREATE TABLE announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_announcements_creator FOREIGN KEY (created_by) REFERENCES users(user_id)
);

CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    report_id INT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(user_id),
    CONSTRAINT fk_notifications_report FOREIGN KEY (report_id) REFERENCES waste_reports(report_id)
);

CREATE TABLE system_activity (
    activity_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(user_id)
);

INSERT INTO users (username, first_name, last_name, email, password_hash, address, phone, role) VALUES
('admin', 'Barangay', 'Administrator', 'admin@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Hall', '09170000006', 'admin'),
('resident', 'Resident', '', 'resident@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Langkaan II', '', 'resident'),
('staff', 'Barangay Staff', '', 'staff@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Langkaan II', '', 'barangay_staff'),
('official', 'Barangay Official', '', 'official@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Langkaan II', '', 'barangay_official'),
('cleanup', 'Cleanup Personnel', '', 'cleanup@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Langkaan II', '', 'cleanup_personnel'),
('environmental', 'Environmental Officer', '', 'environmental@langkaan.local', '$2y$10$5hTpAG68EDL8/L9/R9c2CuY4HB97w9gJHwk5yVJz5t8HMWejUfSqa', 'Barangay Langkaan II', '', 'environmental_officer');

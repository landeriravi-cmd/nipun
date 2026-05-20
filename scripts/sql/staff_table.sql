-- Staff master (teachers / employees) — run in phpMyAdmin if Staff Directory or Timetable cannot load staff.
CREATE TABLE IF NOT EXISTS staff (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    designation VARCHAR(80) NULL,
    department VARCHAR(80) NULL,
    mobile VARCHAR(20) NULL,
    email VARCHAR(120) NULL,
    gender VARCHAR(20) NULL,
    qualification VARCHAR(255) NULL,
    aadhaar_no VARCHAR(20) NULL,
    salary DECIMAL(12,2) NULL,
    join_date DATE NULL,
    photo VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    username VARCHAR(50) NULL,
    password VARCHAR(255) NULL,
    staff_role ENUM('teacher','accountant','librarian','receptionist','other') DEFAULT 'teacher',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_staff_school (school_id),
    KEY idx_staff_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

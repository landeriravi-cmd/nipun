-- School / college institution profile (run once in phpMyAdmin)
CREATE TABLE IF NOT EXISTS franchise_erp_settings (
    franchise_id INT NOT NULL PRIMARY KEY,
    institution_type ENUM('school','college','integrated') NOT NULL DEFAULT 'school',
    board_affiliation VARCHAR(80) NULL,
    university_affiliation VARCHAR(120) NULL,
    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

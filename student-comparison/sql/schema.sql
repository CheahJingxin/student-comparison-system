-- Student Data Comparison System - Database Schema
-- Run this once against an empty MySQL/MariaDB database.

CREATE DATABASE IF NOT EXISTS student_comparison
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE student_comparison;

-- ---------------------------------------------------------------
-- settings
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES
    ('max_upload_size', '104857600'),
    ('allowed_extensions', 'xlsx,xls,csv'),
    ('default_match_mode', 'smart'),
    ('default_language', 'en'),
    ('theme', 'light'),
    ('timezone', 'Asia/Kuala_Lumpur')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- ---------------------------------------------------------------
-- comparison_sessions (history)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comparison_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_name VARCHAR(255) NOT NULL,
    file_a_name VARCHAR(255) NOT NULL,
    file_b_name VARCHAR(255) NOT NULL,
    mapping_json JSON NULL,
    rules_json JSON NULL,
    match_mode VARCHAR(20) NOT NULL DEFAULT 'smart',
    total_a INT DEFAULT 0,
    total_b INT DEFAULT 0,
    matched INT DEFAULT 0,
    not_matched INT DEFAULT 0,
    missing_in_a INT DEFAULT 0,
    missing_in_b INT DEFAULT 0,
    duplicate_records INT DEFAULT 0,
    invalid_records INT DEFAULT 0,
    modified_records INT DEFAULT 0,
    matching_percentage DECIMAL(5,2) DEFAULT 0,
    comparison_hash CHAR(64) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- comparison_results (per-row detail, linked to a session)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comparison_results (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    row_no INT NOT NULL,
    name_a VARCHAR(255) NULL,
    name_b VARCHAR(255) NULL,
    ic_a VARCHAR(50) NULL,
    ic_b VARCHAR(50) NULL,
    student_id_a VARCHAR(50) NULL,
    student_id_b VARCHAR(50) NULL,
    status VARCHAR(30) NOT NULL,
    difference TEXT NULL,
    remarks TEXT NULL,
    FOREIGN KEY (session_id) REFERENCES comparison_sessions(id) ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- activity_log (basic error/audit trail, mirrors file logs into DB - optional)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    action VARCHAR(100) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

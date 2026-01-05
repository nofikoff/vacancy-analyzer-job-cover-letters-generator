-- Migration: Create job_vacancies table
-- Run this SQL in your MySQL database

CREATE TABLE IF NOT EXISTS job_vacancies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_url VARCHAR(500) NOT NULL UNIQUE,
    job_description TEXT NOT NULL,
    status ENUM('match', 'no_match', 'error') NOT NULL,
    ai_response JSON NOT NULL,
    user_comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at),
    FULLTEXT INDEX idx_description (job_description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

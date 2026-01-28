-- Phase 3 Week 7: Match Preparation Hub
-- Database Migration v10 - PART 3: Match Preparation Table

CREATE TABLE IF NOT EXISTS match_preparation (
    prep_id INT AUTO_INCREMENT PRIMARY KEY,
    match_id INT NOT NULL,
    save_id INT NOT NULL,
    opposition_id INT,
    referee_id INT,
    suggested_formation VARCHAR(20),
    tactical_notes TEXT,
    fitness_warnings TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (match_id) REFERENCES matches(match_id) ON DELETE CASCADE,
    FOREIGN KEY (opposition_id) REFERENCES opposition_profiles(profile_id) ON DELETE SET NULL,
    FOREIGN KEY (referee_id) REFERENCES referees(referee_id) ON DELETE SET NULL,
    INDEX idx_match_save (match_id, save_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

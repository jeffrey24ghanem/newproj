-- Phase 3 Week 8: Player Development Tracker
-- Database Migration v11

-- Player development log table
CREATE TABLE IF NOT EXISTS player_development_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    save_id INT NOT NULL,
    season VARCHAR(20) NOT NULL,
    overall_start INT NOT NULL,
    overall_end INT NOT NULL,
    potential_rating INT,
    training_focus VARCHAR(50),
    growth_rate DECIMAL(4,2),
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    INDEX idx_player_season (player_id, season),
    INDEX idx_save (save_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Player loans table
CREATE TABLE IF NOT EXISTS player_loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    save_id INT NOT NULL,
    loan_club VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    loan_type VARCHAR(20) DEFAULT 'season',
    status VARCHAR(20) DEFAULT 'active',
    appearances INT DEFAULT 0,
    goals INT DEFAULT 0,
    assists INT DEFAULT 0,
    avg_rating DECIMAL(3,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    INDEX idx_player (player_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Development milestones table
CREATE TABLE IF NOT EXISTS development_milestones (
    milestone_id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    save_id INT NOT NULL,
    milestone_type VARCHAR(50) NOT NULL,
    milestone_description TEXT,
    achieved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(player_id) ON DELETE CASCADE,
    INDEX idx_player (player_id),
    INDEX idx_type (milestone_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

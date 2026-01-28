-- Phase 3 Week 7: Match Preparation Hub
-- Database Migration v10 - PART 2: Create Referees Table

CREATE TABLE IF NOT EXISTS referees (
    referee_id INT AUTO_INCREMENT PRIMARY KEY,
    referee_name VARCHAR(100) UNIQUE NOT NULL,
    league VARCHAR(50) NOT NULL,
    avg_cards_per_game DECIMAL(3,2) DEFAULT 0,
    avg_yellows DECIMAL(3,2) DEFAULT 0,
    avg_reds DECIMAL(3,2) DEFAULT 0,
    strictness_rating INT DEFAULT 5,
    penalty_tendency VARCHAR(20) DEFAULT 'average',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_referee_name (referee_name),
    INDEX idx_league (league)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

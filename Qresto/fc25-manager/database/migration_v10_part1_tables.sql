-- Phase 3 Week 7: Match Preparation Hub
-- Database Migration v10 - STEP BY STEP

-- Step 1: Create opposition_profiles table
CREATE TABLE IF NOT EXISTS opposition_profiles (
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    team_name VARCHAR(100) UNIQUE NOT NULL,
    league VARCHAR(50) NOT NULL,
    avg_goals_scored DECIMAL(3,2) DEFAULT 0,
    avg_goals_conceded DECIMAL(3,2) DEFAULT 0,
    preferred_formation VARCHAR(20),
    tactical_style VARCHAR(50),
    key_player VARCHAR(100),
    strengths TEXT,
    weaknesses TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_team_name (team_name),
    INDEX idx_league (league)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

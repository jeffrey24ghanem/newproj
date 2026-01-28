-- Migration v14: Trophy Cabinet
-- Stores manually awarded trophies to trigger achievements

CREATE TABLE IF NOT EXISTS career_trophies (
    trophy_id INT AUTO_INCREMENT PRIMARY KEY,
    save_id INT NOT NULL,
    season_year INT NOT NULL,
    competition_name VARCHAR(100) NOT NULL, -- 'Premier League', 'FA Cup', 'Champions League', etc.
    trophy_type VARCHAR(50) NOT NULL, -- 'league', 'cup_domestic', 'cup_european'
    date_awarded TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_save_trophy (save_id, trophy_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add new achievements for trophies if not already present
INSERT IGNORE INTO achievements (achievement_key, name, description, category, icon, points, rarity) VALUES
('winner_league', 'Champion', 'Win the League Title', 'Career', '🏆', 50, 'rare'),
('winner_domestic_cup', 'Cup Specialist', 'Win a Domestic Cup', 'Career', '🏆', 30, 'common'),
('winner_ucl', 'Kings of Europe', 'Win the Champions League', 'Career', '🌍', 100, 'legendary'),
('treble_winner', 'The Treble', 'Win League, Domestic Cup, and European Cup', 'Career', '👑', 200, 'legendary');

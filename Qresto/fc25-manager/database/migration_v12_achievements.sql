-- Phase 3 Week 9: Achievement System
-- Database Migration v12

-- Achievements definitions table
CREATE TABLE IF NOT EXISTS achievements (
    achievement_id INT AUTO_INCREMENT PRIMARY KEY,
    achievement_key VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    icon VARCHAR(10) DEFAULT '🏆',
    points INT DEFAULT 10,
    rarity VARCHAR(20) DEFAULT 'common',
    unlock_condition TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_rarity (rarity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User achievements table
CREATE TABLE IF NOT EXISTS user_achievements (
    user_achievement_id INT AUTO_INCREMENT PRIMARY KEY,
    save_id INT NOT NULL,
    achievement_id INT NOT NULL,
    progress INT DEFAULT 0,
    unlocked TINYINT(1) DEFAULT 0,
    unlocked_at TIMESTAMP NULL,
    UNIQUE KEY unique_save_achievement (save_id, achievement_id),
    FOREIGN KEY (achievement_id) REFERENCES achievements(achievement_id) ON DELETE CASCADE,
    INDEX idx_save (save_id),
    INDEX idx_unlocked (unlocked)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Achievement notifications table
CREATE TABLE IF NOT EXISTS achievement_notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    save_id INT NOT NULL,
    achievement_id INT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (achievement_id) REFERENCES achievements(achievement_id) ON DELETE CASCADE,
    INDEX idx_save_read (save_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 50+ achievements
INSERT INTO achievements (achievement_key, name, description, category, icon, points, rarity, unlock_condition) VALUES
-- Season Achievements
('centurion', 'Centurion', 'Reach 100 points in a season', 'season', '💯', 50, 'epic', 'points >= 100'),
('invincibles', 'The Invincibles', 'Complete a season unbeaten', 'season', '👑', 100, 'legendary', 'losses = 0 AND played >= 38'),
('treble_winners', 'Treble Winners', 'Win 3 trophies in one season', 'season', '🏆', 100, 'legendary', 'trophies >= 3'),
('double_winners', 'Double Winners', 'Win 2 trophies in one season', 'season', '🥇', 75, 'epic', 'trophies >= 2'),
('champions', 'Champions', 'Win the league title', 'season', '🏆', 50, 'rare', 'league_position = 1'),
('top_four', 'Top Four Finish', 'Finish in the top 4', 'season', '⭐', 25, 'common', 'league_position <= 4'),
('goal_fest', 'Goal Fest', 'Score 100+ goals in a season', 'season', '⚽', 40, 'rare', 'goals_for >= 100'),
('fortress', 'Fortress', 'Win all home games in a season', 'season', '🏰', 50, 'epic', 'home_losses = 0'),

-- Match Achievements
('hat_trick_hero', 'Hat-Trick Hero', 'Score a hat-trick in a match', 'match', '⚽', 20, 'rare', 'player_goals >= 3'),
('clean_sweep', 'Clean Sweep', 'Win 5 matches in a row without conceding', 'match', '🧤', 30, 'rare', 'clean_sheet_streak >= 5'),
('comeback_king', 'Comeback King', 'Win after being 2+ goals down', 'match', '🔄', 40, 'epic', 'comeback_from >= 2'),
('demolition', 'Demolition', 'Win by 5+ goals', 'match', '💥', 30, 'rare', 'goal_difference >= 5'),
('giant_killer', 'Giant Killer', 'Beat a team 20+ rating points higher', 'match', '⚔️', 35, 'rare', 'rating_diff >= 20'),
('perfect_ten', 'Perfect 10', 'Player gets 10.0 match rating', 'match', '🌟', 50, 'epic', 'match_rating = 10'),
('win_streak_5', '5-Game Win Streak', 'Win 5 games in a row', 'match', '🔥', 25, 'common', 'win_streak >= 5'),
('win_streak_10', '10-Game Win Streak', 'Win 10 games in a row', 'match', '🔥', 50, 'epic', 'win_streak >= 10'),

-- Player Achievements
('goal_machine', 'Goal Machine', 'Score 100 career goals', 'player', '🎯', 50, 'epic', 'career_goals >= 100'),
('assist_master', 'Assist Master', 'Provide 50 career assists', 'player', '🎁', 40, 'rare', 'career_assists >= 50'),
('golden_boot', 'Golden Boot', 'Top scorer in the league', 'player', '👢', 50, 'epic', 'top_scorer = 1'),
('playmaker', 'Playmaker', 'Top assists in the league', 'player', '🎨', 45, 'rare', 'top_assists = 1'),
('mr_consistent', 'Mr. Consistent', 'Average 7.5+ rating over 20 games', 'player', '📊', 35, 'rare', 'avg_rating >= 7.5 AND games >= 20'),
('iron_man', 'Iron Man', 'Play every minute of 38 games', 'player', '💪', 40, 'rare', 'minutes = max_minutes'),
('super_sub', 'Super Sub', 'Score 10 goals as a substitute', 'player', '🔄', 30, 'rare', 'sub_goals >= 10'),
('penalty_specialist', 'Penalty Specialist', 'Score 10 penalties', 'player', '🎯', 25, 'common', 'penalties_scored >= 10'),

-- Career Achievements
('veteran', 'Veteran', 'Complete 10 seasons', 'career', '🎖️', 75, 'epic', 'seasons >= 10'),
('legend', 'Legend', 'Complete 20 seasons', 'career', '👑', 100, 'legendary', 'seasons >= 20'),
('trophy_cabinet', 'Trophy Cabinet', 'Win 10 trophies', 'career', '🏆', 75, 'epic', 'total_trophies >= 10'),
('dynasty', 'Dynasty', 'Win 5 league titles', 'career', '👑', 100, 'legendary', 'league_titles >= 5'),
('european_glory', 'European Glory', 'Win a European competition', 'career', '🌍', 75, 'epic', 'european_trophy = 1'),
('domestic_dominance', 'Domestic Dominance', 'Win league 3 years in a row', 'career', '🏆', 75, 'epic', 'consecutive_titles >= 3'),
('youth_developer', 'Youth Developer', 'Promote 20 academy players', 'career', '🎓', 50, 'rare', 'academy_promotions >= 20'),
('transfer_guru', 'Transfer Guru', 'Make 100M profit in transfers', 'career', '💰', 60, 'epic', 'transfer_profit >= 100000000'),

-- Special Achievements
('perfect_season', 'Perfect Season', 'Win every game in a season', 'special', '✨', 100, 'legendary', 'wins = total_games'),
('record_breaker', 'Record Breaker', 'Break a club record', 'special', '📈', 40, 'rare', 'record_broken = 1'),
('underdog_story', 'Underdog Story', 'Win league with newly promoted team', 'special', '🦸', 75, 'epic', 'promoted_and_won = 1'),
('survival_specialist', 'Survival Specialist', 'Avoid relegation from last place', 'special', '🛡️', 50, 'rare', 'avoided_relegation = 1'),
('cup_specialist', 'Cup Specialist', 'Win 5 cup competitions', 'special', '🏆', 60, 'epic', 'cup_wins >= 5'),
('unbeaten_run', 'Unbeaten Run', '20 games without a loss', 'special', '🔒', 50, 'epic', 'unbeaten_streak >= 20'),
('goal_drought_end', 'Drought Breaker', 'Score after 10 games without a goal', 'special', '💧', 20, 'common', 'drought_broken = 1'),
('clean_sheet_king', 'Clean Sheet King', '15 clean sheets in a season', 'special', '🧤', 40, 'rare', 'clean_sheets >= 15'),

-- Tactical Achievements
('possession_master', 'Possession Master', 'Average 65%+ possession over 10 games', 'tactical', '⚙️', 30, 'rare', 'avg_possession >= 65'),
('counter_attack_king', 'Counter-Attack King', 'Win 10 games with less possession', 'tactical', '⚡', 30, 'rare', 'counter_wins >= 10'),
('set_piece_specialist', 'Set Piece Specialist', 'Score 20 goals from set pieces', 'tactical', '📐', 35, 'rare', 'set_piece_goals >= 20'),
('high_press_master', 'High Press Master', 'Win 10 games with 20+ tackles', 'tactical', '🔥', 30, 'rare', 'high_press_wins >= 10'),
('defensive_wall', 'Defensive Wall', 'Concede less than 20 goals in a season', 'tactical', '🛡️', 45, 'rare', 'goals_against < 20'),
('attacking_force', 'Attacking Force', 'Average 3+ goals per game over 10 games', 'tactical', '⚔️', 40, 'rare', 'avg_goals >= 3'),

-- Milestone Achievements
('first_win', 'First Victory', 'Win your first match', 'milestone', '🎉', 10, 'common', 'wins = 1'),
('first_trophy', 'First Trophy', 'Win your first trophy', 'milestone', '🏆', 25, 'common', 'trophies = 1'),
('first_season', 'First Season Complete', 'Complete your first season', 'milestone', '📅', 15, 'common', 'seasons = 1'),
('hundred_games', 'Century of Games', 'Manage 100 games', 'milestone', '💯', 30, 'common', 'total_games >= 100'),
('fifty_wins', '50 Wins', 'Win 50 matches', 'milestone', '🎯', 25, 'common', 'total_wins >= 50');

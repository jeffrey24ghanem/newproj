-- Migration v9: Analytics Views and Indexes
-- Phase 2 Weeks 5-6: Enhanced Analytics Support

-- ========================================
-- PLAYER SEASON SUMMARY VIEW
-- ========================================

CREATE OR REPLACE VIEW vw_player_season_summary AS
SELECT 
    p.player_id,
    p.save_id,
    p.player_name,
    p.position,
    p.age,
    p.nationality,
    p.overall_rating,
    p.form_rating,
    p.average_rating,
    p.bench_score,
    p.goals,
    p.assists,
    p.games_played,
    p.minutes_played,
    p.yellow_cards,
    p.red_cards,
    p.clean_sheets,
    p.value,
    p.wage,
    ROUND(p.goals / NULLIF(p.games_played, 0), 2) as goals_per_game,
    ROUND(p.assists / NULLIF(p.games_played, 0), 2) as assists_per_game,
    ROUND(p.minutes_played / NULLIF(p.games_played, 0), 0) as minutes_per_game,
    COUNT(pp.performance_id) as total_performances,
    MAX(pp.match_rating) as best_rating,
    MIN(pp.match_rating) as worst_rating,
    ROUND(AVG(pp.match_rating), 1) as calculated_avg_rating
FROM players p
LEFT JOIN player_performances pp ON p.player_id = pp.player_id
WHERE p.is_active = 1
GROUP BY p.player_id;

-- ========================================
-- MATCH STATISTICS VIEW
-- ========================================

CREATE OR REPLACE VIEW vw_match_statistics AS
SELECT 
    m.save_id,
    COUNT(*) as total_matches,
    SUM(CASE WHEN m.result = 'W' THEN 1 ELSE 0 END) as wins,
    SUM(CASE WHEN m.result = 'D' THEN 1 ELSE 0 END) as draws,
    SUM(CASE WHEN m.result = 'L' THEN 1 ELSE 0 END) as losses,
    SUM(m.goals_for) as total_goals_for,
    SUM(m.goals_against) as total_goals_against,
    SUM(m.goals_for) - SUM(m.goals_against) as goal_difference,
    ROUND(AVG(m.goals_for), 2) as avg_goals_for,
    ROUND(AVG(m.goals_against), 2) as avg_goals_against,
    ROUND(AVG(m.possession), 1) as avg_possession,
    ROUND(AVG(m.pass_accuracy), 1) as avg_pass_accuracy,
    SUM(CASE WHEN m.result = 'W' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(*), 0) as win_percentage
FROM matches m
WHERE m.result IS NOT NULL AND m.result != ''
GROUP BY m.save_id;

-- ========================================
-- PLAYER PERFORMANCE TRENDS VIEW
-- ========================================

CREATE OR REPLACE VIEW vw_player_performance_trends AS
SELECT 
    pp.player_id,
    p.player_name,
    p.position,
    m.match_date,
    m.opponent,
    m.result,
    c.competition_name,
    pp.match_rating,
    pp.goals,
    pp.assists,
    pp.minutes_played,
    ROW_NUMBER() OVER (PARTITION BY pp.player_id ORDER BY m.match_date DESC) as match_number
FROM player_performances pp
JOIN players p ON pp.player_id = p.player_id
JOIN matches m ON pp.match_id = m.match_id
LEFT JOIN competitions c ON m.competition_id = c.competition_id
WHERE p.is_active = 1
ORDER BY pp.player_id, m.match_date DESC;

-- ========================================
-- ADDITIONAL INDEXES FOR ANALYTICS
-- ========================================

-- Index for player performance queries
CREATE INDEX IF NOT EXISTS idx_player_performances_player_date 
ON player_performances(player_id, match_id);

-- Index for match statistics queries
CREATE INDEX IF NOT EXISTS idx_matches_save_result 
ON matches(save_id, result);

-- Index for competition-based queries
CREATE INDEX IF NOT EXISTS idx_matches_competition 
ON matches(competition_id, match_date);

-- Index for player analytics queries
CREATE INDEX IF NOT EXISTS idx_players_save_active 
ON players(save_id, is_active, average_rating);

-- Composite index for player statistics
CREATE INDEX IF NOT EXISTS idx_players_stats 
ON players(save_id, is_active, goals, assists, average_rating);

-- ========================================
-- VERIFICATION QUERIES
-- ========================================

-- Test player season summary view
-- SELECT * FROM vw_player_season_summary WHERE save_id = 1 LIMIT 5;

-- Test match statistics view
-- SELECT * FROM vw_match_statistics WHERE save_id = 1;

-- Test player performance trends view
-- SELECT * FROM vw_player_performance_trends WHERE player_id = 1 AND match_number <= 10;

-- ========================================
-- MIGRATION COMPLETE
-- ========================================

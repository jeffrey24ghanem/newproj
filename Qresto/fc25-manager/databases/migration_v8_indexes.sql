-- Database Optimization Migration v8
-- Phase 1 Weeks 2-3: Indexes and Views

USE fc25_manager;

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Players table indexes
CREATE INDEX IF NOT EXISTS idx_player_save_active 
    ON players(save_id, is_active, position);

CREATE INDEX IF NOT EXISTS idx_player_save_bench 
    ON players(save_id, bench_score DESC);

CREATE INDEX IF NOT EXISTS idx_player_form 
    ON players(save_id, form_rating DESC);

-- Matches table indexes
CREATE INDEX IF NOT EXISTS idx_match_save_date 
    ON matches(save_id, match_date DESC);

CREATE INDEX IF NOT EXISTS idx_match_save_result 
    ON matches(save_id, result);

CREATE INDEX IF NOT EXISTS idx_match_competition 
    ON matches(save_id, competition_id);

-- Player performances indexes
CREATE INDEX IF NOT EXISTS idx_performance_player 
    ON player_performances(player_id, match_id);

CREATE INDEX IF NOT EXISTS idx_performance_match 
    ON player_performances(match_id);

-- Transfers table indexes
CREATE INDEX IF NOT EXISTS idx_transfer_save_season 
    ON transfers(save_id, season);

CREATE INDEX IF NOT EXISTS idx_transfer_type 
    ON transfers(save_id, transfer_type);

-- ============================================
-- VIEWS FOR EXPENSIVE QUERIES
-- ============================================

-- Player season statistics view
CREATE OR REPLACE VIEW vw_player_season_stats AS
SELECT 
    p.player_id,
    p.save_id,
    p.player_name,
    p.position,
    p.overall_rating,
    p.form_rating,
    p.bench_score,
    p.age,
    COUNT(pp.performance_id) as matches_played,
    COALESCE(AVG(pp.match_rating), 0) as avg_rating,
    COALESCE(SUM(pp.goals), 0) as total_goals,
    COALESCE(SUM(pp.assists), 0) as total_assists,
    COALESCE(SUM(pp.yellow_card), 0) as total_yellows,
    COALESCE(SUM(pp.red_card), 0) as total_reds
FROM players p
LEFT JOIN player_performances pp ON p.player_id = pp.player_id
WHERE p.is_active = 1
GROUP BY p.player_id;

-- Match statistics view
CREATE OR REPLACE VIEW vw_match_stats AS
SELECT 
    m.save_id,
    COUNT(*) as total_matches,
    SUM(CASE WHEN m.result = 'W' THEN 1 ELSE 0 END) as wins,
    SUM(CASE WHEN m.result = 'D' THEN 1 ELSE 0 END) as draws,
    SUM(CASE WHEN m.result = 'L' THEN 1 ELSE 0 END) as losses,
    SUM(m.goals_for) as total_goals_for,
    SUM(m.goals_against) as total_goals_against,
    AVG(m.possession) as avg_possession
FROM matches m
WHERE m.result IS NOT NULL
GROUP BY m.save_id;

-- Squad depth view
CREATE OR REPLACE VIEW vw_squad_depth AS
SELECT 
    p.save_id,
    p.position,
    COUNT(*) as player_count,
    AVG(p.overall_rating) as avg_overall,
    AVG(p.form_rating) as avg_form,
    MAX(p.bench_score) as best_bench_score,
    MIN(p.bench_score) as worst_bench_score
FROM players p
WHERE p.is_active = 1
GROUP BY p.save_id, p.position;

SELECT 'Migration v8 completed successfully!' AS status;

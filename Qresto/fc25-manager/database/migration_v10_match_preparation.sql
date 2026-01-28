-- Phase 3 Week 7: Match Preparation Hub - COMPLETE DATABASE
-- Migration v10 - All Major Leagues

-- Opposition profiles table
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

-- Referee database table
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

-- Match preparation notes table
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

-- ============================================
-- PREMIER LEAGUE TEAMS
-- ============================================
INSERT INTO opposition_profiles (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses) VALUES
('Manchester City', 'Premier League', 2.5, 0.8, '4-3-3', 'possession', 'Erling Haaland', 'Exceptional passing, high pressing, clinical finishing', 'Vulnerable to counter-attacks'),
('Arsenal', 'Premier League', 2.2, 1.0, '4-3-3', 'attacking', 'Bukayo Saka', 'Fast wingers, creative midfield, solid defense', 'Lack of depth in key positions'),
('Liverpool', 'Premier League', 2.3, 1.1, '4-3-3', 'high-press', 'Mohamed Salah', 'Intense pressing, quick transitions, deadly attack', 'Defensive lapses'),
('Chelsea', 'Premier League', 1.8, 1.2, '4-2-3-1', 'balanced', 'Cole Palmer', 'Strong midfield, good organization', 'Inconsistent finishing'),
('Manchester United', 'Premier League', 1.9, 1.3, '4-2-3-1', 'counter-attack', 'Bruno Fernandes', 'Pace on the break, set-piece threat', 'Poor possession play'),
('Tottenham', 'Premier League', 2.0, 1.4, '4-2-3-1', 'attacking', 'Son Heung-min', 'Explosive attack, creative playmakers', 'Defensive frailty'),
('Newcastle', 'Premier League', 1.7, 1.0, '4-3-3', 'defensive', 'Alexander Isak', 'Solid defense, physical presence', 'Limited creativity'),
('Aston Villa', 'Premier League', 1.8, 1.2, '4-2-3-1', 'balanced', 'Ollie Watkins', 'Organized defense, clinical striker', 'Lack of squad depth'),
('Brighton', 'Premier League', 1.6, 1.3, '4-2-3-1', 'possession', 'Kaoru Mitoma', 'Technical ability, patient build-up', 'Lack of physicality'),
('West Ham', 'Premier League', 1.5, 1.4, '4-2-3-1', 'defensive', 'Jarrod Bowen', 'Set-piece threat, physical play', 'Limited creativity'),
('Everton', 'Premier League', 1.2, 1.5, '4-4-2', 'defensive', 'Dominic Calvert-Lewin', 'Strong defense, aerial threat', 'Poor attacking output'),
('Wolves', 'Premier League', 1.3, 1.4, '3-4-3', 'counter-attack', 'Matheus Cunha', 'Solid defensive shape, quick breaks', 'Limited goal threat'),
('Fulham', 'Premier League', 1.5, 1.6, '4-2-3-1', 'balanced', 'Raul Jimenez', 'Technical midfield, good movement', 'Defensive vulnerabilities'),
('Bournemouth', 'Premier League', 1.4, 1.7, '4-3-3', 'attacking', 'Dominic Solanke', 'Energetic pressing, attacking intent', 'Defensive errors'),
('Brentford', 'Premier League', 1.6, 1.5, '3-5-2', 'direct', 'Ivan Toney', 'Set-piece specialists, physical', 'Limited technical quality'),
('Crystal Palace', 'Premier League', 1.3, 1.5, '4-3-3', 'counter-attack', 'Eberechi Eze', 'Pace on wings, solid organization', 'Lack of goals'),
('Nottingham Forest', 'Premier League', 1.2, 1.6, '4-2-3-1', 'defensive', 'Morgan Gibbs-White', 'Defensive discipline, work rate', 'Poor attacking quality'),
('Luton Town', 'Premier League', 1.1, 1.8, '3-5-2', 'defensive', 'Carlton Morris', 'Fighting spirit, set-pieces', 'Limited quality'),
('Burnley', 'Premier League', 1.0, 1.9, '4-4-2', 'defensive', 'Lyle Foster', 'Organized defense, physical', 'Lack of attacking threat'),
('Sheffield United', 'Premier League', 0.9, 2.0, '3-5-2', 'defensive', 'Oli McBurnie', 'Defensive organization, work ethic', 'Very limited attacking quality');

-- ============================================
-- LA LIGA TEAMS
-- ============================================
INSERT INTO opposition_profiles (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses) VALUES
('Real Madrid', 'La Liga', 2.4, 0.9, '4-3-3', 'balanced', 'Vinicius Jr', 'World-class attack, experience, depth', 'Aging midfield'),
('Barcelona', 'La Liga', 2.3, 1.0, '4-3-3', 'possession', 'Robert Lewandowski', 'Tiki-taka mastery, technical quality', 'Defensive transitions'),
('Atletico Madrid', 'La Liga', 1.7, 0.8, '4-4-2', 'defensive', 'Antoine Griezmann', 'Defensive solidity, counter-attacking', 'Limited creativity'),
('Real Sociedad', 'La Liga', 1.8, 1.2, '4-3-3', 'possession', 'Mikel Oyarzabal', 'Technical play, good movement', 'Lack of depth'),
('Athletic Bilbao', 'La Liga', 1.6, 1.3, '4-2-3-1', 'pressing', 'Nico Williams', 'High work rate, physical', 'Limited squad quality'),
('Real Betis', 'La Liga', 1.7, 1.4, '4-2-3-1', 'attacking', 'Isco', 'Creative midfield, attacking flair', 'Defensive frailty'),
('Villarreal', 'La Liga', 1.6, 1.2, '4-4-2', 'balanced', 'Gerard Moreno', 'Organized, experienced', 'Lack of pace'),
('Valencia', 'La Liga', 1.4, 1.5, '4-4-2', 'defensive', 'Hugo Duro', 'Defensive discipline', 'Poor attacking output'),
('Sevilla', 'La Liga', 1.5, 1.3, '4-3-3', 'balanced', 'Youssef En-Nesyri', 'European experience, solid defense', 'Inconsistent form'),
('Girona', 'La Liga', 1.8, 1.4, '4-3-3', 'attacking', 'Artem Dovbyk', 'Attacking intent, young talent', 'Defensive errors');

-- ============================================
-- SERIE A TEAMS
-- ============================================
INSERT INTO opposition_profiles (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses) VALUES
('Inter Milan', 'Serie A', 2.2, 0.9, '3-5-2', 'balanced', 'Lautaro Martinez', 'Tactical discipline, strong defense', 'Lack of depth'),
('AC Milan', 'Serie A', 1.9, 1.1, '4-2-3-1', 'balanced', 'Rafael Leao', 'Pace on wings, solid organization', 'Inconsistent finishing'),
('Juventus', 'Serie A', 1.7, 0.8, '3-5-2', 'defensive', 'Dusan Vlahovic', 'Defensive solidity, experience', 'Limited creativity'),
('Napoli', 'Serie A', 2.1, 1.0, '4-3-3', 'attacking', 'Victor Osimhen', 'High-tempo attack, technical quality', 'Defensive transitions'),
('Roma', 'Serie A', 1.8, 1.2, '3-4-2-1', 'balanced', 'Paulo Dybala', 'Creative attack, tactical flexibility', 'Inconsistent form'),
('Lazio', 'Serie A', 1.9, 1.3, '4-3-3', 'attacking', 'Ciro Immobile', 'Clinical finishing, good movement', 'Defensive vulnerabilities'),
('Atalanta', 'Serie A', 2.0, 1.4, '3-4-3', 'attacking', 'Ademola Lookman', 'High pressing, attacking intent', 'Defensive frailty'),
('Fiorentina', 'Serie A', 1.7, 1.3, '4-2-3-1', 'balanced', 'Nico Gonzalez', 'Technical quality, good organization', 'Lack of depth'),
('Bologna', 'Serie A', 1.6, 1.4, '4-3-3', 'balanced', 'Joshua Zirkzee', 'Organized play, solid midfield', 'Limited quality'),
('Torino', 'Serie A', 1.4, 1.5, '3-5-2', 'defensive', 'Antonio Sanabria', 'Defensive discipline', 'Poor attacking output');

-- ============================================
-- BUNDESLIGA TEAMS
-- ============================================
INSERT INTO opposition_profiles (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses) VALUES
('Bayern Munich', 'Bundesliga', 2.8, 1.0, '4-2-3-1', 'attacking', 'Harry Kane', 'Clinical finishing, high pressing, depth', 'Defensive transitions'),
('Borussia Dortmund', 'Bundesliga', 2.3, 1.2, '4-3-3', 'attacking', 'Julian Brandt', 'Fast attack, young talent', 'Defensive inconsistency'),
('RB Leipzig', 'Bundesliga', 2.1, 1.1, '4-2-2-2', 'high-press', 'Dani Olmo', 'High energy, quick transitions', 'Lack of experience'),
('Bayer Leverkusen', 'Bundesliga', 2.2, 1.0, '3-4-3', 'attacking', 'Florian Wirtz', 'Creative attack, technical quality', 'Defensive lapses'),
('Union Berlin', 'Bundesliga', 1.5, 1.0, '3-5-2', 'defensive', 'Robin Gosens', 'Defensive solidity, work rate', 'Limited attacking quality'),
('Eintracht Frankfurt', 'Bundesliga', 1.8, 1.3, '3-4-2-1', 'balanced', 'Omar Marmoush', 'Counter-attacking, physical', 'Inconsistent form'),
('Freiburg', 'Bundesliga', 1.6, 1.2, '4-4-2', 'balanced', 'Vincenzo Grifo', 'Organized, disciplined', 'Lack of star quality'),
('VfB Stuttgart', 'Bundesliga', 1.9, 1.4, '4-3-3', 'attacking', 'Serhou Guirassy', 'Attacking intent, young squad', 'Defensive errors'),
('Wolfsburg', 'Bundesliga', 1.5, 1.3, '4-2-3-1', 'balanced', 'Jonas Wind', 'Solid organization', 'Limited creativity'),
('Borussia M\'gladbach', 'Bundesliga', 1.6, 1.5, '4-2-3-1', 'balanced', 'Alassane Plea', 'Technical quality', 'Defensive vulnerabilities');

-- ============================================
-- LIGUE 1 TEAMS
-- ============================================
INSERT INTO opposition_profiles (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses) VALUES
('Paris Saint-Germain', 'Ligue 1', 2.6, 0.9, '4-3-3', 'possession', 'Kylian Mbappe', 'World-class attack, technical quality, depth', 'Defensive organization'),
('Monaco', 'Ligue 1', 2.0, 1.2, '4-2-3-1', 'attacking', 'Wissam Ben Yedder', 'Fast attack, young talent', 'Defensive inconsistency'),
('Marseille', 'Ligue 1', 1.9, 1.3, '4-3-3', 'pressing', 'Pierre-Emerick Aubameyang', 'High intensity, passionate', 'Inconsistent form'),
('Lille', 'Ligue 1', 1.7, 1.1, '4-2-3-1', 'balanced', 'Jonathan David', 'Solid defense, organized', 'Limited creativity'),
('Lyon', 'Ligue 1', 1.8, 1.4, '4-3-3', 'attacking', 'Alexandre Lacazette', 'Technical quality, attacking intent', 'Defensive frailty'),
('Nice', 'Ligue 1', 1.6, 1.2, '4-3-3', 'balanced', 'Terem Moffi', 'Good organization, solid midfield', 'Lack of star quality'),
('Lens', 'Ligue 1', 1.7, 1.3, '3-4-3', 'attacking', 'Florian Sotoca', 'High work rate, attacking', 'Defensive errors'),
('Rennes', 'Ligue 1', 1.6, 1.4, '4-3-3', 'balanced', 'Amine Gouiri', 'Technical ability', 'Inconsistent'),
('Toulouse', 'Ligue 1', 1.4, 1.5, '4-2-3-1', 'defensive', 'Thijs Dallinga', 'Defensive discipline', 'Poor attacking output'),
('Montpellier', 'Ligue 1', 1.3, 1.6, '4-4-2', 'balanced', 'Teji Savanier', 'Set-piece threat', 'Limited quality');

-- ============================================
-- REFEREES - ALL LEAGUES
-- ============================================
INSERT INTO referees (referee_name, league, avg_cards_per_game, avg_yellows, avg_reds, strictness_rating, penalty_tendency) VALUES
-- Premier League
('Michael Oliver', 'Premier League', 3.8, 3.6, 0.2, 7, 'lenient'),
('Anthony Taylor', 'Premier League', 4.2, 4.0, 0.2, 8, 'average'),
('Paul Tierney', 'Premier League', 4.5, 4.3, 0.2, 8, 'strict'),
('Simon Hooper', 'Premier League', 3.5, 3.4, 0.1, 6, 'lenient'),
('Jarred Gillett', 'Premier League', 3.9, 3.7, 0.2, 7, 'average'),
-- La Liga
('Mateu Lahoz', 'La Liga', 5.2, 4.9, 0.3, 9, 'strict'),
('Jesus Gil Manzano', 'La Liga', 4.8, 4.5, 0.3, 8, 'strict'),
('Jose Maria Sanchez', 'La Liga', 4.0, 3.8, 0.2, 7, 'average'),
('Alejandro Hernandez', 'La Liga', 3.7, 3.5, 0.2, 6, 'lenient'),
('Ricardo de Burgos', 'La Liga', 4.3, 4.1, 0.2, 7, 'average'),
-- Serie A
('Daniele Orsato', 'Serie A', 4.5, 4.2, 0.3, 8, 'strict'),
('Marco Guida', 'Serie A', 4.0, 3.8, 0.2, 7, 'average'),
('Davide Massa', 'Serie A', 4.2, 4.0, 0.2, 7, 'average'),
('Maurizio Mariani', 'Serie A', 3.8, 3.6, 0.2, 6, 'lenient'),
('Federico La Penna', 'Serie A', 4.1, 3.9, 0.2, 7, 'average'),
-- Bundesliga
('Felix Zwayer', 'Bundesliga', 3.9, 3.7, 0.2, 7, 'average'),
('Deniz Aytekin', 'Bundesliga', 4.2, 4.0, 0.2, 8, 'strict'),
('Tobias Stieler', 'Bundesliga', 3.6, 3.4, 0.2, 6, 'lenient'),
('Marco Fritz', 'Bundesliga', 4.0, 3.8, 0.2, 7, 'average'),
('Harm Osmers', 'Bundesliga', 3.8, 3.6, 0.2, 7, 'lenient'),
-- Ligue 1
('Clement Turpin', 'Ligue 1', 4.3, 4.1, 0.2, 8, 'strict'),
('Benoit Bastien', 'Ligue 1', 4.0, 3.8, 0.2, 7, 'average'),
('Francois Letexier', 'Ligue 1', 3.7, 3.5, 0.2, 6, 'lenient'),
('Ruddy Buquet', 'Ligue 1', 4.2, 4.0, 0.2, 8, 'average'),
('Jerome Brisard', 'Ligue 1', 3.9, 3.7, 0.2, 7, 'average');

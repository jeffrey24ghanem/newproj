<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Security Functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function hex2rgba($color, $opacity = false) {
    $default = 'rgb(0,0,0)';
 
    if(empty($color)) return $default; 
 
    if ($color[0] == '#' ) {
    	$color = substr( $color, 1 );
    }
 
    if (strlen($color) == 6) {
        $hex = array( $color[0] . $color[1], $color[2] . $color[3], $color[4] . $color[5] );
    } elseif ( strlen( $color ) == 3 ) {
        $hex = array( $color[0] . $color[0], $color[1] . $color[1], $color[2] . $color[2] );
    } else {
        return $default;
    }
 
    $rgb =  array_map('hexdec', $hex);
 
    if($opacity){
    	if(abs($opacity) > 1)
    		$opacity = 1.0;
    	$output = 'rgba('.implode(",",$rgb).','.$opacity.')';
    } else {
    	$output = 'rgb('.implode(",",$rgb).')';
    }
 
    return $output;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /index.php');
        exit;
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT user_id, username, email, created_at FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Career Save Functions
function getActiveSave() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("
        SELECT cs.*, c.club_name, c.primary_color, c.secondary_color, 
               l.league_name, l.country
        FROM career_saves cs
        JOIN clubs c ON cs.club_id = c.club_id
        JOIN leagues l ON c.league_id = l.league_id
        WHERE cs.user_id = ? AND cs.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getLeagues() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM leagues ORDER BY league_name");
    return $stmt->fetchAll();
}

function getClubsByLeague($league_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM clubs WHERE league_id = ? ORDER BY club_name");
    $stmt->execute([$league_id]);
    return $stmt->fetchAll();
}

function getCompetitionsByLeague($league_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM competitions WHERE league_id = ? ORDER BY competition_type, competition_name");
    $stmt->execute([$league_id]);
    return $stmt->fetchAll();
}

// Player Functions
function getSquadPlayers($save_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT * FROM players 
        WHERE save_id = ? AND is_active = 1 
        ORDER BY 
            CASE position
                WHEN 'GK' THEN 1
                WHEN 'LB' THEN 2 WHEN 'CB' THEN 3 WHEN 'RB' THEN 4
                WHEN 'CDM' THEN 5 WHEN 'CM' THEN 6 WHEN 'CAM' THEN 7
                WHEN 'LW' THEN 8 WHEN 'RW' THEN 9 WHEN 'ST' THEN 10
                ELSE 11
            END,
            bench_score DESC
    ");
    $stmt->execute([$save_id]);
    return $stmt->fetchAll();
}

function calculateBenchScore($overall, $form) {
    // Bench Score = (Overall * 0.6) + (Form * 4)
    return round(($overall * 0.6) + ($form * 4), 1);
}

function updatePlayerForm($player_id, $match_rating) {
    $db = getDB();
    
    // Get current form
    $stmt = $db->prepare("SELECT form_rating FROM players WHERE player_id = ?");
    $stmt->execute([$player_id]);
    $player = $stmt->fetch();
    
    if ($player) {
        // Calculate new form: (current_form + match_rating) / 2
        $new_form = round(($player['form_rating'] + $match_rating) / 2, 1);
        
        // Get overall for bench score calculation
        $stmt = $db->prepare("SELECT overall_rating FROM players WHERE player_id = ?");
        $stmt->execute([$player_id]);
        $overall = $stmt->fetchColumn();
        
        $new_bench_score = calculateBenchScore($overall, $new_form);
        
        // Update form and bench score
        $stmt = $db->prepare("UPDATE players SET form_rating = ?, bench_score = ? WHERE player_id = ?");
        $stmt->execute([$new_form, $new_bench_score, $player_id]);
        
        return true;
    }
    return false;
}

function updatePlayerStats($player_id, $performance_data) {
    $db = getDB();
    
    // 1. Update basic stats
    $stmt = $db->prepare("
        UPDATE players SET
            games_played = games_played + 1,
            goals = goals + ?,
            assists = assists + ?,
            clean_sheets = clean_sheets + ?,
            yellow_cards = yellow_cards + ?,
            red_cards = red_cards + ?,
            total_minutes = total_minutes + ?
        WHERE player_id = ?
    ");
    
    $stmt->execute([
        $performance_data['goals'],
        $performance_data['assists'],
        $performance_data['clean_sheet'] ? 1 : 0,
        $performance_data['yellow_card'] ? 1 : 0,
        $performance_data['red_card'] ? 1 : 0,
        $performance_data['minutes_played'],
        $player_id
    ]);
    
    // 2. Update average rating
    $stmt = $db->prepare("
        SELECT AVG(match_rating) as avg_rating 
        FROM player_performances 
        WHERE player_id = ?
    ");
    $stmt->execute([$player_id]);
    $avg = $stmt->fetch();
    
    if ($avg && $avg['avg_rating']) {
        $stmt = $db->prepare("UPDATE players SET average_rating = ? WHERE player_id = ?");
        $stmt->execute([round($avg['avg_rating'], 1), $player_id]);
    }

    // 3. Update Manager Trust (New)
    // Map rating to trust impact: 
    // Rating >= 8.5: +0.2 | >= 7.5: +0.1 | <= 5.5: -0.1 | <= 4.0: -0.2
    $match_rating = (float)$performance_data['match_rating'];
    $trust_change = 0;
    if ($match_rating >= 8.5) $trust_change = 0.2;
    elseif ($match_rating >= 7.5) $trust_change = 0.1;
    elseif ($match_rating <= 4.0) $trust_change = -0.2;
    elseif ($match_rating <= 5.5) $trust_change = -0.1;

    if ($trust_change != 0) {
        $stmt = $db->prepare("
            UPDATE players 
            SET manager_trust = GREATEST(1.0, LEAST(10.0, manager_trust + ?)) 
            WHERE player_id = ?
        ");
        $stmt->execute([$trust_change, $player_id]);
    }
}

/**
 * Get Rating Trend Icon and Label
 */
function getRatingTrend($player_id, $match_rating) {
    $db = getDB();
    $stmt = $db->prepare("SELECT average_rating FROM players WHERE player_id = ?");
    $stmt->execute([$player_id]);
    $avg = $stmt->fetchColumn();

    if (!$avg || $avg == 0) return ['icon' => '➖', 'label' => 'New', 'color' => 'var(--text-secondary)'];

    $diff = $match_rating - $avg;
    if ($diff >= 1.5) return ['icon' => '🔥', 'label' => 'Exceptional', 'color' => '#FFD700'];
    if ($diff >= 0.5) return ['icon' => '📈', 'label' => 'Improving', 'color' => '#00ff85'];
    if ($diff <= -1.5) return ['icon' => '❄️', 'label' => 'Critical', 'color' => '#ff4b4b'];
    if ($diff <= -0.5) return ['icon' => '📉', 'label' => 'Declining', 'color' => '#ff8c00'];

    return ['icon' => '➖', 'label' => 'Steady', 'color' => 'var(--text-secondary)'];
}

/**
 * Generate Narrative Verdict
 */
function generatePerformanceVerdict($rating, $position, $stats) {
    if ($rating >= 9.0) return "A world-class display that dictated the tempo.";
    if ($rating >= 8.0) return "Extremely influential throughout the match.";
    if ($rating >= 7.0) return "Solid and dependable performance.";
    if ($rating >= 6.0) return "An average showing, did the basics right.";
    if ($rating >= 5.0) return "Struggled to impose themselves on the game.";
    return "A night to forget. Failed to meet expectations.";
}

// Match Functions
function getMatches($save_id, $limit = null, $offset = 0) {
    $db = getDB();
    $sql = "
        SELECT m.*, c.competition_name, c.competition_type
        FROM matches m
        JOIN competitions c ON m.competition_id = c.competition_id
        WHERE m.save_id = ?
        ORDER BY m.match_date DESC, m.match_id DESC
    ";
    
    if ($limit !== null) {
        $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$save_id]);
    return $stmt->fetchAll();
}

function countMatches($save_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM matches WHERE save_id = ?");
    $stmt->execute([$save_id]);
    return $stmt->fetchColumn();
}

function getMatchResult($team_score, $opponent_score) {
    if ($team_score > $opponent_score) return 'win';
    if ($team_score < $opponent_score) return 'loss';
    return 'draw';
}

function getSeasonStats($save_id) {
    $db = getDB();
    
    $stats = [];
    
    // Overall record
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_matches,
            SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as wins,
            SUM(CASE WHEN result = 'draw' THEN 1 ELSE 0 END) as draws,
            SUM(CASE WHEN result = 'loss' THEN 1 ELSE 0 END) as losses,
            SUM(team_score) as goals_for,
            SUM(opponent_score) as goals_against,
            SUM(CASE WHEN opponent_score = 0 THEN 1 ELSE 0 END) as clean_sheets
        FROM matches
        WHERE save_id = ? AND result != 'pending'
    ");
    $stmt->execute([$save_id]);
    $stats['overall'] = $stmt->fetch();
    
    // Venue splits (Home/Away)
    $stmt = $db->prepare("
        SELECT 
            home_away,
            COUNT(*) as total_matches,
            SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as wins,
            SUM(team_score) as goals_for,
            SUM(opponent_score) as goals_against
        FROM matches
        WHERE save_id = ? AND result != 'pending'
        GROUP BY home_away
    ");
    $stmt->execute([$save_id]);
    $venue_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stats['venues'] = [];
    foreach ($venue_results as $v_row) {
        $stats['venues'][ucfirst($v_row['home_away'])] = $v_row;
    }

    // Momentum (Last 10 results string)
    $stmt = $db->prepare("
        SELECT result FROM matches 
        WHERE save_id = ? AND result != 'pending' 
        ORDER BY match_date DESC LIMIT 10
    ");
    $stmt->execute([$save_id]);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stats['momentum'] = array_reverse($results);
    
    // Top scorers
    $stmt = $db->prepare("
        SELECT player_name, goals, assists, games_played, average_rating, position, yellow_cards, red_cards
        FROM players
        WHERE save_id = ? AND is_active = 1
        ORDER BY goals DESC, assists DESC
        LIMIT 5
    ");
    $stmt->execute([$save_id]);
    $stats['top_scorers'] = $stmt->fetchAll();
    
    // Squad overview
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as squad_size,
            AVG(age) as avg_age,
            AVG(overall_rating) as avg_overall,
            AVG(form_rating) as avg_form,
            AVG(average_rating) as avg_season_rating
        FROM players
        WHERE save_id = ? AND is_active = 1
    ");
    $stmt->execute([$save_id]);
    $stats['squad'] = $stmt->fetch();
    
    // Positional Depth Analysis (GK, DEF, MID, ATT)
    $stmt = $db->prepare("
        SELECT 
            CASE 
                WHEN position = 'GK' THEN 'Goalkeepers'
                WHEN position IN ('LB', 'CB', 'RB') THEN 'Defenders'
                WHEN position IN ('CDM', 'CM', 'CAM') THEN 'Midfielders'
                WHEN position IN ('LW', 'RW', 'ST') THEN 'Attackers'
                ELSE 'Other'
            END as position_group,
            COUNT(*) as player_count
        FROM players
        WHERE save_id = ? AND is_active = 1
        GROUP BY position_group
    ");
    $stmt->execute([$save_id]);
    $stats['depth'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    return $stats;
}

/**
 * Get detailed scouting intelligence about squad needs
 */
function getScoutingIntelligence($save_id) {
    $db = getDB();
    $stats = getSeasonStats($save_id);
    $depth = $stats['depth'] ?? [];
    
    $intelligence = [
        'critical_needs' => [], // Positions with < 2 players (GK) or < 4 (Others)
        'healthy_depth' => [],
        'bloat' => [] // Positions with > 3 (GK) or > 7 (Others)
    ];

    $groups = ['Goalkeepers', 'Defenders', 'Midfielders', 'Attackers'];
    foreach ($groups as $group) {
        $count = $depth[$group] ?? 0;
        if ($group === 'Goalkeepers') {
            if ($count < 2) $intelligence['critical_needs'][] = $group;
            elseif ($count > 3) $intelligence['bloat'][] = $group;
            else $intelligence['healthy_depth'][] = $group;
        } else {
            if ($count < 4) $intelligence['critical_needs'][] = $group;
            elseif ($count > 7) $intelligence['bloat'][] = $group;
            else $intelligence['healthy_depth'][] = $group;
        }
    }

    return $intelligence;
}

/**
 * Generate a score and verdict for a transfer target
 */
function getTargetScoring($target) {
    if (!$target['overall_rating']) return ['score' => 0, 'verdict' => 'Needs Scouting', 'class' => 'badge-rotation'];

    $score = 0;
    // Base score on OVR relative to age
    $age = $target['age'] ?? 25;
    $ovr = $target['overall_rating'];
    $pot = $target['potential_rating'] ?? $ovr;

    $score += ($ovr - 60) * 2;
    $score += ($pot - $ovr) * 3; // Potential bonus
    $score -= ($age - 20) * 1.5; // Youth bonus

    $verdict = 'Solid Option';
    $class = 'badge-important';

    if ($score > 80) {
        $verdict = 'Elite Target';
        $class = 'badge-gold';
    } elseif ($score > 60) {
        $verdict = 'High Potential';
        $class = 'badge-crucial';
    } elseif ($score < 30) {
        $verdict = 'Risky Signing';
        $class = 'badge-danger';
    }

    // Value check
    if (($target['estimated_value'] ?? 0) > 0) {
        $vpm = ($ovr * 100000) / $target['estimated_value']; // Value per million approx
        if ($vpm > 1.5) {
            $verdict = '💰 Bargain';
        }
    }

    if ($pot > $ovr + 5 && $age < 23) {
        $verdict = '💎 Youth Gem';
    }

    return ['score' => $score, 'verdict' => $verdict, 'class' => $class];
}

/**
 * Get detailed squad contribution metrics
 */
function getSquadContributionStats($save_id) {
    $db = getDB();
    
    // Total minutes played by the whole squad
    $stmt = $db->prepare("SELECT SUM(total_minutes) FROM players WHERE save_id = ? AND is_active = 1");
    $stmt->execute([$save_id]);
    $total_squad_minutes = $stmt->fetchColumn() ?: 0;
    
    // Players who played > 70% of possible minutes (Iron Men)
    // Assuming 90 mins * total_matches_played as max
    $stmt = $db->prepare("SELECT COUNT(*) FROM matches WHERE save_id = ? AND result != 'pending'");
    $stmt->execute([$save_id]);
    $matches_count = $stmt->fetchColumn();
    $max_possible = $matches_count * 90;

    $stmt = $db->prepare("
        SELECT player_name, total_minutes, games_played, average_rating, position
        FROM players
        WHERE save_id = ? AND is_active = 1 AND games_played > 0
        ORDER BY total_minutes DESC
    ");
    $stmt->execute([$save_id]);
    $players = $stmt->fetchAll();

    foreach ($players as &$p) {
        $p['usage_pct'] = $max_possible > 0 ? round(($p['total_minutes'] / $max_possible) * 100, 1) : 0;
    }

    return [
        'total_minutes' => $total_squad_minutes,
        'players' => $players,
        'max_possible' => $max_possible
    ];
}

/**
 * Get goals/assists aggregated by position groups
 */
function getPositionalScoring($save_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT 
            CASE 
                WHEN position = 'GK' THEN 'Goalkeepers'
                WHEN position IN ('LB', 'CB', 'RB', 'LWB', 'RWB') THEN 'Defenders'
                WHEN position IN ('CDM', 'CM', 'CAM', 'LM', 'RM') THEN 'Midfielders'
                ELSE 'Attackers'
            END as position_group,
            SUM(goals) as total_goals,
            SUM(assists) as total_assists
        FROM players
        WHERE save_id = ? AND is_active = 1
        GROUP BY position_group
        ORDER BY 
            CASE position_group
                WHEN 'Attackers' THEN 1
                WHEN 'Midfielders' THEN 2
                WHEN 'Defenders' THEN 3
                ELSE 4
            END
    ");
    $stmt->execute([$save_id]);
    return $stmt->fetchAll();
}

// Dashboard Stats
function getDashboardStats($save_id) {
    $db = getDB();
    $stats = [];
    
    // Squad size
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM players WHERE save_id = ? AND is_active = 1");
    $stmt->execute([$save_id]);
    $stats['squad_size'] = $stmt->fetchColumn();
    
    // Matches played
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM matches WHERE save_id = ? AND result != 'pending'");
    $stmt->execute([$save_id]);
    $stats['matches_played'] = $stmt->fetchColumn();
    
    // Win percentage
    $stmt = $db->prepare("
        SELECT 
            (SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) * 100.0 / COUNT(*)) as win_pct
        FROM matches
        WHERE save_id = ? AND result != 'pending'
    ");
    $stmt->execute([$save_id]);
    $result = $stmt->fetch();
    $stats['win_percentage'] = $result ? round($result['win_pct'], 1) : 0;
    
    // Transfer targets
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM transfer_targets WHERE save_id = ? AND status != 'completed'");
    $stmt->execute([$save_id]);
    $stats['transfer_targets'] = $stmt->fetchColumn();
    
    return $stats;
}

// Format number with suffix (K, M)
function formatNumber($num) {
    if ($num >= 1000000) {
        return round($num / 1000000, 1) . 'M';
    }
    if ($num >= 1000) {
        return round($num / 1000, 1) . 'K';
    }
    return $num;
}

// Format currency
function formatCurrency($amount) {
    return '£' . number_format($amount, 0);
}

function parseCurrency($str) {
    if (!$str) return 0;
    // Remove currency symbols and non-numeric chars except . and K/M
    $clean = preg_replace('/[^0-9\.KMkm]/', '', $str);
    
    $multiplier = 1;
    if (stripos($clean, 'K') !== false) {
        $multiplier = 1000;
        $clean = str_ireplace('K', '', $clean);
    } elseif (stripos($clean, 'M') !== false) {
        $multiplier = 1000000;
        $clean = str_ireplace('M', '', $clean);
    }
    
    return (float)$clean * $multiplier;
}

// -----------------------------------------------------------------------------
// NEW FEATURES: Board & History
// -----------------------------------------------------------------------------

/**
 * Calculate Board Confidence (0-100)
 * based on recent results and squad harmony
 */
function getBoardConfidence($save_id) {
    $db = getDB();
    
    // 1. Recent Form (Last 5 matches)
    $stmt = $db->prepare("SELECT result FROM matches WHERE save_id = ? AND result != 'pending' ORDER BY match_date DESC LIMIT 5");
    $stmt->execute([$save_id]);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $form_score = 50; // Base score
    foreach ($results as $res) {
        if ($res === 'win') $form_score += 10;
        elseif ($res === 'draw') $form_score += 2;
        elseif ($res === 'loss') $form_score -= 5;
    }
    
    // 2. Squad Harmony (Average Form)
    $stmt = $db->prepare("SELECT AVG(form_rating) FROM players WHERE save_id = ? AND is_active = 1");
    $stmt->execute([$save_id]);
    $avg_form = $stmt->fetchColumn();
    
    // Map form (5.0-8.0) to score (-10 to +10)
    $harmony_score = ($avg_form - 6.5) * 10;
    
    $total_confidence = $form_score + $harmony_score;
    return max(0, min(100, round($total_confidence)));
}

/**
 * Record Player Form History (Snapshot)
 * Should be called after each match
 */
function recordFormHistory($save_id, $match_id) {
    $db = getDB();
    $sql = "INSERT INTO player_form_history (player_id, match_id, form_rating, date_recorded)
            SELECT player_id, ?, form_rating, NOW()
            FROM players WHERE save_id = ? AND is_active = 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$match_id, $save_id]);
}

/**
 * Get Player Form History for Chart
 */
function getPlayerFormHistory($player_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT pfh.form_rating, m.match_date 
        FROM player_form_history pfh
        JOIN matches m ON pfh.match_id = m.match_id
        WHERE pfh.player_id = ?
        ORDER BY m.match_date ASC
        LIMIT 10
    ");
    $stmt->execute([$player_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// -----------------------------------------------------------------------------
// ANALYTICS & DASHBOARD HELPERS
// -----------------------------------------------------------------------------

/**
 * Get Next Match with Context
 */
function getNextMatch($save_id) {
    $db = getDB();
    // Get next pending match
    $stmt = $db->prepare("
        SELECT m.*, c.competition_name
        FROM matches m
        JOIN competitions c ON m.competition_id = c.competition_id
        WHERE m.save_id = ? AND m.result = 'pending'
        ORDER BY m.match_date ASC
        LIMIT 1
    ");
    $stmt->execute([$save_id]);
    $next_match = $stmt->fetch();
    
    if (!$next_match) return null;
    
    // Get head-to-head info (last 3 vs this opponent)
    $stmt = $db->prepare("
        SELECT result, team_score, opponent_score 
        FROM matches 
        WHERE save_id = ? AND opponent = ? AND result != 'pending'
        ORDER BY match_date DESC LIMIT 3
    ");
    $stmt->execute([$save_id, $next_match['opponent']]);
    $next_match['h2h'] = $stmt->fetchAll();
    
    // Calculate days rest since last match
    $stmt = $db->prepare("SELECT match_date FROM matches WHERE save_id = ? AND result != 'pending' ORDER BY match_date DESC LIMIT 1");
    $stmt->execute([$save_id]);
    $last_date = $stmt->fetchColumn();
    
    if ($last_date) {
        $days = (strtotime($next_match['match_date']) - strtotime($last_date)) / (60 * 60 * 24);
        $next_match['days_rest'] = round(abs($days));
    } else {
        $next_match['days_rest'] = 7; // Default comfort
    }
    
    return $next_match;
}

/**
 * Get Home vs Away Stats Split
 */
function getHomeAwayStats($save_id) {
    $db = getDB();
    $stats = [
        'home' => ['played' => 0, 'wins' => 0, 'goals_for' => 0, 'goals_against' => 0],
        'away' => ['played' => 0, 'wins' => 0, 'goals_for' => 0, 'goals_against' => 0]
    ];
    
    $stmt = $db->prepare("SELECT home_away, result, team_score, opponent_score FROM matches WHERE save_id = ? AND result != 'pending'");
    $stmt->execute([$save_id]);
    $matches = $stmt->fetchAll();
    
    foreach ($matches as $m) {
        $type = $m['home_away']; // 'home' or 'away'
        $stats[$type]['played']++;
        $stats[$type]['goals_for'] += $m['team_score'];
        $stats[$type]['goals_against'] += $m['opponent_score'];
        if ($m['result'] == 'win') $stats[$type]['wins']++;
    }
    
    return $stats;
}

/**
 * Get Hot & Cold Players (Last 3 Games Avg)
 */
function getPlayerTrends($save_id) {
    $db = getDB();
    // Get last 3 completed match IDs
    $stmt = $db->prepare("SELECT match_id FROM matches WHERE save_id = ? AND result != 'pending' ORDER BY match_date DESC LIMIT 3");
    $stmt->execute([$save_id]);
    $matches = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($matches)) return ['hot' => [], 'cold' => []];
    
    $match_ids_str = implode(',', $matches);
    
    // Calculate avg rating for players who played in at least 2 of the last 3 games
    $sql = "
        SELECT p.player_name, p.position, p.overall_rating, AVG(pp.match_rating) as recent_avg, COUNT(pp.match_id) as games
        FROM player_performances pp
        JOIN players p ON pp.player_id = p.player_id
        WHERE pp.match_id IN ($match_ids_str)
        GROUP BY p.player_id
        HAVING games >= 1
        ORDER BY recent_avg DESC
    ";
    
    $stmt = $db->query($sql);
    $trends = $stmt->fetchAll();
    
    $hot = [];
    $cold = [];
    
    foreach ($trends as $t) {
        if ($t['recent_avg'] >= 7.5) $hot[] = $t;
        if ($t['recent_avg'] < 6.5) $cold[] = $t;
    }
    
    return ['hot' => array_slice($hot, 0, 5), 'cold' => array_slice($cold, 0, 5)];
}

/**
 * Get Positional Depth Warnings
 */
function getDepthWarnings($save_id) {
    $players = getSquadPlayers($save_id);
    $counts = ['GK' => 0, 'DEF' => 0, 'MID' => 0, 'ATT' => 0];
    
    foreach ($players as $p) {
        if ($p['position'] == 'GK') $counts['GK']++;
        elseif (in_array($p['position'], ['CB','LB','RB','LWB','RWB'])) $counts['DEF']++;
        elseif (in_array($p['position'], ['CDM','CM','CAM','LM','RM'])) $counts['MID']++;
        else $counts['ATT']++;
    }
    
    $warnings = [];
    if ($counts['GK'] < 2) $warnings[] = ['pos' => 'Goalkeepers', 'count' => $counts['GK'], 'needed' => 2];
    if ($counts['DEF'] < 6) $warnings[] = ['pos' => 'Defenders', 'count' => $counts['DEF'], 'needed' => 6];
    if ($counts['MID'] < 6) $warnings[] = ['pos' => 'Midfielders', 'count' => $counts['MID'], 'needed' => 6];
    if ($counts['ATT'] < 4) $warnings[] = ['pos' => 'Attackers', 'count' => $counts['ATT'], 'needed' => 4];
    
    return $warnings;
}

/**
 * Get Match Form Guide
 * Returns sequence of results (W/D/L) leading up to a specific match date
 */
function getMatchFormGuide($save_id, $match_date, $limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT result 
        FROM matches 
        WHERE save_id = ? AND match_date < ? AND result != 'pending'
        ORDER BY match_date DESC 
        LIMIT ?
    ");
    $stmt->execute([$save_id, $match_date, $limit]);
    return array_reverse($stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Get Man of the Match
 * Returns player with highest rating for a completed match
 */
function getMotM($match_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.player_name, p.position, pp.match_rating
        FROM player_performances pp
        JOIN players p ON pp.player_id = p.player_id
        WHERE pp.match_id = ?
        ORDER BY pp.match_rating DESC, p.overall_rating DESC
        LIMIT 1
    ");
    $stmt->execute([$match_id]);
    return $stmt->fetch();
}

/**
 * Get Career History snapshots
 */
function getCareerHistory($save_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM career_history WHERE save_id = ? ORDER BY created_at DESC");
    $stmt->execute([$save_id]);
    return $stmt->fetchAll();
}

/**
 * Get Career-wide Records (all-time)
 */
function getCareerRecords($save_id) {
    $db = getDB();
    $records = [];

    // All-time top scorer
    $stmt = $db->prepare("SELECT player_name, goals FROM players WHERE save_id = ? ORDER BY goals DESC LIMIT 1");
    $stmt->execute([$save_id]);
    $records['top_scorer'] = $stmt->fetch();

    // All-time most appearances
    $stmt = $db->prepare("SELECT player_name, games_played FROM players WHERE save_id = ? ORDER BY games_played DESC LIMIT 1");
    $stmt->execute([$save_id]);
    $records['most_apps'] = $stmt->fetch();

    // Biggest Win
    $stmt = $db->prepare("
        SELECT opponent, team_score, opponent_score, match_date, competition_id 
        FROM matches 
        WHERE save_id = ? AND result = 'win' 
        ORDER BY (team_score - opponent_score) DESC, team_score DESC 
        LIMIT 1
    ");
    $stmt->execute([$save_id]);
    $records['biggest_win'] = $stmt->fetch();

    // Biggest Defeat
    $stmt = $db->prepare("
        SELECT opponent, team_score, opponent_score, match_date, competition_id 
        FROM matches 
        WHERE save_id = ? AND result = 'loss' 
        ORDER BY (opponent_score - team_score) DESC, opponent_score DESC 
        LIMIT 1
    ");
    $stmt->execute([$save_id]);
    $records['biggest_defeat'] = $stmt->fetch();

    // Total Trophy count (approx from history)
    $stmt = $db->prepare("SELECT COUNT(*) FROM career_history WHERE save_id = ?");
    $stmt->execute([$save_id]);
    $records['seasons_completed'] = $stmt->fetchColumn();

    return $records;
}
/**
 * Check for Fixture Congestion
 * Returns true if match was played <= 3 days after previous match
 */
function getFixtureCongestion($save_id, $match_date) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT match_date 
        FROM matches 
        WHERE save_id = ? AND match_date < ? AND result != 'pending'
        ORDER BY match_date DESC 
        LIMIT 1
    ");
    $stmt->execute([$save_id, $match_date]);
    $prev_date = $stmt->fetchColumn();
    
    if ($prev_date) {
        $days = (strtotime($match_date) - strtotime($prev_date)) / (60 * 60 * 24);
        return $days <= 3;
    }
    return false;
}
?>
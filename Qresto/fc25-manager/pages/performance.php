<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$db = getDB();

// Get completed matches
$stmt = $db->prepare("
    SELECT m.*, c.competition_name
    FROM matches m
    JOIN competitions c ON m.competition_id = c.competition_id
    WHERE m.save_id = ? AND m.result != 'pending'
    ORDER BY m.match_date DESC
");
$stmt->execute([$save['save_id']]);
$completed_matches = $stmt->fetchAll();

$selected_match_id = null;
$match_details = null;
$lineup_players = [];
$all_squad_players = [];

if (isset($_GET['match_id'])) {
    $selected_match_id = (int)$_GET['match_id'];
    
    // Get match details
    $stmt = $db->prepare("
        SELECT m.*, c.competition_name
        FROM matches m
        JOIN competitions c ON m.competition_id = c.competition_id
        WHERE m.match_id = ? AND m.save_id = ?
    ");
    $stmt->execute([$selected_match_id, $save['save_id']]);
    $match_details = $stmt->fetch();
    
    // Get lineup players for this match
    $stmt = $db->prepare("
        SELECT p.*, ml.lineup_type,
               COALESCE(pp.match_rating, 0) as existing_rating,
               COALESCE(pp.minutes_played, 0) as existing_minutes,
               COALESCE(pp.goals, 0) as existing_goals,
               COALESCE(pp.assists, 0) as existing_assists,
               COALESCE(pp.clean_sheet, 0) as existing_clean_sheet,
               COALESCE(pp.yellow_card, 0) as existing_yellow,
               COALESCE(pp.red_card, 0) as existing_red,
               pp.performance_id
        FROM match_lineups ml
        JOIN players p ON ml.player_id = p.player_id
        LEFT JOIN player_performances pp ON pp.match_id = ml.match_id AND pp.player_id = p.player_id
        WHERE ml.match_id = ?
        ORDER BY 
            CASE ml.lineup_type 
                WHEN 'starting' THEN 1 
                WHEN 'bench' THEN 2 
            END,
            p.player_name
    ");
    $stmt->execute([$selected_match_id]);
    $lineup_players = $stmt->fetchAll();
    
    // Get ALL squad players (for substitutes who weren't in lineup)
    $all_squad_players = getSquadPlayers($save['save_id']);
    
    // Get players who have performance data but weren't in lineup (manual subs)
    $stmt = $db->prepare("
        SELECT p.*, 
               'substitute' as lineup_type,
               pp.match_rating as existing_rating,
               pp.minutes_played as existing_minutes,
               pp.goals as existing_goals,
               pp.assists as existing_assists,
               pp.clean_sheet as existing_clean_sheet,
               pp.yellow_card as existing_yellow,
               pp.red_card as existing_red,
               pp.performance_id
        FROM player_performances pp
        JOIN players p ON pp.player_id = p.player_id
        WHERE pp.match_id = ?
        AND pp.player_id NOT IN (
            SELECT player_id FROM match_lineups WHERE match_id = ?
        )
    ");
    $stmt->execute([$selected_match_id, $selected_match_id]);
    $substitute_players = $stmt->fetchAll();
    
    // Merge substitutes with lineup players
    $lineup_players = array_merge($lineup_players, $substitute_players);
}

// Handle performance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_performance') {
    $match_id = (int)$_POST['match_id'];
    $performances = $_POST['performance'] ?? [];
    
    foreach ($performances as $player_id => $perf) {
        $rating = isset($perf['rating']) && $perf['rating'] !== '' ? (float)$perf['rating'] : null;
        $minutes = isset($perf['minutes']) ? (int)$perf['minutes'] : 0;
        $goals = isset($perf['goals']) ? (int)$perf['goals'] : 0;
        $assists = isset($perf['assists']) ? (int)$perf['assists'] : 0;
        $clean_sheet = isset($perf['clean_sheet']) ? 1 : 0;
        $yellow = isset($perf['yellow']) ? 1 : 0;
        $red = isset($perf['red']) ? 1 : 0;
        
        if ($rating !== null && $minutes > 0) {
            $verdict = isset($perf['verdict']) ? sanitize($perf['verdict']) : '';
            
            // Check if performance already exists
            $stmt = $db->prepare("SELECT performance_id FROM player_performances WHERE match_id = ? AND player_id = ?");
            $stmt->execute([$match_id, $player_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Update
                $stmt = $db->prepare("
                    UPDATE player_performances 
                    SET match_rating = ?, minutes_played = ?, goals = ?, assists = ?, 
                        clean_sheet = ?, yellow_card = ?, red_card = ?, post_match_verdict = ?
                    WHERE performance_id = ?
                ");
                $stmt->execute([$rating, $minutes, $goals, $assists, $clean_sheet, $yellow, $red, $verdict, $existing['performance_id']]);
            } else {
                // Insert
                $stmt = $db->prepare("
                    INSERT INTO player_performances (match_id, player_id, match_rating, minutes_played, 
                                                    goals, assists, clean_sheet, yellow_card, red_card, post_match_verdict)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$match_id, $player_id, $rating, $minutes, $goals, $assists, $clean_sheet, $yellow, $red, $verdict]);
            }
            
            // Update player form and stats (now includes trust)
            updatePlayerForm($player_id, $rating);
            updatePlayerStats($player_id, [
                'goals' => $goals,
                'assists' => $assists,
                'clean_sheet' => $clean_sheet,
                'yellow_card' => $yellow,
                'red_card' => $red,
                'minutes_played' => $minutes,
                'match_rating' => $rating // Pass rating for trust impact
            ]);
            
            // Recalculate bench score (already handled in updatePlayerForm, but keeping for consistency if needed)
            $stmt = $db->prepare("SELECT overall_rating, form_rating FROM players WHERE player_id = ?");
            $stmt->execute([$player_id]);
            $player = $stmt->fetch();
            $new_bench_score = calculateBenchScore($player['overall_rating'], $player['form_rating']);
            $stmt = $db->prepare("UPDATE players SET bench_score = ? WHERE player_id = ?");
            $stmt->execute([$new_bench_score, $player_id]);
        }
    }
    
    $_SESSION['success'] = "Performance data saved successfully!";
    header('Location: performance.php?match_id=' . $match_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .intelligence-hub {
            margin-bottom: 48px;
        }
        .motm-spotlight {
            border: 1px solid rgba(255, 215, 0, 0.2) !important;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.08) 0%, transparent 100%) !important;
            box-shadow: 0 0 40px rgba(255, 215, 0, 0.1) !important;
        }
        .perf-input-small {
            width: 64px;
            padding: 10px;
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid var(--card-border);
            color: #fff;
            border-radius: 10px;
            text-align: center;
            font-weight: 800;
            font-size: 1rem;
            transition: var(--transition-smooth);
        }
        .perf-input-small:focus {
            border-color: var(--primary-light);
            background: rgba(0, 0, 0, 0.5);
            outline: none;
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
        }
        .verdict-input {
            width: 100%;
            padding: 14px;
            background: rgba(0, 0, 0, 0.2);
            border: 1px solid var(--card-border);
            color: var(--text-secondary);
            border-radius: 12px;
            font-size: 0.85rem;
            margin-top: 12px;
            resize: vertical;
            min-height: 70px;
            transition: var(--transition-smooth);
            font-family: inherit;
        }
        .verdict-input:focus {
            border-color: rgba(255, 255, 255, 0.1);
            color: #fff;
            background: rgba(0, 0, 0, 0.4);
            outline: none;
        }
        .substitute-section {
            margin-top: 64px;
            padding: 40px;
            border-radius: 28px;
            border: 2px dashed var(--card-border);
            background: rgba(255, 255, 255, 0.01);
        }
        .perf-checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--primary-light);
        }
    </style>
</head>
<body>
    <div class="dashboard">
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1 class="page-title">Performance Lab</h1>
                    <p class="page-subtitle">Post-match intelligence & player development metrics</p>
                </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (empty($completed_matches)): ?>
                <div class="alert alert-info">
                    No completed matches yet. <a href="matches.php">Add match scores</a> to enter performance data.
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label class="form-label">Select Match</label>
                    <select class="form-select" onchange="window.location.href='performance.php?match_id=' + this.value">
                        <option value="">Choose a match...</option>
                        <?php foreach ($completed_matches as $match): ?>
                            <option value="<?= $match['match_id'] ?>" <?= $selected_match_id == $match['match_id'] ? 'selected' : '' ?>>
                                <?= date('M d, Y', strtotime($match['match_date'])) ?> - 
                                <?= $match['home_away'] == 'home' ? 'vs' : '@' ?> 
                                <?= htmlspecialchars($match['opponent']) ?> 
                                (<?= $match['team_score'] ?>-<?= $match['opponent_score'] ?> <?= strtoupper($match['result']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($match_details): 
                    // Calculate Team Avg Rating for this match if data exists
                    $team_avg = 0;
                    $motm = getMotM($selected_match_id);
                    if (!empty($lineup_players)) {
                        $total_r = 0;
                        $count_r = 0;
                        foreach($lineup_players as $p) {
                            if($p['existing_rating'] > 0) {
                                $total_r += $p['existing_rating'];
                                $count_r++;
                            }
                        }
                        $team_avg = $count_r > 0 ? round($total_r / $count_r, 1) : 0;
                    }
                ?>
                    <div class="stats-grid intelligence-hub">
                        <div class="stat-card animate-fade-in" style="text-align: center;">
                            <h3 class="stat-label">Match Outcome</h3>
                            <div class="stat-value" style="color: <?= $match_details['result'] == 'win' ? 'var(--success)' : ($match_details['result'] == 'loss' ? 'var(--danger)' : 'var(--text-primary)') ?>">
                                <?= strtoupper($match_details['result']) ?>
                            </div>
                            <div class="stat-change" style="font-size: 0.7rem; justify-content: center;"><?= $match_details['team_score'] ?> - <?= $match_details['opponent_score'] ?> GOALS</div>
                        </div>
                        <div class="stat-card animate-fade-in" style="text-align: center;">
                            <h3 class="stat-label">Team Performance</h3>
                            <div class="stat-value"><?= number_format($team_avg ?: 0, 1) ?></div>
                            <div class="stat-change" style="font-size: 0.7rem; justify-content: center;">AVG MATCH RATING</div>
                        </div>
                        <?php if ($motm): ?>
                        <div class="stat-card motm-spotlight animate-fade-in" style="text-align: center;">
                            <h3 class="stat-label" style="color: #ffd700;">★ MAN OF THE MATCH</h3>
                            <div class="stat-value" style="font-size: 1.4rem; color: #fff; text-shadow: 0 0 10px rgba(255,215,0,0.3);"><?= strtoupper(htmlspecialchars($motm['player_name'])) ?></div>
                            <div class="stat-change" style="font-size: 0.7rem; color: #ffd700; font-weight: 800; justify-content: center;"><?= number_format($motm['match_rating'], 1) ?> POTM SCORE</div>
                        </div>
                        <?php endif; ?>
                        <div class="stat-card animate-fade-in" style="text-align: center;">
                            <h3 class="stat-label">Competition</h3>
                            <div class="stat-value" style="font-size: 1.1rem; color: var(--primary-light);"><?= strtoupper(htmlspecialchars($match_details['competition_name'])) ?></div>
                            <div class="stat-change" style="font-size: 0.7rem; justify-content: center;">SEASON FIXTURE</div>
                        </div>
                    </div>

                    <form method="POST" id="performanceForm">
                        <input type="hidden" name="action" value="save_performance">
                        <input type="hidden" name="match_id" value="<?= $selected_match_id ?>">

                        <?php if (!empty($lineup_players)): ?>
                            <h3 class="mt-3 mb-2">Starting XI & Bench</h3>
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Player</th>
                                            <th>Pos</th>
                                            <th>Type</th>
                                            <th>Form</th>
                                            <th>Rating (0-10)</th>
                                            <th>Minutes</th>
                                            <th>Goals</th>
                                            <th>Assists</th>
                                            <th>CS</th>
                                            <th>YC</th>
                                            <th>RC</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lineup_players as $player): 
                                            // Get trend and tier
                                            $rating = $player['existing_rating'] > 0 ? (float)$player['existing_rating'] : 0;
                                            $trend = getRatingTrend($player['player_id'], $rating);
                                            
                                            $tier_class = 'rating-average';
                                            if ($rating >= 9.0) $tier_class = 'rating-gold';
                                            elseif ($rating >= 7.5) $tier_class = 'rating-excellent';
                                            elseif ($rating >= 6.5) $tier_class = 'rating-good';
                                            elseif ($rating > 0 && $rating <= 5.5) $tier_class = 'rating-poor';

                                            // Fetch existing verdict
                                            $stmt = $db->prepare("SELECT post_match_verdict FROM player_performances WHERE player_id = ? AND match_id = ?");
                                            $stmt->execute([$player['player_id'], $selected_match_id]);
                                            $verdict = $stmt->fetchColumn() ?: generatePerformanceVerdict($rating, $player['position'], []);
                                        ?>
                                            <tr class="player-row animate-fade-in">
                                                <td>
                                                    <div style="display: flex; flex-direction: column; gap: 4px;">
                                                        <div style="font-weight: 700; color: #fff; font-size: 1rem;"><?= htmlspecialchars($player['player_name']) ?></div>
                                                        <div style="display: flex; align-items: center; gap: 8px;">
                                                            <div class="trust-indicator" style="font-size: 0.65rem; background: rgba(255,255,255,0.05); padding: 2px 6px; border-radius: 4px; color: var(--text-muted); font-weight: 600;">
                                                                TRUST: <?= number_format($player['manager_trust'] ?? 5.0, 1) ?>
                                                            </div>
                                                            <?php if ($motm && $motm['player_name'] == $player['player_name']): ?>
                                                                <span style="font-size: 0.8rem;">⭐</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-secondary);"><?= $player['position'] ?></span></td>
                                                <td>
                                                    <?php if ($player['lineup_type'] == 'starting'): ?>
                                                        <span class="badge" style="background: rgba(124, 58, 237, 0.1); color: var(--primary-light); border: 1px solid rgba(124, 58, 237, 0.2);">START XI</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background: rgba(255,255,255,0.05); color: var(--text-muted);">BENCH</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div style="display: flex; flex-direction: column; gap: 4px;">
                                                        <span style="font-weight: 800; color: #fff;"><?= number_format($player['form_rating'], 1) ?></span>
                                                        <?php if ($rating > 0): ?>
                                                            <div style="font-size: 0.65rem; color: <?= $trend['color'] ?>; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;">
                                                                <?= $trend['icon'] ?> <?= $trend['label'] ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="display: flex; flex-direction: column; gap: 8px;">
                                                        <input type="number" 
                                                               name="performance[<?= $player['player_id'] ?>][rating]" 
                                                               class="perf-input-small" 
                                                               style="background: <?= $rating > 0 ? (
                                                                   $rating >= 9.0 ? 'rgba(255,215,0,0.1)' : (
                                                                   $rating >= 7.5 ? 'rgba(0,255,133,0.1)' : (
                                                                   $rating >= 6.5 ? 'rgba(168,255,0,0.1)' : (
                                                                   $rating <= 5.5 ? 'rgba(255,75,75,0.1)' : 'rgba(0,0,0,0.2)')))) : 'rgba(0,0,0,0.2)' ?>; 
                                                                      color: <?= $rating > 0 ? (
                                                                   $rating >= 9.0 ? '#ffd700' : (
                                                                   $rating >= 7.5 ? 'var(--success)' : (
                                                                   $rating >= 6.5 ? '#a8ff00' : (
                                                                   $rating <= 5.5 ? 'var(--danger)' : '#fff')))) : '#fff' ?>;
                                                                      border: 1px solid <?= $rating > 0 ? (
                                                                   $rating >= 9.0 ? 'rgba(255,215,0,0.2)' : (
                                                                   $rating >= 7.5 ? 'rgba(0,255,133,0.2)' : (
                                                                   $rating >= 6.5 ? 'rgba(168,255,0,0.2)' : (
                                                                   $rating <= 5.5 ? 'rgba(255,75,75,0.2)' : 'rgba(255,255,255,0.05)')))) : 'rgba(255,255,255,0.05)' ?>;"
                                                               step="0.1" 
                                                               min="0" 
                                                               max="10" 
                                                               value="<?= $player['existing_rating'] > 0 ? number_format($player['existing_rating'], 1) : '' ?>"
                                                               placeholder="7.0">
                                                        <textarea name="performance[<?= $player['player_id'] ?>][verdict]" 
                                                                  class="verdict-input" 
                                                                  placeholder="Add match verdict..."><?= htmlspecialchars($verdict) ?></textarea>
                                                    </div>
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="performance[<?= $player['player_id'] ?>][minutes]" 
                                                           class="perf-input-small" 
                                                           min="0" 
                                                           max="120" 
                                                           value="<?= $player['existing_minutes'] > 0 ? $player['existing_minutes'] : ($player['lineup_type'] == 'starting' ? '90' : '') ?>"
                                                           placeholder="<?= $player['lineup_type'] == 'starting' ? '90' : '0' ?>">
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="performance[<?= $player['player_id'] ?>][goals]" 
                                                           class="perf-input-small" 
                                                           min="0" 
                                                           value="<?= $player['existing_goals'] ?>">
                                                </td>
                                                <td>
                                                    <input type="number" 
                                                           name="performance[<?= $player['player_id'] ?>][assists]" 
                                                           class="perf-input-small" 
                                                           min="0" 
                                                           value="<?= $player['existing_assists'] ?>">
                                                </td>
                                                <td>
                                                    <input type="checkbox" 
                                                           name="performance[<?= $player['player_id'] ?>][clean_sheet]" 
                                                           class="perf-checkbox"
                                                           <?= $player['existing_clean_sheet'] ? 'checked' : '' ?>>
                                                </td>
                                                <td>
                                                    <input type="checkbox" 
                                                           name="performance[<?= $player['player_id'] ?>][yellow]" 
                                                           class="perf-checkbox"
                                                           <?= $player['existing_yellow'] ? 'checked' : '' ?>>
                                                </td>
                                                <td>
                                                    <input type="checkbox" 
                                                           name="performance[<?= $player['player_id'] ?>][red]" 
                                                           class="perf-checkbox"
                                                           <?= $player['existing_red'] ? 'checked' : '' ?>>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Add Substitutes Section -->
                        <div class="substitute-section">
                            <h3 style="color: var(--secondary-color); margin-bottom: 15px;">
                                ➕ Add Substitutes (Not in Original Lineup)
                            </h3>
                            <p style="color: var(--text-secondary); margin-bottom: 20px;">
                                Use this section to add players who came on as substitutes but weren't in your original lineup. 
                                You can add up to 5 substitutes.
                            </p>

                            <div id="substituteContainer">
                                <!-- Substitute rows will be added here via JavaScript -->
                            </div>

                            <button type="button" onclick="addSubstituteRow()" class="btn btn-secondary btn-small mt-2" id="addSubBtn">
                                + Add Another Substitute
                            </button>
                            <span id="subCount" style="margin-left: 10px; color: var(--text-secondary);">0/5 added</span>
                        </div>

                        <button type="submit" class="btn btn-primary mt-3" style="font-size: 1.1rem; padding: 15px 30px;">
                            💾 Save All Performance Data
                        </button>
                    </form>

                    <script>
                        let subCount = 0;
                        const maxSubs = 5;
                        const allPlayers = <?= json_encode($all_squad_players) ?>;
                        const lineupPlayerIds = <?= json_encode(array_column($lineup_players, 'player_id')) ?>;

                        // Filter out players already in lineup
                        const availablePlayers = allPlayers.filter(p => !lineupPlayerIds.includes(p.player_id));

                        function addSubstituteRow() {
                            if (subCount >= maxSubs) {
                                alert('Maximum 5 substitutes allowed');
                                return;
                            }

                            subCount++;
                            const container = document.getElementById('substituteContainer');
                            const rowId = 'sub-' + subCount;

                            const row = document.createElement('div');
                            row.id = rowId;
                            row.style.cssText = 'background: var(--bg-dark); padding: 15px; margin-bottom: 10px; border-radius: 8px; border: 1px solid var(--border-color);';
                            
                            row.innerHTML = `
                                <div style="display: flex; gap: 15px; align-items: flex-start; flex-wrap: wrap;">
                                    <div style="flex: 1; min-width: 200px;">
                                        <label style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 5px;">Player</label>
                                        <select name="performance[sub${subCount}_player][player_id]" class="player-select" required onchange="updateSubPlayerName(${subCount}, this.value)" style="width: 100%;">
                                            <option value="">Select player...</option>
                                            ${availablePlayers.map(p => `
                                                <option value="${p.player_id}">${p.player_name} (${p.position})</option>
                                            `).join('')}
                                        </select>
                                        <textarea name="performance[sub${subCount}_player][verdict]" class="verdict-input" placeholder="Add match verdict..." style="margin-top: 10px;"></textarea>
                                    </div>
                                    <input type="hidden" name="performance[sub${subCount}_player][is_sub]" value="1">
                                    <div>
                                        <label style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 5px;">Rating</label>
                                        <input type="number" name="performance[sub${subCount}_player][rating]" class="perf-input-small" step="0.1" min="0" max="10" placeholder="7.0" required>
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 5px;">Minutes</label>
                                        <input type="number" name="performance[sub${subCount}_player][minutes]" class="perf-input-small" min="1" max="120" placeholder="30" required>
                                    </div>
                                    <div style="display: flex; gap: 10px;">
                                        <div>
                                            <label style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 5px;">G</label>
                                            <input type="number" name="performance[sub${subCount}_player][goals]" class="perf-input-small" min="0" value="0" style="width: 50px;">
                                        </div>
                                        <div>
                                            <label style="display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 5px;">A</label>
                                            <input type="number" name="performance[sub${subCount}_player][assists]" class="perf-input-small" min="0" value="0" style="width: 50px;">
                                        </div>
                                    </div>
                                    <div style="display: flex; gap: 10px; align-items: center; padding-top: 25px;">
                                        <label title="Yellow Card">🟨 <input type="checkbox" name="performance[sub${subCount}_player][yellow]" class="perf-checkbox"></label>
                                        <label title="Red Card">🟥 <input type="checkbox" name="performance[sub${subCount}_player][red]" class="perf-checkbox"></label>
                                    </div>
                                    <div style="padding-top: 25px;">
                                        <button type="button" onclick="removeSubstituteRow('${rowId}')" class="btn btn-danger btn-small" style="padding: 5px 10px;">✕</button>
                                    </div>
                                </div>
                            `;

                            container.appendChild(row);
                            updateSubCount();
                            updateAddSubButton();
                        }

                        function removeSubstituteRow(rowId) {
                            document.getElementById(rowId).remove();
                            subCount--;
                            updateSubCount();
                            updateAddSubButton();
                        }

                        function updateSubCount() {
                            document.getElementById('subCount').textContent = subCount + '/5 added';
                        }

                        function updateAddSubButton() {
                            const btn = document.getElementById('addSubBtn');
                            if (subCount >= maxSubs) {
                                btn.disabled = true;
                                btn.style.opacity = '0.5';
                                btn.style.cursor = 'not-allowed';
                            } else {
                                btn.disabled = false;
                                btn.style.opacity = '1';
                                btn.style.cursor = 'pointer';
                            }
                        }

                        // Handle form submission to convert sub player IDs
                        document.getElementById('performanceForm').addEventListener('submit', function(e) {
                            // Convert sub_{n}_player format to actual player_id
                            const formData = new FormData(this);
                            const form = this;
                            
                            for (let i = 1; i <= subCount; i++) {
                                const selectName = `performance[sub${i}_player][player_id]`;
                                const select = form.querySelector(`select[name="${selectName}"]`);
                                
                                if (select && select.value) {
                                    const playerId = select.value;
                                    const prefix = `performance[sub${i}_player]`;
                                    const newPrefix = `performance[${playerId}]`;
                                    
                                    // Rename all inputs for this sub
                                    const inputs = form.querySelectorAll(`[name^="${prefix}"]`);
                                    inputs.forEach(input => {
                                        if (input.name !== selectName) {
                                            const fieldName = input.name.split('][')[1];
                                            input.name = `${newPrefix}[${fieldName}`;
                                        }
                                    });
                                    
                                    // Remove the player_id select
                                    select.remove();
                                }
                            }
                        });
                    </script>

                <?php else: ?>
                    <div class="alert alert-info mt-3">
                        Match not found or no access to this match.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

// Handle player operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    
    if (isset($_POST['action']) && $_POST['action'] === 'add_player') {
        $name = sanitize($_POST['player_name']);
        $position = sanitize($_POST['position']);
        $age = (int)$_POST['age'];
        $overall = (int)$_POST['overall'];
        $contract = sanitize($_POST['contract_type']);
        
        $form = 7.0;
        $bench_score = calculateBenchScore($overall, $form);
        
        $stmt = $db->prepare("
            INSERT INTO players (save_id, player_name, position, age, overall_rating, 
                               contract_type, form_rating, bench_score)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$save['save_id'], $name, $position, $age, $overall, $contract, $form, $bench_score])) {
            $_SESSION['success'] = "Player added successfully!";
        } else {
            $_SESSION['error'] = "Failed to add player.";
        }
        header('Location: squad.php');
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'delete_player') {
        $player_id = (int)$_POST['player_id'];
        $stmt = $db->prepare("UPDATE players SET is_active = 0 WHERE player_id = ? AND save_id = ?");
        if ($stmt->execute([$player_id, $save['save_id']])) {
            $_SESSION['success'] = "Player removed from squad.";
        }
        header('Location: squad.php');
        exit;
    }
}

$players = getSquadPlayers($save['save_id']);

// Filter Squad Logic
$filter = $_GET['filter'] ?? 'all';
if ($filter !== 'all') {
    $players = array_filter($players, function($p) use ($filter) {
        if ($filter === 'GK') return $p['position'] === 'GK';
        if ($filter === 'DEF') return in_array($p['position'], ['CB','LB','RB','LWB','RWB']);
        if ($filter === 'MID') return in_array($p['position'], ['CDM','CM','CAM','LM','RM']);
        if ($filter === 'ATT') return in_array($p['position'], ['ST','CF','LW','RW']);
        return true;
    });
}

$positions_group = [
    'GK' => [],
    'DEF' => [],
    'MID' => [],
    'ATT' => []
];

foreach ($players as $player) {
    if ($player['position'] == 'GK') {
        $positions_group['GK'][] = $player;
    } elseif (in_array($player['position'], ['LB', 'CB', 'RB', 'LWB', 'RWB'])) {
        $positions_group['DEF'][] = $player;
    } elseif (in_array($player['position'], ['CDM', 'CM', 'CAM', 'LM', 'RM'])) {
        $positions_group['MID'][] = $player;
    } else {
        $positions_group['ATT'][] = $player;
    }
}

// -----------------------------------------------------------------------------
// SQUAD ANALYSIS LOGIC
// -----------------------------------------------------------------------------

// 1. Calculate Quality Gap (Starters vs Bench)
$quality_gaps = [];
foreach ($positions_group as $group => $grp_players) {
    if (count($grp_players) < 2) {
        $quality_gaps[$group] = ['diff' => 0, 'status' => 'neutral'];
        continue;
    }
    
    // Sort by OVR desc
    usort($grp_players, function($a, $b) { return $b['overall_rating'] - $a['overall_rating']; });
    
    // Define "Starter" count based on group
    $starter_count = ($group == 'GK') ? 1 : ($group == 'DEF' || $group == 'MID' ? 3 : 3);
    
    $starters = array_slice($grp_players, 0, $starter_count);
    $bench = array_slice($grp_players, $starter_count, $starter_count); // Compare to next tier
    
    if (empty($bench)) {
        $quality_gaps[$group] = ['diff' => 0, 'status' => 'critical']; // No depth!
        continue;
    }
    
    $avg_start = array_sum(array_column($starters, 'overall_rating')) / count($starters);
    $avg_bench = array_sum(array_column($bench, 'overall_rating')) / count($bench);
    
    $diff = round($avg_start - $avg_bench, 1);
    
    // Determine status
    if ($diff > 10) $status = 'critical'; 
    elseif ($diff > 5) $status = 'warning';
    else $status = 'good';
    
    $quality_gaps[$group] = ['diff' => $diff, 'status' => $status];
}

// 2. Identify Happiness & Fatigue Issues
function getPlayerStatus($p, $total_matches) {
    $status = [];
    
    // Happiness (Games Played vs Role)
    $play_ratio = $total_matches > 0 ? ($p['games_played'] / $total_matches) : 0;
    
    if ($p['contract_type'] == 'crucial' && $play_ratio < 0.7) $status[] = ['icon' => '😤', 'text' => 'Unhappy: Wants more distinct game time'];
    if ($p['contract_type'] == 'important' && $play_ratio < 0.5) $status[] = ['icon' => '😕', 'text' => 'Concerned: Needs game time'];
    if ($p['contract_type'] == 'prospect' && $play_ratio > 0.4) $status[] = ['icon' => '🚀', 'text' => 'Excelling: Deserves new contract'];
    
    // Fatigue (Simulated by recent games/form)
    if ($p['form_rating'] < 6.0 && $p['games_played'] > 5) $status[] = ['icon' => '🔋', 'text' => 'Fatigued: Needs rest'];
    
    // Performance Trajectory
    $perf_diff = $p['form_rating'] - ($p['overall_rating'] / 10);
    if ($perf_diff > 1.0) $status[] = ['icon' => '🔥', 'text' => 'Overperforming (+'.round($perf_diff,1).')'];
    if ($perf_diff < -1.0) $status[] = ['icon' => '❄️', 'text' => 'Underperforming ('.round($perf_diff,1).')'];

    return $status;
}

// Get total matches for percentage calcs
$stmt = getDB()->prepare("SELECT COUNT(*) FROM matches WHERE save_id = ? AND result != 'pending'");
$stmt->execute([$save['save_id']]);
$total_played = $stmt->fetchColumn(); 
if ($total_played == 0) $total_played = 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Squad - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .filter-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            padding: 8px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 16px;
            width: fit-content;
        }
        .filter-tab {
            padding: 10px 20px;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 700;
            font-size: 0.85rem;
            transition: var(--transition-bounce);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .filter-tab:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.05);
        }
        .filter-tab.active {
            background: #fff;
            color: #000;
            box-shadow: 0 8px 20px rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>
        <!-- Main Content -->
        <main class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <div class="flex-between">
                        <div>
                            <h1 class="page-title">Squad Command</h1>
                            <p class="page-subtitle">Human capital management & tactical depth</p>
                        </div>
                        <div style="display: flex; gap: 12px; align-items: center;">
                            <a href="player_comparison.php" class="btn btn-secondary" style="font-weight: 700;">⚖️ Compare Players</a>
                            <button onclick="showAddPlayerModal()" class="btn btn-primary animate-pulse-glow" style="font-weight: 800;">+ INDUCT PLAYER</button>
                        </div>
                    </div>
                </div>

                <!-- Export Buttons -->
                <div style="display: flex; gap: 12px; margin-bottom: 24px; justify-content: flex-end; flex-wrap: wrap;">
                    <a href="../api/export_csv_preview.php?type=squad" class="btn btn-secondary" style="font-size: 0.9rem; padding: 10px 20px;">
                        📊 Export Squad (CSV)
                    </a>
                    <a href="../api/export_csv_preview.php?type=statistics" class="btn btn-secondary" style="font-size: 0.9rem; padding: 10px 20px;">
                        📈 Export Stats (CSV)
                    </a>
                    <a href="../api/export_pdf.php" class="btn btn-primary" style="font-size: 0.9rem; padding: 10px 20px;" target="_blank">
                        📄 Season Report (HTML)
                    </a>
                </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">All Players</a>
                <a href="?filter=GK" class="filter-tab <?= $filter === 'GK' ? 'active' : '' ?>">Goalkeepers</a>
                <a href="?filter=DEF" class="filter-tab <?= $filter === 'DEF' ? 'active' : '' ?>">Defenders</a>
                <a href="?filter=MID" class="filter-tab <?= $filter === 'MID' ? 'active' : '' ?>">Midfielders</a>
                <a href="?filter=ATT" class="filter-tab <?= $filter === 'ATT' ? 'active' : '' ?>">Attackers</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Total Squad</div>
                    <div class="stat-value"><?= count($players) ?></div>
                    <div class="stat-change" style="font-size: 0.75rem;">ACTIVE MEMBERS</div>
                </div>
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Average Age</div>
                    <div class="stat-value"><?= count($players) > 0 ? round(array_sum(array_column($players, 'age')) / count($players), 1) : 0 ?></div>
                    <div class="stat-change" style="font-size: 0.75rem;">YEARS OLD</div>
                </div>
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Avg Quality</div>
                    <div class="stat-value"><?= count($players) > 0 ? round(array_sum(array_column($players, 'overall_rating')) / count($players), 1) : 0 ?></div>
                    <div class="stat-change" style="font-size: 0.75rem;">OVR RATING</div>
                </div>
                <div class="stat-card glass-panel animate-fade-in">
                    <div class="stat-label">Avg Condition</div>
                    <div class="stat-value"><?= count($players) > 0 ? round(array_sum(array_column($players, 'form_rating')) / count($players), 1) : 0 ?></div>
                    <div class="stat-change" style="font-size: 0.75rem;">MATCH FORM</div>
                </div>
            </div>

            <?php foreach ($positions_group as $pos_group => $group_players): ?>
                <?php if (!empty($group_players)): 
                    // Calculate visual gap width (max 100px)
                    $gap_data = $quality_gaps[$pos_group] ?? ['diff' => 0, 'status' => 'neutral'];
                    $gap_color = $gap_data['status'] == 'critical' ? '#ef4444' : ($gap_data['status'] == 'warning' ? '#f59e0b' : '#10b981');
                ?>
                    <div class="flex-between mt-4 mb-2" style="padding: 0 8px;">
                        <h2 style="margin: 0; font-size: 1.5rem; font-weight: 900; letter-spacing: -0.04em;">
                            <?= $pos_group == 'GK' ? 'Goalkeepers' : ($pos_group == 'DEF' ? 'Defensive Wall' : ($pos_group == 'MID' ? 'Engine Room' : 'Front Line')) ?>
                            <span style="color: var(--text-muted); font-size: 0.8rem; margin-left: 8px; font-weight: 700;">/ <?= count($group_players) ?> Active</span>
                        </h2>
                        
                        <?php if ($gap_data['diff'] > 0): ?>
                        <div class="glass-panel" style="padding: 10px 18px; border-radius: 14px; font-size: 0.75rem; display: flex; align-items: center; gap: 14px;">
                            <span style="color: var(--text-muted); font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em;">Quality Gap</span>
                            <div style="width: 80px; height: 6px; background: rgba(255,255,255,0.05); border-radius: 3px; position: relative; overflow: hidden;">
                                <div style="width: <?= min(100, $gap_data['diff'] * 10) ?>%; height: 100%; background: <?= $gap_color ?>; box-shadow: 0 0 10px <?= $gap_color ?>;"></div>
                            </div>
                            <strong style="color: <?= $gap_color ?>; font-weight: 900;"><?= $gap_data['diff'] ?> OVR</strong>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Status</th>
                                    <th>Name</th>
                                    <th>Pos</th>
                                    <th>Age</th>
                                    <th>OVR</th>
                                    <th>Form</th>
                                    <th>Role</th>
                                    <th>Apps</th>
                                    <th>G/A</th>
                                    <th>Avg Rating</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($group_players as $player): 
                                    $statuses = getPlayerStatus($player, $total_played);
                                ?>
                                    <tr class="animate-fade-in">
                                        <td style="width: 60px; text-align: center;">
                                            <?php if (empty($statuses)): ?>
                                                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,0.05);"></span>
                                            <?php else: ?>
                                                <div style="display: flex; gap: 4px; justify-content: center;">
                                                    <?php foreach ($statuses as $s): ?>
                                                        <span title="<?= $s['text'] ?>" style="cursor: help; font-size: 1.1rem; filter: drop-shadow(0 0 5px rgba(255,255,255,0.2));"><?= $s['icon'] ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="player_profile.php?id=<?= $player['player_id'] ?>" style="text-decoration: none; color: inherit; display: block; transition: all 0.3s ease;" onmouseover="this.style.color='var(--primary-light)'" onmouseout="this.style.color='inherit'">
                                                <div style="font-weight: 700; color: #fff; font-size: 1rem;"><?= htmlspecialchars($player['player_name']) ?></div>
                                                <?php if ($player['overall_rating'] >= 88): ?>
                                                    <div style="font-size: 0.6rem; color: #ffd700; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800; margin-top: 2px;">★ WORLD CLASS</div>
                                                <?php elseif ($player['overall_rating'] >= 84): ?>
                                                    <div style="font-size: 0.6rem; color: var(--primary-light); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800; margin-top: 2px;">★ ELITE</div>
                                                <?php endif; ?>
                                            </a>
                                        </td>
                                        <td><span class="badge" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: var(--text-secondary);"><?= $player['position'] ?></span></td>
                                        <td style="color: var(--text-secondary);"><?= $player['age'] ?></td>
                                        <td>
                                            <div style="font-weight: 900; color: #fff; font-size: 1.25rem; letter-spacing: -1px;"><?= $player['overall_rating'] ?></div>
                                        </td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="font-weight: 800; color: <?= $player['form_rating'] >= 7.5 ? 'var(--success)' : ($player['form_rating'] < 6.0 ? 'var(--danger)' : 'var(--text-primary)') ?>">
                                                    <?= number_format($player['form_rating'], 1) ?>
                                                </span>
                                                <div style="width: 40px; height: 4px; background: rgba(255,255,255,0.05); border-radius: 2px;">
                                                    <div style="width: <?= ($player['form_rating'] / 10) * 100 ?>%; height: 100%; background: <?= $player['form_rating'] >= 7.5 ? 'var(--success)' : ($player['form_rating'] < 6.0 ? 'var(--danger)' : 'var(--primary-color)') ?>; border-radius: 2px;"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge" style="background: rgba(124, 58, 237, 0.1); color: var(--primary-light); border: 1px solid rgba(124, 58, 237, 0.2);"><?= ucfirst($player['contract_type']) ?></span></td>
                                        <td>
                                            <div style="font-weight: 700;"><?= $player['games_played'] ?></div>
                                            <?php if ($total_played > 0): ?>
                                            <div style="width: 60px; height: 3px; background: rgba(255,255,255,0.05); margin-top: 6px; border-radius: 2px; overflow: hidden;">
                                                <div style="width: <?= ($player['games_played'] / $total_played) * 100 ?>%; height: 100%; background: var(--secondary-color); box-shadow: 0 0 10px var(--secondary-color);"></div>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="font-weight: 700;"><?= $player['goals'] ?> <span style="font-weight: 400; color: var(--text-muted); font-size: 0.8rem;">G</span></div>
                                            <div style="font-weight: 700; margin-top: 2px;"><?= $player['assists'] ?> <span style="font-weight: 400; color: var(--text-muted); font-size: 0.8rem;">A</span></div>
                                        </td>
                                        <td style="font-weight: 900; font-size: 1.1rem; color: var(--primary-light);"><?= $player['average_rating'] > 0 ? number_format($player['average_rating'], 1) : '-' ?></td>
                                        <td>
                                            <div style="display: flex; gap: 8px;">
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Release this player? This cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete_player">
                                                    <input type="hidden" name="player_id" value="<?= $player['player_id'] ?>">
                                                    <button type="submit" class="btn btn-secondary" style="padding: 8px; width: 32px; height: 32px;">✕</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if (empty($players)): ?>
                <div class="text-center mt-4" style="padding: 60px 20px; background: var(--bg-light); border-radius: 12px;">
                    <h2>No Players in Squad</h2>
                    <p style="color: var(--text-secondary); margin: 20px 0;">Start building your squad by adding players</p>
                    <button onclick="showAddPlayerModal()" class="btn btn-primary">Add Your First Player</button>
                </div>
            <?php endif; ?>
            </div>
        </main>
    </div>

    <div id="addPlayerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Add New Player</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_player">
                <div class="form-group">
                    <label class="form-label">Player Name</label>
                    <input type="text" name="player_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Position</label>
                    <select name="position" class="form-select" required>
                        <optgroup label="Goalkeeper">
                            <option value="GK">GK - Goalkeeper</option>
                        </optgroup>
                        <optgroup label="Defenders">
                            <option value="CB">CB - Center Back</option>
                            <option value="LB">LB - Left Back</option>
                            <option value="RB">RB - Right Back</option>
                            <option value="LWB">LWB - Left Wing Back</option>
                            <option value="RWB">RWB - Right Wing Back</option>
                        </optgroup>
                        <optgroup label="Midfielders">
                            <option value="CDM">CDM - Defensive Midfielder</option>
                            <option value="CM">CM - Central Midfielder</option>
                            <option value="CAM">CAM - Attacking Midfielder</option>
                            <option value="LM">LM - Left Midfielder</option>
                            <option value="RM">RM - Right Midfielder</option>
                        </optgroup>
                        <optgroup label="Forwards">
                            <option value="LW">LW - Left Winger</option>
                            <option value="RW">RW - Right Winger</option>
                            <option value="ST">ST - Striker</option>
                            <option value="CF">CF - Center Forward</option>
                        </optgroup>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Age</label>
                    <input type="number" name="age" class="form-input" min="16" max="45" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Overall Rating (1-99)</label>
                    <input type="number" name="overall" class="form-input" min="1" max="99" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Contract Type</label>
                    <select name="contract_type" class="form-select" required>
                        <option value="crucial">Crucial - Key player</option>
                        <option value="important">Important - Regular starter</option>
                        <option value="rotation" selected>Rotation - Squad player</option>
                        <option value="prospect">Prospect - Young talent</option>
                        <option value="backup">Backup - Reserve player</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Add Player</button>
            </form>
        </div>
    </div>

    <script>
        function showAddPlayerModal() {
            document.getElementById('addPlayerModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('addPlayerModal').classList.remove('active');
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeModal();
            }
        }
    </script>
    <script src="../assets/js/export-feedback.js"></script>
</body>
</html>
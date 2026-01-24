<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) header('Location: club_selection.php');

$db = getDB();

// Fetch Pending Matches
$stmt = $db->prepare("
    SELECT m.*, c.competition_name, c.competition_type
    FROM matches m
    JOIN competitions c ON m.competition_id = c.competition_id
    WHERE m.save_id = ? AND m.result = 'pending'
    ORDER BY m.match_date ASC
");
$stmt->execute([$save['save_id']]);
$pending_matches = $stmt->fetchAll();

$match_id = $_GET['match_id'] ?? ($pending_matches[0]['match_id'] ?? 0);
$selected_match = null;

// Handle Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_lineup') {
    $mid = $_POST['match_id'];
    $starting_map = $_POST['starting'] ?? []; // Array [pos => player_id]
    $bench = $_POST['bench'] ?? [];
    
    $db->beginTransaction();
    
    // Clear old
    $stmt = $db->prepare("DELETE FROM match_lineups WHERE match_id = ?");
    $stmt->execute([$mid]);
    
    // Insert Starting XI (preserving position played)
    $stmt = $db->prepare("INSERT INTO match_lineups (match_id, player_id, lineup_type, position_played) VALUES (?, ?, 'starting', ?)");
    foreach ($starting_map as $pos => $pid) {
        if ($pid) $stmt->execute([$mid, $pid, $pos]);
    }
    
    // Insert Bench
    $stmt = $db->prepare("INSERT INTO match_lineups (match_id, player_id, lineup_type) VALUES (?, ?, 'bench')");
    foreach ($bench as $pid) {
        $stmt->execute([$mid, $pid]);
    }
    
    $db->commit();
    $_SESSION['success'] = "Lineup saved!";
    header("Location: lineup.php?match_id=$mid");
    exit;
}

// -------------------------------------------------------------------------
// HELPER FUNCTION - Enrich Player with Fitness & Trend Data
// -------------------------------------------------------------------------
function enrichPlayerWithStats(&$player) {
    // Fitness Proxy: Low form + High games = Tired
    $player['fitness_level'] = 100;
    if ($player['games_played'] > 5) {
        $player['fitness_level'] -= ($player['games_played'] * 2);
        if ($player['form_rating'] < 6.0) $player['fitness_level'] -= 15;
    }
    $player['fitness_level'] = max(50, min(100, $player['fitness_level']));
    
    // Trend
    $player['trend'] = 'flat';
    if ($player['form_rating'] >= 7.5) $player['trend'] = 'up';
    if ($player['form_rating'] < 6.0) $player['trend'] = 'down';
}

// Fetch Current Lineup & Squad
$current_starting = []; // Map: Position -> PlayerObj
$current_bench = [];
$squad = getSquadPlayers($save['save_id']);

// Enrich squad with fitness & trends
foreach ($squad as &$p) {
    enrichPlayerWithStats($p);
}
unset($p);

if ($match_id) {
    foreach ($pending_matches as $m) if ($m['match_id'] == $match_id) $selected_match = $m;
    
    $stmt = $db->prepare("
        SELECT p.*, ml.lineup_type, ml.position_played
        FROM match_lineups ml
        JOIN players p ON ml.player_id = p.player_id
        WHERE ml.match_id = ?
    ");
    $stmt->execute([$match_id]);
    $lineup_data = $stmt->fetchAll();
    
    foreach ($lineup_data as $p) {
        if ($p['lineup_type'] === 'starting') {
            $pos = $p['position_played'] ?: $p['position']; 
            $current_starting[$pos] = $p;
        } else {
            $current_bench[] = $p;
        }
    }
    
    // Enrich current_starting players with fitness & trend data
    foreach ($current_starting as &$player) {
        enrichPlayerWithStats($player);
    }
    unset($player);
    
    // Enrich current_bench players
    foreach ($current_bench as &$player) {
        enrichPlayerWithStats($player);
    }
    unset($player);
}

// -------------------------------------------------------------------------
// INTELLIGENCE LOGIC
// -------------------------------------------------------------------------

// 1. Scout Report
$scout_advice = [];
if ($selected_match) {
    if ($selected_match['difficulty_rating'] >= 4) {
        $scout_advice[] = "⚠️ <strong>High Alert:</strong> Opponent is elite. Consider a defensive formation.";
    }
    if ($selected_match['competition_type'] === 'Cup' && $selected_match['difficulty_rating'] <= 2) {
        $scout_advice[] = "💡 <strong>Rotation Opportunity:</strong> Good chance to field youth or fringe players.";
    }
    if (isset($selected_match['days_rest']) && $selected_match['days_rest'] <= 3) {
        $scout_advice[] = "🛌 <strong>Fatigue Warning:</strong> Short rest period. Freshen up the starting XI.";
    }
    if (empty($scout_advice)) {
        $scout_advice[] = "📋 Play your best game. No specific threats detected.";
    }
}

// -------------------------------------------------------------------------
// FORMATION LOGIC
// -------------------------------------------------------------------------
$current_formation = $_GET['formation'] ?? '4-3-3';

// Define formation slots dynamically
// 5x5 Grid: Row 1=Att, Row 2=CAM, Row 3=CM/CDM, Row 4=Def, Row 5=GK
switch ($current_formation) {
    case '4-4-2':
        $formation_slots = [
            'LS'  => ['row' => 1, 'col' => 2, 'label' => 'ST'],
            'RS'  => ['row' => 1, 'col' => 4, 'label' => 'ST'],
            'LM'  => ['row' => 2, 'col' => 1, 'label' => 'LM'],
            'LCM' => ['row' => 2, 'col' => 2, 'label' => 'CM'],
            'RCM' => ['row' => 2, 'col' => 4, 'label' => 'CM'],
            'RM'  => ['row' => 2, 'col' => 5, 'label' => 'RM'],
            'LB'  => ['row' => 4, 'col' => 1, 'label' => 'LB'],
            'LCB' => ['row' => 4, 'col' => 2, 'label' => 'CB'],
            'RCB' => ['row' => 4, 'col' => 4, 'label' => 'CB'],
            'RB'  => ['row' => 4, 'col' => 5, 'label' => 'RB'],
            'GK'  => ['row' => 5, 'col' => 3, 'label' => 'GK'],
        ];
        break;
    case '3-5-2':
        $formation_slots = [
            'LS'  => ['row' => 1, 'col' => 2, 'label' => 'ST'],
            'RS'  => ['row' => 1, 'col' => 4, 'label' => 'ST'],
            'CAM' => ['row' => 2, 'col' => 3, 'label' => 'CAM'],
            'LM'  => ['row' => 2, 'col' => 1, 'label' => 'LM'],
            'LCM' => ['row' => 3, 'col' => 2, 'label' => 'CDM'],
            'RCM' => ['row' => 3, 'col' => 4, 'label' => 'CDM'],
            'RM'  => ['row' => 2, 'col' => 5, 'label' => 'RM'],
            'LCB' => ['row' => 4, 'col' => 2, 'label' => 'CB'],
            'CB'  => ['row' => 4, 'col' => 3, 'label' => 'CB'],
            'RCB' => ['row' => 4, 'col' => 4, 'label' => 'CB'],
            'GK'  => ['row' => 5, 'col' => 3, 'label' => 'GK'],
        ];
        break;
    case '4-2-3-1':
        $formation_slots = [
            'ST'  => ['row' => 1, 'col' => 3, 'label' => 'ST'],
            'LAM' => ['row' => 2, 'col' => 1, 'label' => 'CAM'],
            'CAM' => ['row' => 2, 'col' => 3, 'label' => 'CAM'],
            'RAM' => ['row' => 2, 'col' => 5, 'label' => 'CAM'],
            'LDM' => ['row' => 3, 'col' => 2, 'label' => 'CDM'],
            'RDM' => ['row' => 3, 'col' => 4, 'label' => 'CDM'],
            'LB'  => ['row' => 4, 'col' => 1, 'label' => 'LB'],
            'LCB' => ['row' => 4, 'col' => 2, 'label' => 'CB'],
            'RCB' => ['row' => 4, 'col' => 4, 'label' => 'CB'],
            'RB'  => ['row' => 4, 'col' => 5, 'label' => 'RB'],
            'GK'  => ['row' => 5, 'col' => 3, 'label' => 'GK'],
        ];
        break;
    case '4-3-3':
    default:
        $formation_slots = [
            'LW'  => ['row' => 1, 'col' => 1, 'label' => 'LW'],
            'ST'  => ['row' => 1, 'col' => 3, 'label' => 'ST'],
            'RW'  => ['row' => 1, 'col' => 5, 'label' => 'RW'],
            'CAM' => ['row' => 2, 'col' => 3, 'label' => 'CAM'],
            'LCM' => ['row' => 3, 'col' => 2, 'label' => 'CM'],
            'RCM' => ['row' => 3, 'col' => 4, 'label' => 'CM'],
            'LB'  => ['row' => 4, 'col' => 1, 'label' => 'LB'],
            'LCB' => ['row' => 4, 'col' => 2, 'label' => 'CB'],
            'RCB' => ['row' => 4, 'col' => 4, 'label' => 'CB'],
            'RB'  => ['row' => 4, 'col' => 5, 'label' => 'RB'],
            'GK'  => ['row' => 5, 'col' => 3, 'label' => 'GK'],
        ];
        break;
}

// Re-map players if formation changed
foreach ($current_starting as $pos => $p) {
    if (!array_key_exists($pos, $formation_slots)) {
        // Position no longer exists in this formation
        // Move to bench for display purposes to avoid losing them
        $current_bench[] = $p;
        unset($current_starting[$pos]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Visual Lineup - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <style>
        :root { --primary: <?= $save['primary_color'] ?>; --secondary: <?= $save['secondary_color'] ?>; }
        
        .editor-container { display: grid; grid-template-columns: 1fr 320px; gap: 20px; height: calc(100vh - 100px); }
        
        /* PITCH STYLES (Based on Pitch View) */
        .pitch-gui {
            background-color: #2c8f49;
            background-image: linear-gradient(to bottom, #1a4f2b 0%, #2c8f49 100%);
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            position: relative;
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            grid-template-rows: repeat(5, 1fr);
            padding: 30px;
            box-shadow: inset 0 0 50px rgba(0,0,0,0.3);
        }
        
        /* Slot Styles */
        .pitch-slot {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            position: relative;
            transition: all 0.2s;
            cursor: pointer;
        }
        .pitch-slot:hover .slot-marker { transform: scale(1.1); border-color: #fff; }
        .pitch-slot.active-slot .slot-marker { box-shadow: 0 0 15px var(--secondary); border-color: var(--secondary); }
        
        .slot-marker {
            width: 45px; height: 45px;
            background: rgba(0,0,0,0.4);
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #ccc; font-weight: 700; font-size: 0.8rem;
            margin-bottom: 5px;
            transition: all 0.2s;
        }
        
        /* Filled State */
        .slot-filled .slot-marker {
            background: var(--primary);
            border-color: var(--secondary);
            color: #fff;
        }
        
        .player-pill {
            background: rgba(15, 23, 42, 0.9);
            padding: 4px 10px; border-radius: 12px;
            font-size: 0.8rem; color: #fff;
            text-align: center; whitespace: nowrap;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        /* SIDEBAR STYLES */
        .squad-panel {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            display: flex; flex-direction: column;
            overflow: hidden;
        }
        
        .player-row {
            padding: 10px; border-bottom: 1px solid var(--glass-border);
            cursor: pointer; display: flex; justify-content: space-between; align-items: center;
        }
        .player-row:hover { background: rgba(255,255,255,0.05); }
        .player-row.recommended { border-left: 3px solid var(--secondary); background: rgba(0,255,133,0.1); }
        
        .pos-badge { font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: rgba(255,255,255,0.2); }
        
        /* Scout Banner */
        .scout-banner {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 20px;
            display: flex; gap: 12px; align-items: center;
            color: #d1fae5;
        }
        
        /* Player Status Icons */
        .status-icon { font-size: 0.8rem; margin-left: 4px; }
        .trend-up { color: #10b981; }
        .trend-down { color: #ef4444; }
        
        .fitness-battery {
            width: 30px; height: 4px;
            background: #333; border-radius: 2px;
            margin-top: 4px; overflow: hidden;
        }
        .fitness-level { height: 100%; border-radius: 2px; }
        .fit-high { background: #10b981; }
        .fit-med { background: #f59e0b; }
        .fit-low { background: #ef4444; }
    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="page-header flex-between">
                <div>
                    <h1 class="page-title">Match Lineup</h1>
                    <div style="display:flex; gap:10px;">
                        <select class="form-select" style="width: 250px;" onchange="window.location.href='?match_id='+this.value+'&formation=<?= $current_formation ?>'">
                            <?php foreach ($pending_matches as $m): ?>
                                <option value="<?= $m['match_id'] ?>" <?= $match_id == $m['match_id'] ? 'selected' : '' ?>>
                                    vs <?= $m['opponent'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select class="form-select" style="width: 150px;" onchange="window.location.href='?match_id=<?= $match_id ?>&formation='+this.value">
                            <option value="4-3-3" <?= $current_formation == '4-3-3' ? 'selected' : '' ?>>4-3-3 Attack</option>
                            <option value="4-4-2" <?= $current_formation == '4-4-2' ? 'selected' : '' ?>>4-4-2 Flat</option>
                            <option value="4-2-3-1" <?= $current_formation == '4-2-3-1' ? 'selected' : '' ?>>4-2-3-1 Wide</option>
                            <option value="3-5-2" <?= $current_formation == '3-5-2' ? 'selected' : '' ?>>3-5-2</option>
                        </select>
                    </div>
                </div>
                <div>
                    <button onclick="autoPickLineup()" class="btn btn-info" style="margin-right: 10px;">⚡ Auto Pick</button>
                    <button onclick="clearLineup()" class="btn btn-danger" style="margin-right: 10px;">✕ Clear</button>
                    <button onclick="document.getElementById('lineupForm').submit()" class="btn btn-primary">Save Lineup</button>
                </div>
            </div>

            <form id="lineupForm" method="POST">
                <input type="hidden" name="action" value="save_lineup">
                <input type="hidden" name="match_id" value="<?= $match_id ?>">
                
                <div class="editor-container">
                    <?php if (!empty($scout_advice)): ?>
                        <div class="scout-banner" style="grid-column: 1 / -1;">
                            <div style="font-size: 1.5rem;">🕵️‍♂️</div>
                            <div>
                                <strong style="display:block; margin-bottom:4px; color:#fff;">Scout's Advice</strong>
                                <?php foreach ($scout_advice as $tip): ?>
                                    <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 2px;"><?= $tip ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- PITCH -->
                    <div class="pitch-gui">
                        <?php foreach ($formation_slots as $slotKey => $coords): 
                            $assigned = $current_starting[$slotKey] ?? null;
                        ?>
                            <div class="pitch-slot <?= $assigned ? 'slot-filled' : '' ?>" 
                                 style="grid-row: <?= $coords['row'] ?>; grid-column: <?= $coords['col'] ?>;"
                                 id="slot_<?= $slotKey ?>"
                                 data-label="<?= $coords['label'] ?>"
                                 onclick="openSelector('<?= $slotKey ?>')">
                                
                                <input type="hidden" name="starting[<?= $slotKey ?>]" id="input_<?= $slotKey ?>" value="<?= $assigned['player_id'] ?? '' ?>">
                                
                                <div class="slot-marker" id="marker_<?= $slotKey ?>">
                                    <?= $assigned ? $assigned['overall_rating'] : $coords['label'] ?>
                                </div>
                                <div class="player-pill" id="pill_<?= $slotKey ?>">
                                    <?= $assigned ? $assigned['player_name'] : 'Empty' ?>
                                    <?php if ($assigned): 
                                        $trend_icon = $assigned['trend'] === 'up' ? '↗' : ($assigned['trend'] === 'down' ? '↘' : '');
                                        $trend_class = $assigned['trend'] === 'up' ? 'trend-up' : ($assigned['trend'] === 'down' ? 'trend-down' : '');
                                        $fit_class = $assigned['fitness_level'] > 85 ? 'fit-high' : ($assigned['fitness_level'] > 70 ? 'fit-med' : 'fit-low');
                                    ?>
                                        <span class="status-icon <?= $trend_class ?>"><?= $trend_icon ?></span>
                                        <div class="fitness-battery">
                                            <div class="fitness-level <?= $fit_class ?>" style="width: <?= $assigned['fitness_level'] ?>%;"></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- SELECTOR PANEL -->
                    <div class="squad-panel">
                        <div style="padding: 15px; border-bottom: 1px solid var(--glass-border);">
                            <h3 id="selectorTitle">Select Player</h3>
                            <input type="text" id="searchBox" class="form-input" placeholder="Search..." onkeyup="filterPlayers()" style="margin-top: 10px;">
                        </div>
                        <div id="playerList" style="overflow-y: auto; flex: 1;">
                            <!-- Populated via JS -->
                        </div>
                        
                        <div style="padding: 15px; border-top: 1px solid var(--glass-border);">
                            <h4>Bench</h4>
                            <div id="benchContainer">
                                <?php foreach ($current_bench as $bp): ?>
                                    <div class="player-row bench-item">
                                        <input type="hidden" name="bench[]" value="<?= $bp['player_id'] ?>">
                                        <span><?= $bp['player_name'] ?></span>
                                        <span class="text-danger" style="cursor: pointer;" onclick="this.parentElement.remove()">×</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script>
        const squad = <?= json_encode($squad) ?>;
        let currentSlot = null;

        // Position Compatibility Map
        const compatibility = {
            'GK': ['GK'],
            'LB': ['LB', 'LWB', 'RB'],
            'RB': ['RB', 'RWB', 'LB'],
            'LCB': ['CB', 'CDM'], 'RCB': ['CB', 'CDM'], 'CB': ['CB', 'CDM'],
            'LCM': ['CM', 'CDM', 'CAM'], 'RCM': ['CM', 'CDM', 'CAM'],
            'LDM': ['CDM', 'CM'], 'RDM': ['CDM', 'CM'],
            'CAM': ['CAM', 'CM', 'CF', 'ST'],
            'LAM': ['CAM', 'LW', 'LM'], 'RAM': ['CAM', 'RW', 'RM'],
            'LW': ['LW', 'LM', 'RW', 'CAM'],
            'RW': ['RW', 'RM', 'LW', 'CAM'],
            'LM': ['LM', 'LW', 'LB'], 'RM': ['RM', 'RW', 'RB'],
            'ST': ['ST', 'CF', 'LW', 'RW'],
            'LS': ['ST', 'CF'], 'RS': ['ST', 'CF']
        };

        function openSelector(slotKey) {
            currentSlot = slotKey;
            document.getElementById('selectorTitle').textContent = 'Select for ' + slotKey;
            renderPlayerList(slotKey);
            
            // Highlight active slot
            document.querySelectorAll('.pitch-slot').forEach(el => el.classList.remove('active-slot'));
            document.querySelector(`#input_${slotKey}`).parentElement.classList.add('active-slot');
        }

        function renderPlayerList(targetPos) {
            const list = document.getElementById('playerList');
            list.innerHTML = '';
            
            // Filter players not already in starting XI
            const usedIds = Array.from(document.querySelectorAll('input[name^="starting"]')).map(i => i.value).filter(v => v);
            
            const available = squad.filter(p => !usedIds.includes(p.player_id.toString()) || document.getElementById('input_'+targetPos).value == p.player_id);
            
            // Sort: Recommended first
            const validPos = compatibility[targetPos] || [];
            
            available.sort((a, b) => {
                const aFit = validPos.includes(a.position) ? 1 : 0;
                const bFit = validPos.includes(b.position) ? 1 : 0;
                // Prioritize Fit > Form Rating > Overall Rating
                if (bFit !== aFit) return bFit - aFit;
                const formDiff = parseFloat(b.form_rating || 0) - parseFloat(a.form_rating || 0);
                if (Math.abs(formDiff) > 0.1) return formDiff;
                return b.overall_rating - a.overall_rating;
            });

            available.forEach(p => {
                const isRec = validPos.includes(p.position);
                const trendIcon = p.trend === 'up' ? '↗' : (p.trend === 'down' ? '↘' : '');
                const trendClass = p.trend === 'up' ? 'trend-up' : (p.trend === 'down' ? 'trend-down' : '');
                const fitClass = p.fitness_level > 85 ? 'fit-high' : (p.fitness_level > 70 ? 'fit-med' : 'fit-low');

                const div = document.createElement('div');
                div.className = `player-row ${isRec ? 'recommended' : ''}`;
                div.innerHTML = `
                    <div style="width:100%; display: flex; justify-content: space-between; align-items: center;">
                        <div style="flex: 1;">
                            <div class="flex-between">
                                <span style="font-weight: 600;">${p.player_name} <span class="${trendClass}">${trendIcon}</span></span>
                                ${isRec ? '<span style="color:var(--secondary); font-size: 0.8rem;">★ Rec</span>' : ''}
                            </div>
                            <div style="font-size: 0.8rem; color: #aaa; display:flex; justify-content:space-between; margin-top:4px;">
                                <span>${p.position} • OVR ${p.overall_rating}</span>
                                <div title="Fitness: ${p.fitness_level}%" style="width: 40px; height: 4px; background: #333; border-radius: 2px; margin-top:6px;">
                                    <div style="width: ${p.fitness_level}%; height: 100%; background: ${p.fitness_level > 85 ? '#10b981' : (p.fitness_level > 70 ? '#f59e0b' : '#ef4444')}; border-radius: 2px;"></div>
                                </div>
                            </div>
                        </div>
                        <button type="button" onclick="event.stopPropagation(); addToBench(squad.find(pl => pl.player_id == ${p.player_id}))" 
                                style="margin-left: 10px; padding: 4px 8px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; color: #fff; cursor: pointer; font-size: 0.75rem;">
                            + Bench
                        </button>
                    </div>
                `;
                div.onclick = () => assignPlayer(p);
                list.appendChild(div);
            });
        }

        function assignPlayer(player) {
            if (!currentSlot) return;
            
            // Update UI
            document.getElementById(`input_${currentSlot}`).value = player.player_id;
            document.getElementById(`marker_${currentSlot}`).textContent = player.overall_rating;
            
            // Build Pill HTML
            const trendIcon = player.trend === 'up' ? '↗' : (player.trend === 'down' ? '↘' : '');
            const trendClass = player.trend === 'up' ? 'trend-up' : (player.trend === 'down' ? 'trend-down' : '');
            const fitClass = player.fitness_level > 85 ? 'fit-high' : (player.fitness_level > 70 ? 'fit-med' : 'fit-low');
            
            document.getElementById(`pill_${currentSlot}`).innerHTML = `
                ${player.player_name}
                <span class="status-icon ${trendClass}">${trendIcon}</span>
                <div class="fitness-battery">
                    <div class="fitness-level ${fitClass}" style="width: ${player.fitness_level}%;"></div>
                </div>
            `;
            document.getElementById(`pill_${currentSlot}`).parentElement.classList.add('slot-filled');
            
            // Refresh list
            renderPlayerList(currentSlot);
        }

        function addToBench(player) {
            // Check if already on bench
            const benchInputs = Array.from(document.querySelectorAll('input[name="bench[]"]'));
            if (benchInputs.some(input => input.value == player.player_id)) {
                alert('Player already on bench!');
                return;
            }
            
            // Check if in starting XI
            const startingInputs = Array.from(document.querySelectorAll('input[name^="starting"]'));
            if (startingInputs.some(input => input.value == player.player_id)) {
                alert('Player is in starting XI!');
                return;
            }
            
            // Add to bench
            const benchContainer = document.getElementById('benchContainer');
            const div = document.createElement('div');
            div.className = 'player-row bench-item';
            div.innerHTML = `
                <input type="hidden" name="bench[]" value="${player.player_id}">
                <span>${player.player_name} (${player.position})</span>
                <span class="text-danger" style="cursor: pointer;" onclick="this.parentElement.remove()">×</span>
            `;
            benchContainer.appendChild(div);
        }

        function clearLineup() {
            if(!confirm('Clear entire lineup?')) return;
            
            // Reset all inputs
            document.querySelectorAll('input[name^="starting"]').forEach(input => input.value = '');
            
            // Reset visuals
            document.querySelectorAll('.pitch-slot').forEach(slot => {
                slot.classList.remove('slot-filled');
                const label = slot.getAttribute('data-label'); 
                slot.querySelector('.slot-marker').textContent = label;
                slot.querySelector('.player-pill').textContent = 'Empty';
            });
            
            // Refresh list
            renderPlayerList(currentSlot || 'ST');
        }

        function autoPickLineup() {
            // Iterate through all slots
            const slots = document.querySelectorAll('.pitch-slot');
            let assignedCount = 0;
            
            slots.forEach(slot => {
                const input = slot.querySelector('input');
                if (input.value) return; // Already filled
                
                const slotKey = input.name.match(/\[(.*?)\]/)[1];
                
                // Find best player
                const validPos = compatibility[slotKey] || [];
                const usedIds = Array.from(document.querySelectorAll('input[name^="starting"]')).map(i => i.value).filter(v => v);
                
                const bestPlayer = squad.find(p => 
                    !usedIds.includes(p.player_id.toString()) && 
                    validPos.includes(p.position) &&
                    p.fitness_level > 60 // Simple fitness check
                );
                
                if (bestPlayer) {
                    currentSlot = slotKey; // Hack to reuse assignPlayer context
                    assignPlayer(bestPlayer);
                    assignedCount++;
                }
            });
            
            if (assignedCount === 0) alert("No suitable players found to auto-fill!");
        }

        function filterPlayers() {
            const query = document.getElementById('searchBox').value.toLowerCase();
            const rows = document.querySelectorAll('#playerList .player-row');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        }

        // Initialize
        if (!<?= json_encode($match_id) ?>) alert("No matches pending!");
    </script>
</body>
</html>
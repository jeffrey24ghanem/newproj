<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

$db = getDB();

/**
 * FETCH MATCH DATA
 */
$match_id = $_GET['match_id'] ?? null;
if ($match_id) {
    $stmt = $db->prepare("SELECT m.*, c.competition_name FROM matches m JOIN competitions c ON m.competition_id = c.competition_id WHERE m.match_id = ? AND m.save_id = ?");
    $stmt->execute([$match_id, $save['save_id']]);
} else {
    $stmt = $db->prepare("SELECT m.*, c.competition_name FROM matches m JOIN competitions c ON m.competition_id = c.competition_id WHERE m.save_id = ? ORDER BY m.match_date DESC LIMIT 1");
    $stmt->execute([$save['save_id']]);
}
$match = $stmt->fetch();

// Fetch all matches for the history selector
$stmt = $db->prepare("SELECT m.match_id, m.opponent, m.match_date, c.competition_name FROM matches m JOIN competitions c ON m.competition_id = c.competition_id WHERE m.save_id = ? ORDER BY m.match_date DESC");
$stmt->execute([$save['save_id']]);
$match_history = $stmt->fetchAll();

if (!$match) {
    echo "No matches found."; exit;
}

/**
 * FORMATION SELECTION
 */
$current_formation = $_GET['formation'] ?? '4-3-3';

/**
 * FETCH LINEUP DATA
 */
$stmt = $db->prepare("
    SELECT p.*, ml.lineup_type, ml.position_played
    FROM match_lineups ml
    JOIN players p ON ml.player_id = p.player_id
    WHERE ml.match_id = ?
");
$stmt->execute([$match['match_id']]);
$all_players = $stmt->fetchAll();

$starting_xi = array_filter($all_players, fn($p) => $p['lineup_type'] === 'starting');
$bench = array_filter($all_players, fn($p) => $p['lineup_type'] === 'bench');

/**
 * FETCH HISTORY FOR FORM
 */
$stmt = $db->prepare("SELECT pp.player_id, pp.match_rating FROM player_performances pp JOIN matches m ON pp.match_id = m.match_id WHERE m.save_id = ? AND m.match_date < ? ORDER BY m.match_date DESC");
$stmt->execute([$save['save_id'], $match['match_date']]);
$perf_history = $stmt->fetchAll();

$recent_ratings = [];
foreach ($perf_history as $ph) {
    $recent_ratings[$ph['player_id']][] = $ph['match_rating'];
}

/**
 * PERFORMANCE ENHANCEMENT
 */
foreach ($starting_xi as &$p) {
    $p['fitness'] = max(60, 100 - ($p['games_played'] % 10) * 3);
    $ratings = $recent_ratings[$p['player_id']] ?? [];
    $p['streak'] = 'neutral';
    if (count($ratings) >= 3) {
        $avg = array_sum(array_slice($ratings, 0, 3)) / 3;
        if ($avg >= 7.5) $p['streak'] = 'hot';
        elseif ($avg <= 6.2) $p['streak'] = 'cold';
    }
}
unset($p);

foreach ($bench as &$p) {
    $p['impact'] = round(($p['goals'] * 15 + $p['assists'] * 10 + $p['form_rating'] * 5) / max(1, $p['games_played']));
    $p['impact'] = min(100, max(20, $p['impact']));
}
unset($p);

$confidence = 65; // Default
if (count($starting_xi) > 0) {
    $avg_form = array_sum(array_column($starting_xi, 'form_rating')) / count($starting_xi);
    $confidence = round(($avg_form * 10));
    if ($match['home_away'] === 'home') $confidence = min(100, $confidence + 5);
}

/**
 * FORMATION COORDINATES (Relative to Pitch Container %)
 */
function getFormationMap($formation) {
    $maps = [
        '4-3-3' => [
            'GK' => [88, 50], 'LB' => [68, 15], 'LCB' => [72, 38], 'RCB' => [72, 62], 'RB' => [68, 85],
            'CDM' => [52, 50], 'LCM' => [38, 30], 'RCM' => [38, 70], 'LW' => [15, 18], 'ST' => [10, 50], 'RW' => [15, 82]
        ],
        '4-4-2' => [
            'GK' => [88, 50], 'LB' => [70, 15], 'LCB' => [72, 38], 'RCB' => [72, 62], 'RB' => [70, 85],
            'LM' => [40, 15], 'LCM' => [42, 38], 'RCM' => [42, 62], 'RM' => [40, 85], 'LS' => [12, 38], 'RS' => [12, 62]
        ],
        '4-2-3-1' => [
            'GK' => [88, 50], 'LB' => [68, 15], 'LCB' => [72, 38], 'RCB' => [72, 62], 'RB' => [68, 85],
            'LDM' => [55, 38], 'RDM' => [55, 62], 'LAM' => [25, 20], 'CAM' => [22, 50], 'RAM' => [25, 80], 'ST' => [10, 50]
        ],
        '3-5-2' => [
            'GK' => [88, 50], 'LCB' => [72, 25], 'CB' => [74, 50], 'RCB' => [72, 75],
            'LWB' => [50, 12], 'LDM' => [52, 35], 'CDM' => [55, 50], 'RDM' => [52, 65], 'RWB' => [50, 88],
            'LS' => [15, 38], 'RS' => [15, 62]
        ]
    ];
    return $maps[$formation] ?? $maps['4-3-3'];
}

$formation_coords = getFormationMap($current_formation);
// Assign positions to players if they don't have position_played matching the map
$mapped_players = [];
$available_slots = array_keys($formation_coords);
$player_pool = $starting_xi;

foreach ($available_slots as $slot) {
    foreach ($player_pool as $idx => $p) {
        if (($p['position_played'] ?? $p['position']) === $slot) {
            $mapped_players[$slot] = $p;
            unset($player_pool[$idx]);
            break;
        }
    }
}
// Fallback: assign remaining players to remaining slots
foreach ($available_slots as $slot) {
    if (!isset($mapped_players[$slot]) && count($player_pool) > 0) {
        $mapped_players[$slot] = array_shift($player_pool);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pitch Mastery - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #000; overflow: hidden; height: 100vh; font-family: 'Outfit', sans-serif; }
        
        /* 3-Column Layout Overrides */
        .dashboard { display: flex; height: 100vh; }
        .sidebar { width: 280px; flex-shrink: 0; position: relative !important; height: 100vh !important; }
        
        .master-container {
            flex: 1;
            display: flex;
            height: 100vh;
            background: radial-gradient(circle at 50% -20%, #1e1e2d 0%, #000 100%);
            padding: 24px;
            gap: 24px;
        }

        .pitch-view-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .tactical-sidebar {
            width: 380px;
            background: rgba(15, 15, 25, 0.7);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
            display: flex;
            flex-direction: column;
            padding: 24px;
            gap: 24px;
            overflow-y: auto;
        }

        /* HEADER */
        .view-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255,255,255,0.03);
            padding: 16px 24px;
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .match-info h1 { font-size: 1.5rem; margin: 0; font-weight: 800; }
        .match-info p { font-size: 0.85rem; color: #94a3b8; margin: 4px 0 0 0; }

        /* PITCH */
        .pitch-container {
            flex: 1;
            background: #0a110a;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0,0,0,0.6);
            border: 1px solid rgba(255,255,255,0.05);
        }

        .field {
            position: absolute;
            inset: 30px;
            background: #1a472a;
            background-image: 
                repeating-linear-gradient(to right, transparent 0, transparent 48px, rgba(255,255,255,0.02) 48px, rgba(255,255,255,0.02) 96px),
                linear-gradient(to bottom, #2d5a27, #1a3a20);
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 4px;
        }

        /* Tactical Lines */
        .center-circle { position: absolute; top:50%; left:50%; transform:translate(-50%, -50%); width:150px; height:150px; border:2px solid rgba(255,255,255,0.3); border-radius:50%; }
        .half-way { position: absolute; top:50%; width:100%; height:2px; background:rgba(255,255,255,0.3); }
        .pen-box-top { position: absolute; top:0; left:50%; transform:translateX(-50%); width:44%; height:18%; border:2px solid rgba(255,255,255,0.3); border-top:none; }
        .pen-box-bottom { position: absolute; bottom:0; left:50%; transform:translateX(-50%); width:44%; height:18%; border:2px solid rgba(255,255,255,0.3); border-bottom:none; }

        /* PLAYER NODES */
        .p-node {
            position: absolute;
            transform: translate(-50%, -50%);
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            z-index: 10;
        }
        .p-node:hover { z-index: 50; transform: translate(-50%, -50%) scale(1.15); }

        .p-dot {
            width: 46px; height: 46px;
            background: var(--primary);
            border: 3px solid #fff;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.1rem; color: #fff;
            box-shadow: 0 10px 20px rgba(0,0,0,0.4);
            position: relative;
        }

        .p-ring {
            position: absolute; inset: -5px;
            border: 3px solid transparent;
            border-radius: 50%;
        }

        .p-badge {
            position: absolute; top: -10px; right: -10px;
            font-size: 1.4rem; filter: drop-shadow(0 4px 4px rgba(0,0,0,0.5));
            animation: pulse 2s infinite;
        }

        .p-name-tag {
            background: rgba(0,0,0,0.85);
            backdrop-filter: blur(8px);
            padding: 4px 12px;
            border-radius: 20px;
            margin-top: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid rgba(255,255,255,0.1);
            white-space: nowrap;
            display: flex; flex-direction: column; align-items: center;
        }
        .p-pos-tag { font-size: 0.65rem; color: var(--secondary); text-transform: uppercase; font-weight: 800; margin-top: 2px; }

        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.2); } }

        /* SIDEBAR COMPONENTS */
        .conf-card {
            background: rgba(0,0,0,0.3);
            border-radius: 20px;
            padding: 24px;
            border: 1px solid rgba(255,255,255,0.05);
            text-align: center;
        }
        .conf-score { font-size: 3rem; font-weight: 900; line-height: 1; margin: 10px 0; color: var(--secondary); }
        .conf-graph { height: 8px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow: hidden; margin: 15px 0; }
        .conf-fill { height: 100%; transition: width 1.5s ease-out; }

        .form-select-tactical {
            background: #111;
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 600;
            outline: none;
        }

        .insight-box {
            background: rgba(255,255,255,0.05);
            padding: 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            line-height: 1.5;
            border-left: 4px solid var(--secondary);
        }

        .hidden { display: none; }
        
        #detailPannel {
            animation: slideUp 0.3s ease-out;
        }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .bench-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 16px; background: rgba(0,0,0,0.2);
            border-radius: 12px; border: 1px solid rgba(255,255,255,0.05);
        }
    </style>
</head>
<body>

<div class="dashboard">
    <?php include '../includes/navbar.php'; ?>

    <div class="master-container">
        <!-- Center Pitch Section -->
        <div class="pitch-view-section">
            <header class="view-header">
                <div class="match-info">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <h1><?= htmlspecialchars($save['club_name']) ?> vs <?= htmlspecialchars($match['opponent']) ?></h1>
                        <select class="form-select-tactical" style="font-size: 0.75rem; border-color: var(--secondary); background: rgba(0,255,157,0.05);" onchange="window.location.href='?match_id='+this.value">
                            <?php foreach ($match_history as $mh): ?>
                                <option value="<?= $mh['match_id'] ?>" <?= $mh['match_id'] == $match['match_id'] ? 'selected' : '' ?>>
                                    <?= date('M d', strtotime($mh['match_date'])) ?> - vs <?= htmlspecialchars($mh['opponent']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p><?= htmlspecialchars($match['competition_name']) ?> • <?= date('M d, Y', strtotime($match['match_date'])) ?> • <?= htmlspecialchars(ucfirst($match['home_away'])) ?></p>
                </div>
                <div>
                    <label style="font-size: 0.75rem; color:#94a3b8; margin-right: 10px; font-weight: 600;">TACTICAL VIEW:</label>
                    <select class="form-select-tactical" onchange="window.location.href='?match_id=<?= $match['match_id'] ?>&formation='+this.value">
                        <option value="4-3-3" <?= $current_formation == '4-3-3' ? 'selected' : '' ?>>4-3-3 Attack</option>
                        <option value="4-4-2" <?= $current_formation == '4-4-2' ? 'selected' : '' ?>>4-4-2 Classic</option>
                        <option value="4-2-3-1" <?= $current_formation == '4-2-3-1' ? 'selected' : '' ?>>4-2-3-1 Wide</option>
                        <option value="3-5-2" <?= $current_formation == '3-5-2' ? 'selected' : '' ?>>3-5-2 Defensive</option>
                    </select>
                </div>
            </header>

            <div class="pitch-container">
                <div class="field">
                    <div class="half-way"></div>
                    <div class="center-circle"></div>
                    <div class="pen-box-top"></div>
                    <div class="pen-box-bottom"></div>
                    
                    <!-- Players -->
                    <?php foreach ($mapped_players as $slot => $p): 
                        $coords = $formation_coords[$slot];
                        $fit_c = $p['fitness'] >= 85 ? '#10b981' : ($p['fitness'] >= 70 ? '#f59e0b' : '#ef4444');
                    ?>
                        <div class="p-node" style="top: <?= $coords[0] ?>%; left: <?= $coords[1] ?>%;" onclick='setDetail(<?= json_encode($p) ?>)'>
                            <div class="p-dot">
                                <div class="p-ring" style="border-color: <?= $fit_c ?>"></div>
                                <?php if ($p['streak'] === 'hot'): ?><div class="p-badge">🔥</div><?php endif; ?>
                                <?php if ($p['streak'] === 'cold'): ?><div class="p-badge">❄️</div><?php endif; ?>
                                <?= $p['overall_rating'] ?>
                            </div>
                            <div class="p-name-tag">
                                <?= explode(' ', $p['player_name'])[1] ?? $p['player_name'] ?>
                                <span class="p-pos-tag"><?= $slot ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="position: absolute; bottom: 40px; right: 40px; background: #fff; color: #000; padding: 6px 14px; border-radius: 4px; font-weight: 900; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px;">
                    <?= $match['home_away'] === 'home' ? 'Home' : 'Away' ?> View
                </div>
            </div>
        </div>

        <!-- Right Tactical Pannel -->
        <aside class="tactical-sidebar">
            <section class="conf-card">
                <h3 style="font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; color:#94a3b8;">Win Probability</h3>
                <div class="conf-score"><?= $confidence ?>%</div>
                <div class="conf-graph">
                    <div class="conf-fill" style="width: <?= $confidence ?>%; background: <?= $confidence > 75 ? 'var(--secondary)' : ($confidence > 50 ? '#f59e0b' : '#ef4444') ?>"></div>
                </div>
                <p style="font-size: 0.85rem; font-weight: 600;"><?= $confidence > 75 ? 'Tactical Dominance' : 'Strategy Required' ?></p>
            </section>

            <section>
                <h3 style="font-size: 1rem; margin-bottom: 20px;">Manager's Briefing</h3>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div class="insight-box">
                        <strong>Formation Note:</strong> Playing <strong><?= $current_formation ?></strong> provides balanced width. Use your wingers to stretch the defense.
                    </div>
                    <?php if ($confidence < 60): ?>
                        <div class="insight-box" style="border-bottom: 4px solid #ef4444;">
                            ⚠️ <strong>Low Confidence:</strong> Ensure you have impact subs ready. The squad looks slightly underpowered for this clash.
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Dynamic Detail Block -->
            <section id="detailPannel" class="hidden">
                <h3 style="font-size: 1rem; margin-bottom: 20px;">Player Intelligence</h3>
                <div style="background: rgba(255,255,255,0.03); border-radius: 16px; padding: 20px; border: 1px solid rgba(255,255,255,0.08);">
                    <div id="dName" style="font-size: 1.4rem; font-weight: 800;"></div>
                    <div id="dRole" style="color:var(--secondary); font-size: 0.8rem; text-transform: uppercase; font-weight: 700; margin-bottom: 20px;"></div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; text-align: center;">
                        <div>
                            <div style="color:#94a3b8; font-size: 0.7rem;">GOALS</div>
                            <div id="dGoals" style="font-size: 1.2rem; font-weight: 800;"></div>
                        </div>
                        <div>
                            <div style="color:#94a3b8; font-size: 0.7rem;">ASSISTS</div>
                            <div id="dAssists" style="font-size: 1.2rem; font-weight: 800;"></div>
                        </div>
                        <div>
                            <div style="color:#94a3b8; font-size: 0.7rem;">FORM</div>
                            <div id="dForm" style="font-size: 1.2rem; font-weight: 800;"></div>
                        </div>
                        <div>
                            <div style="color:#94a3b8; font-size: 0.7rem;">FITNESS</div>
                            <div id="dFit" style="font-size: 1.2rem; font-weight: 800; color:var(--secondary);"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section>
                <h3 style="font-size: 1rem; margin-bottom: 20px;">Bench Strength</h3>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php 
                    usort($bench, fn($a, $b) => $b['impact'] <=> $a['impact']);
                    foreach (array_slice($bench, 0, 4) as $bp): ?>
                        <div class="bench-row">
                            <span style="font-weight: 600; font-size: 0.9rem;"><?= $bp['player_name'] ?></span>
                            <span style="font-size: 0.8rem; color:#10b981; font-weight: 800;">⚡ <?= $bp['impact'] ?> pt</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
    </div>
</div>

<script>
    function setDetail(p) {
        document.getElementById('detailPannel').classList.remove('hidden');
        document.getElementById('dName').textContent = p.player_name;
        document.getElementById('dRole').textContent = p.position + ' | ' + p.overall_rating + ' OVR';
        document.getElementById('dGoals').textContent = p.goals;
        document.getElementById('dAssists').textContent = p.assists;
        document.getElementById('dForm').textContent = p.form_rating;
        document.getElementById('dFit').textContent = p.fitness + '%';
        
        // Scroll sidebar slightly to show detail
        document.querySelector('.tactical-sidebar').scrollTo({ top: 300, behavior: 'smooth' });
    }
</script>

</body>
</html>

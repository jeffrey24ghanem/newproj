<?php
require_once '../includes/functions.php';
requireLogin();

$save = getActiveSave();
if (!$save) {
    header('Location: club_selection.php');
    exit;
}

// Get the specific match we are preparing for (Next pending match)
$match = getNextMatch($save['save_id']);
$match_id = $match['match_id'] ?? null;

// Get Squad
$squad = getSquadPlayers($save['save_id']);
$primary_color = $save['primary_color'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>War Room - <?= htmlspecialchars($save['club_name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .war-room-container {
            display: grid;
            grid-template-columns: 350px 1fr 300px;
            gap: 24px;
            height: calc(100vh - 140px);
        }

        /* Squad Sidebar */
        .squad-sidebar {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 20px;
            overflow-y: auto;
            backdrop-filter: blur(20px);
        }

        .player-card-mini {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 8px;
            cursor: grab;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s ease;
        }

        .player-card-mini:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(4px);
        }

        .player-card-mini.dragging {
            opacity: 0.5;
            cursor: grabbing;
        }

        .pos-badge {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 800;
            background: rgba(0, 0, 0, 0.3);
            color: var(--text-muted);
        }

        /* Pitch Area */
        .pitch-container {
            position: relative;
            background: 
                linear-gradient(rgba(0,0,0,0.2), rgba(0,0,0,0.2)),
                repeating-linear-gradient(
                    90deg,
                    #2d6a4f 0,
                    #2d6a4f 10%,
                    #1b4332 10%,
                    #1b4332 20%
                );
            border-radius: 20px;
            border: 2px solid rgba(255,255,255,0.2);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        /* Pitch Lines */
        .pitch-lines {
            position: absolute;
            top: 20px; bottom: 20px; left: 20px; right: 20px;
            border: 2px solid rgba(255,255,255,0.4);
        }
        
        .pitch-lines::before { /* Center Line */
            content: '';
            position: absolute;
            top: 0; bottom: 0; left: 50%;
            width: 2px;
            background: rgba(255,255,255,0.4);
            transform: translateX(-50%);
        }
        
        .pitch-lines::after { /* Center Circle */
            content: '';
            position: absolute;
            top: 50%; left: 50%;
            width: 120px; height: 120px;
            border: 2px solid rgba(255,255,255,0.4);
            border-radius: 50%;
            transform: translate(-50%, -50%);
        }

        /* Draggable Token on Pitch */
        .pitch-token {
            position: absolute;
            width: 60px;
            height: 60px;
            transform: translate(-50%, -50%);
            cursor: grab;
            z-index: 10;
            transition: transform 0.1s;
        }

        .pitch-token:active {
            cursor: grabbing;
            transform: translate(-50%, -50%) scale(1.1);
        }

        .token-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: var(--bg-surface);
            border: 3px solid var(--primary-color);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
            font-size: 0.7rem;
            font-weight: 800;
            color: #fff;
            overflow: hidden;
            position: relative;
        }

        .token-rating {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #000;
            border: 1px solid var(--secondary-color);
            color: var(--secondary-color);
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.6rem;
            font-weight: 900;
            z-index: 2;
        }

        /* Analysis Panel */
        .analysis-panel {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            padding: 24px;
            backdrop-filter: blur(20px);
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .stat-row span:first-child {
            color: var(--text-muted);
            font-size: 0.8rem;
            text-transform: uppercase;
            font-weight: 700;
        }

        .stat-row span:last-child {
            font-weight: 800;
            color: #fff;
        }

        .suggestion-hex {
            width: 100%;
            height: 100px;
            background: rgba(0,0,0,0.3);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 20px;
            font-weight: 600;
            color: var(--text-muted);
            border: 2px dashed rgba(255,255,255,0.1);
        }

        .save-banner {
            position: fixed;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: var(--success);
            color: #000;
            padding: 12px 32px;
            border-radius: 50px;
            font-weight: 800;
            box-shadow: 0 10px 30px rgba(0,255,133,0.3);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            z-index: 1000;
        }
        
        .save-banner.visible {
            transform: translateX(-50%) translateY(0);
        }

    </style>
</head>
<body>
    <div class="dashboard">
        <?php include '../includes/navbar.php'; ?>

        <main class="main-content">
            <div class="content-inner">
                <div class="flex-between mb-4">
                    <div>
                        <h1 class="page-title" style="font-size: 2.5rem;">War Room</h1>
                        <p class="page-subtitle">Tactical deployment for 
                            <strong style="color: #fff;"><?= $match ? htmlspecialchars($match['opponent']) : 'Next Match' ?></strong>
                        </p>
                    </div>
                    <div>
                        <button onclick="saveTactics()" class="btn btn-primary" id="saveBtn">
                            <span>💾 Confirm Deployment</span>
                        </button>
                    </div>
                </div>

                <div class="war-room-container">
                    <!-- 1. Squad Sidebar -->
                    <div class="squad-sidebar">
                        <h3 style="margin-bottom: 20px; font-size: 1rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted);">Available Units</h3>
                        <div id="squadList">
                            <?php foreach ($squad as $player): ?>
                                <div class="player-card-mini" 
                                     draggable="true" 
                                     data-id="<?= $player['player_id'] ?>"
                                     data-name="<?= htmlspecialchars($player['player_name']) ?>"
                                     data-pos="<?= $player['position'] ?>"
                                     data-ovr="<?= $player['overall_rating'] ?>">
                                    <div class="pos-badge"><?= $player['position'] ?></div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($player['player_name']) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                                            OVR: <span style="color: #fff;"><?= $player['overall_rating'] ?></span> | Form: <?= $player['form_rating'] ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 2. The Pitch (Drop Zone) -->
                    <div class="pitch-container" id="pitchArea" style="background: none; border: none; box-shadow: none;">
                        <canvas id="tacticsBoard" style="width: 100%; height: 100%; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);"></canvas>
                    </div>

                    <!-- 3. Analysis Panel -->
                    <div class="analysis-panel">
                        <h3 style="margin-bottom: 20px; font-size: 1rem; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted);">Tactical Data</h3>
                        
                        <div class="stat-row">
                            <span>Formation</span>
                            <span id="formationLabel">Custom</span>
                        </div>
                        <div class="stat-row">
                            <span>Avg Rating</span>
                            <span id="avgRating">0</span>
                        </div>
                        <div class="stat-row">
                            <span>Bench Score</span>
                            <span id="benchScore" style="color: var(--secondary-color);">0</span>
                        </div>

                        <div class="suggestion-hex" id="suggestionBox">
                            <div style="text-align: center;">
                                <div style="font-size: 2rem; margin-bottom: 8px;">🎯</div>
                                <div style="font-size: 0.8rem;">Select a player to view<br>positional suitability</div>
                            </div>
                        </div>

                        <button onclick="clearPitch()" class="btn btn-secondary" style="width: 100%; margin-top: 24px; color: var(--danger); border-color: rgba(239,68,68,0.3);">
                            Reset Board
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <div id="saveBanner" class="save-banner">
            <span style="font-size: 1.2rem; margin-right: 8px;">✅</span> Tactics Secured
        </div>
    </div>

    <?php include '../includes/ticker.php'; ?>
    <script src="../assets/js/tactics-board.js"></script>
    <script src="../assets/js/tactics.js"></script>
</body>
</html>

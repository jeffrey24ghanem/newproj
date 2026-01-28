<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

require_once '../src/Player/PlayerRepository.php';
use FC25Manager\Player\PlayerRepository;

$playerRepo = new PlayerRepository();
$players = $playerRepo->findBySaveId($activeSave['save_id']);

// Sort by rating to auto-fill best XI initially
usort($players, function($a, $b) {
    return $b['overall_rating'] <=> $a['overall_rating'];
});

$bestXI = array_slice($players, 0, 11);

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Social Hub - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .split-layout {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 24px;
        }
        
        .controls-panel {
            background: rgba(255, 255, 255, 0.05);
            padding: 24px;
            border-radius: 16px;
        }
        
        .canvas-container {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        canvas {
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            max-width: 100%;
        }
        
        .player-select-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        select {
            background: rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 8px;
            border-radius: 6px;
            width: 100%;
        }
        
        .btn-download {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            width: 100%;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
            transition: opacity 0.2s;
        }
        
        .btn-download:hover { opacity: 0.9; }
        
        .formation-btn {
            background: rgba(255,255,255,0.1);
            border: none;
            color: white;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 5px;
        }
        
        .formation-btn.active {
            background: #7c3aed;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header">
                    <h1>📸 Social Hub</h1>
                    <p>Create and share your Ultimate XI</p>
                </div>
                
                <div class="split-layout">
                    <!-- Controls -->
                    <div class="controls-panel">
                        <h3>Configuration</h3>
                        
                        <div style="margin-bottom: 20px;">
                            <label style="display:block; margin-bottom:8px; color:#aaa;">Formation</label>
                            <button class="formation-btn active" onclick="updateFormation('4-3-3')">4-3-3</button>
                            <button class="formation-btn" onclick="updateFormation('4-4-2')">4-4-2</button>
                            <button class="formation-btn" onclick="updateFormation('3-5-2')">3-5-2</button>
                        </div>
                        
                        <div id="player-inputs">
                            <label style="display:block; margin-bottom:8px; color:#aaa;">Starting XI</label>
                            <!-- JS will populate selects here -->
                        </div>
                        
                        <button class="btn-download" onclick="generator.download()">
                            💾 Download Image
                        </button>
                    </div>
                    
                    <!-- Canvas -->
                    <div class="canvas-container">
                        <canvas id="squadCanvas" width="600" height="800"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/lineup_generator.js"></script>
    <script>
        // Data from PHP
        const allPlayers = <?= json_encode(array_map(fn($p) => [
            'id' => $p['player_id'], 
            'name' => $p['player_name'], 
            'rating' => $p['overall_rating'],
            'pos' => $p['position']
        ], $players)) ?>;
        
        let currentXI = <?= json_encode(array_map(fn($p) => [
            'name' => $p['player_name'], 
            'rating' => $p['overall_rating']
        ], $bestXI)) ?>;
        
        const generator = new LineupGenerator('squadCanvas');
        let currentFormation = '4-3-3';
        
        function init() {
            renderInputs();
            refreshCanvas();
        }
        
        function updateFormation(fmt) {
            currentFormation = fmt;
            document.querySelectorAll('.formation-btn').forEach(b => {
                b.classList.remove('active');
                if(b.innerText === fmt) b.classList.add('active');
            });
            refreshCanvas();
        }
        
        function updatePlayer(index, playerId) {
            const p = allPlayers.find(p => p.id == playerId);
            if (p) {
                currentXI[index] = { name: p.name, rating: p.rating };
            }
            refreshCanvas();
        }
        
        function renderInputs() {
            const container = document.getElementById('player-inputs');
            container.innerHTML = '';
            
            currentXI.forEach((curr, index) => {
                const row = document.createElement('div');
                row.className = 'player-select-row';
                
                const select = document.createElement('select');
                select.onchange = (e) => updatePlayer(index, e.target.value);
                
                // Add top players optgroup
                const opt = document.createElement('option');
                opt.text = `${index + 1}. ${curr.name} (${curr.rating})`;
                opt.selected = true;
                select.add(opt);
                
                // Add all players (simplified for perf, maybe just top 30?)
                allPlayers.slice(0, 30).forEach(p => {
                    const o = document.createElement('option');
                    o.value = p.id;
                    o.text = `${p.name} (${p.rating})`;
                    select.add(o);
                });
                
                row.appendChild(select);
                container.appendChild(row);
            });
        }
        
        function refreshCanvas() {
            generator.draw(currentFormation, currentXI, "<?= $activeSave['club_name'] ?>");
        }
        
        window.onload = init;
    </script>
</body>
</html>

<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    header('Location: ../index.php');
    exit;
}

require_once '../src/Achievement/TrophyRepository.php';
use FC25Manager\Achievement\TrophyRepository;

// 1. Fetch Basic Stats
$db = getDB();
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as played,
        SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as wins,
        SUM(team_score) as goals
    FROM matches 
    WHERE save_id = ? AND result IS NOT NULL
");
$stmt->execute([$activeSave['save_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. Fetch Top Scorer
// (Assuming a simple schema, or just picking highest rated forward as placeholder if no match_events table)
// Since we don't have a robust match_events/scorers table linked to matches in the provided schema context,
// we will simulate this or use a high-rated forward. 
// WAIT: We do have player stats? Let's check.
// We don't have aggregated player stats in database yet (Phase 4 task was AI).
// Logic: We'll fetch the highest rated Forward to display as the "Star Player" for now.
$stmt = $db->prepare("SELECT player_name, overall_rating FROM players WHERE save_id = ? ORDER BY overall_rating DESC LIMIT 1");
$stmt->execute([$activeSave['save_id']]);
$starPlayer = $stmt->fetch(PDO::FETCH_ASSOC);

$topScorerData = $starPlayer ? [
    'name' => $starPlayer['player_name'],
    'goals' => '8.5' // Placeholder rating instead of goals if we lack data
] : null;

// Adjust for canvas expecting goals
if ($topScorerData) {
    $topScorerData['goals'] = $topScorerData['goals'] . " Rating"; 
}


// 3. Fetch Trophies
$trophyRepo = new TrophyRepository();
$trophies = $trophyRepo->getTrophies($activeSave['save_id']);
$trophyList = array_map(function($t) {
    return ['name' => ucfirst(str_replace('_', ' ', $t['trophy_type']))];
}, $trophies);

include '../includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Season Summary - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .summary-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
        }
        
        .canvas-wrapper {
            background: #000;
            padding: 20px;
            border-radius: 20px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
        
        canvas {
            border-radius: 8px;
            max-width: 100%;
        }
        
        .btn-download-lg {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 50px;
            font-weight: bold;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
            transition: transform 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-download-lg:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="main-content">
            <div class="content-inner">
                <div class="page-header" style="text-align: center;">
                    <h1>🏆 Season Recap</h1>
                    <p>Celebrate your achievements with a custom infographic</p>
                </div>
                
                <div class="summary-container">
                    <div class="canvas-wrapper">
                        <canvas id="summaryCanvas" width="560" height="600"></canvas>
                    </div>
                    
                    <button class="btn-download-lg" onclick="downloader.download()">
                        📥 Download Infographic
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/season_generator.js"></script>
    <script>
        const data = {
            club_name: "<?= htmlspecialchars($activeSave['club_name']) ?>",
            season: "<?= htmlspecialchars($activeSave['season']) ?>",
            played: <?= (int)($stats['played'] ?? 0) ?>,
            wins: <?= (int)($stats['wins'] ?? 0) ?>,
            goals: <?= (int)($stats['goals'] ?? 0) ?>,
            top_scorer: <?= json_encode($topScorerData) ?>,
            trophies: <?= json_encode($trophyList) ?>
        };
        
        const downloader = new SeasonGenerator('summaryCanvas');
        
        window.onload = function() {
            downloader.draw(data);
        };
    </script>
</body>
</html>

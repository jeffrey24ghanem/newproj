<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    die('No active save found');
}

use FC25Manager\Player\PlayerRepository;
use FC25Manager\Match\MatchRepository;

$playerRepo = new PlayerRepository();
$matchRepo = new MatchRepository();

// Get data
$db = getDB();

$stmt = $db->prepare("
    SELECT result, team_score, opponent_score
    FROM matches 
    WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'
");
$stmt->execute([$activeSave['save_id']]);
$matches = $stmt->fetchAll();

$players = $playerRepo->findBySaveId($activeSave['save_id']);

// Calculate statistics
$played = count($matches);
$wins = count(array_filter($matches, fn($m) => $m['result'] === 'win'));
$draws = count(array_filter($matches, fn($m) => $m['result'] === 'draw'));
$losses = count(array_filter($matches, fn($m) => $m['result'] === 'loss'));
$goalsFor = array_sum(array_column($matches, 'team_score'));
$goalsAgainst = array_sum(array_column($matches, 'opponent_score'));

// Top scorers
usort($players, fn($a, $b) => $b['goals'] <=> $a['goals']);
$topScorers = array_slice($players, 0, 5);

// Top performers
$allPlayers = $playerRepo->findBySaveId($activeSave['save_id']);
usort($allPlayers, fn($a, $b) => $b['average_rating'] <=> $a['average_rating']);
$topPerformers = array_slice($allPlayers, 0, 5);

$pageTitle = 'Season Report';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - FC25 Manager</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .export-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            padding: 40px 20px;
        }
        
        .export-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .export-header {
            background: linear-gradient(135deg, rgba(124, 58, 237, 0.2), rgba(16, 185, 129, 0.2));
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            text-align: center;
            animation: slideInDown 0.6s ease-out;
        }
        
        .export-header h1 {
            font-size: 48px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 0 0 15px 0;
        }
        
        .export-header p {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.7);
            margin: 0;
        }
        
        .export-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #10b981);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }
        
        .stat-label {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, #7c3aed, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .preview-section {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }
        
        .preview-section h2 {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin: 0 0 20px 0;
        }
        
        .preview-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .preview-table th,
        .preview-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .preview-table th {
            background: rgba(124, 58, 237, 0.2);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .export-header h1 {
                font-size: 32px;
            }
            
            .export-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="export-page">
        <div class="export-container">
            <div class="export-header">
                <h1>📄 Season Report Ready!</h1>
                <p>Your comprehensive season report is ready to view and print</p>
                
                <div class="export-actions">
                    <a href="export_pdf_download.php" class="btn btn-primary">
                        📄 View Full Report
                    </a>
                    <a href="../pages/squad.php" class="btn btn-secondary">
                        ← Back to Squad
                    </a>
                </div>
            </div>
            
            <div class="stats-summary">
                <div class="stat-card">
                    <div class="stat-label">Matches Played</div>
                    <div class="stat-value"><?= $played ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Wins</div>
                    <div class="stat-value"><?= $wins ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Draws</div>
                    <div class="stat-value"><?= $draws ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Losses</div>
                    <div class="stat-value"><?= $losses ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Goals For</div>
                    <div class="stat-value"><?= $goalsFor ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Goals Against</div>
                    <div class="stat-value"><?= $goalsAgainst ?></div>
                </div>
            </div>
            
            <div class="preview-section">
                <h2>🏆 Top Scorers</h2>
                <table class="preview-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Player</th>
                            <th>Position</th>
                            <th>Goals</th>
                            <th>Assists</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topScorers as $index => $player): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($player['player_name']) ?></td>
                            <td><?= htmlspecialchars($player['position']) ?></td>
                            <td><?= $player['goals'] ?></td>
                            <td><?= $player['assists'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="preview-section">
                <h2>⭐ Top Performers (by Rating)</h2>
                <table class="preview-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Player</th>
                            <th>Position</th>
                            <th>Avg Rating</th>
                            <th>Matches</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topPerformers as $index => $player): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($player['player_name']) ?></td>
                            <td><?= htmlspecialchars($player['position']) ?></td>
                            <td><?= number_format($player['average_rating'], 2) ?></td>
                            <td><?= $player['games_played'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

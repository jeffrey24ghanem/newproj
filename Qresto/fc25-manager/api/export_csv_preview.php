<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    die('No active save found');
}

use FC25Manager\Player\PlayerRepository;
use FC25Manager\Match\MatchRepository;

// Initialize repositories
$playerRepo = new PlayerRepository();
$matchRepo = new MatchRepository();

// Get export type
$exportType = $_GET['type'] ?? 'squad';

// Generate filename
$filename = $exportType . '_export_' . date('Y-m-d_His') . '.csv';

// Get data based on type
$data = [];
$headers = [];

switch ($exportType) {
    case 'squad':
        $headers = ['Player Name', 'Position', 'Age', 'Nationality', 'Overall Rating', 'Form Rating', 'Average Rating', 'Bench Score', 'Goals', 'Assists', 'Matches Played', 'Minutes Played', 'Goals/Game', 'Assists/Game', 'Yellow Cards', 'Red Cards', 'Clean Sheets', 'Value ($M)', 'Wage ($K/week)'];
        $players = $playerRepo->findBySaveId($activeSave['save_id']);
        foreach ($players as $player) {
            $gamesPlayed = max($player['games_played'], 1);
            $data[] = [
                $player['player_name'],
                $player['position'],
                $player['age'],
                $player['nationality'] ?? 'N/A',
                $player['overall_rating'],
                number_format($player['form_rating'], 1),
                number_format($player['average_rating'], 1),
                number_format($player['bench_score'], 1),
                $player['goals'],
                $player['assists'],
                $player['games_played'],
                $player['minutes_played'] ?? $player['total_minutes'] ?? 0,
                number_format($player['goals'] / $gamesPlayed, 2),
                number_format($player['assists'] / $gamesPlayed, 2),
                $player['yellow_cards'],
                $player['red_cards'],
                $player['clean_sheets'],
                $player['value'] ?? 0,
                $player['wage'] ?? 0
            ];
        }
        break;
        
    case 'matches':
        $headers = ['Date', 'Competition', 'Opponent', 'Home/Away', 'Result', 'Goals For', 'Goals Against', 'Goal Difference', 'Possession %', 'Shots', 'Shots on Target', 'Pass Accuracy %', 'Tackles', 'Fouls'];
        $matches = $matchRepo->findBySaveId($activeSave['save_id']);
        foreach ($matches as $match) {
            if (empty($match['result'])) continue;
            $goalsFor = $match['team_score'] ?? 0;
            $goalsAgainst = $match['opponent_score'] ?? 0;
            $isHome = isset($match['is_home']) ? ($match['is_home'] ? 'Home' : 'Away') : 'N/A';
            
            $data[] = [
                date('Y-m-d', strtotime($match['match_date'])),
                $match['competition_name'] ?? 'N/A',
                $match['opponent'] ?? 'Unknown',
                $isHome,
                $match['result'],
                $goalsFor,
                $goalsAgainst,
                $goalsFor - $goalsAgainst,
                $match['possession'] ?? 'N/A',
                $match['shots'] ?? 'N/A',
                $match['shots_on_target'] ?? 'N/A',
                $match['pass_accuracy'] ?? 'N/A',
                $match['tackles'] ?? 'N/A',
                $match['fouls'] ?? 'N/A'
            ];
        }
        break;
        
    case 'statistics':
        $db = getDB();
        $stmt = $db->prepare("SELECT result, team_score, opponent_score FROM matches WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'");
        $stmt->execute([$activeSave['save_id']]);
        $matches = $stmt->fetchAll();
        $players = $playerRepo->findBySaveId($activeSave['save_id']);
        
        $played = count($matches);
        $wins = count(array_filter($matches, fn($m) => $m['result'] === 'win'));
        $draws = count(array_filter($matches, fn($m) => $m['result'] === 'draw'));
        $losses = count(array_filter($matches, fn($m) => $m['result'] === 'loss'));
        $goalsFor = array_sum(array_column($matches, 'team_score'));
        $goalsAgainst = array_sum(array_column($matches, 'opponent_score'));
        
        $headers = ['Category', 'Metric', 'Value'];
        $data = [
            ['Match Statistics', 'Matches Played', $played],
            ['Match Statistics', 'Wins', $wins],
            ['Match Statistics', 'Draws', $draws],
            ['Match Statistics', 'Losses', $losses],
            ['Match Statistics', 'Win Rate %', $played > 0 ? round(($wins / $played) * 100, 1) : 0],
            ['Match Statistics', 'Goals For', $goalsFor],
            ['Match Statistics', 'Goals Against', $goalsAgainst],
            ['Match Statistics', 'Goal Difference', $goalsFor - $goalsAgainst],
        ];
        break;
}

$pageTitle = ucfirst($exportType) . ' Export';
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
        
        .export-preview {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }
        
        .export-preview h2 {
            font-size: 24px;
            font-weight: 700;
            color: white;
            margin: 0 0 20px 0;
        }
        
        .preview-table {
            width: 100%;
            border-collapse: collapse;
            overflow-x: auto;
            display: block;
        }
        
        .preview-table table {
            width: 100%;
            min-width: 800px;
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
            letter-spacing: 1px;
        }
        
        .preview-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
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
                <h1>📊 <?= ucfirst($exportType) ?> Export Ready!</h1>
                <p>Your data has been prepared and is ready to download</p>
                
                <div class="export-actions">
                    <a href="export_download.php?type=<?= $exportType ?>" class="btn btn-primary" download="<?= $filename ?>">
                        💾 Download CSV File
                    </a>
                    <a href="../pages/squad.php" class="btn btn-secondary">
                        ← Back to Squad
                    </a>
                    <?php if ($exportType === 'matches'): ?>
                    <a href="../pages/matches.php" class="btn btn-secondary">
                        ← Back to Matches
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="stats-summary">
                <div class="stat-card">
                    <div class="stat-label">Total Rows</div>
                    <div class="stat-value"><?= count($data) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Columns</div>
                    <div class="stat-value"><?= count($headers) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">File Size</div>
                    <div class="stat-value">~<?= round((count($data) * count($headers) * 10) / 1024, 1) ?>KB</div>
                </div>
            </div>
            
            <div class="export-preview">
                <h2>📋 Data Preview (First 10 Rows)</h2>
                <div class="preview-table">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach ($headers as $header): ?>
                                <th><?= htmlspecialchars($header) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($data, 0, 10) as $row): ?>
                            <tr>
                                <?php foreach ($row as $cell): ?>
                                <td><?= htmlspecialchars($cell ?? '') ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

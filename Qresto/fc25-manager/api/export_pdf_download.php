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

// Get data
$db = getDB();

// Get matches with correct column names
$stmt = $db->prepare("
    SELECT 
        result,
        team_score,
        opponent_score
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
$topScorers = array_slice($players, 0, 10);

// Top performers
$allPlayers = $playerRepo->findBySaveId($activeSave['save_id']);
usort($allPlayers, fn($a, $b) => $b['average_rating'] <=> $a['average_rating']);
$topPerformers = array_slice($allPlayers, 0, 10);

// Squad summary
$totalPlayers = count($allPlayers);
$avgAge = $totalPlayers > 0 ? round(array_sum(array_column($allPlayers, 'age')) / $totalPlayers, 1) : 0;
$avgOverall = $totalPlayers > 0 ? round(array_sum(array_column($allPlayers, 'overall_rating')) / $totalPlayers, 1) : 0;

// Set headers for PDF-like HTML download
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="season_report_' . preg_replace('/[^a-z0-9]/i', '_', $activeSave['club_name']) . '_' . $activeSave['season'] . '.html"');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Season Report - <?= htmlspecialchars($activeSave['club_name']) ?></title>
    <style>
        @media print {
            @page { margin: 2cm; }
            body { margin: 0; }
            .page-break { page-break-after: always; }
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
            background: #fff;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 3px solid #7c3aed;
            padding-bottom: 20px;
        }
        h1 {
            color: #7c3aed;
            font-size: 32px;
            margin: 0 0 10px 0;
            font-weight: 900;
        }
        .subtitle {
            color: #666;
            font-size: 18px;
            margin: 0;
        }
        h2 {
            color: #7c3aed;
            font-size: 24px;
            margin: 40px 0 20px 0;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th {
            background: #7c3aed;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        tr:nth-child(even) {
            background: #f5f5f5;
        }
        .stat-value {
            font-weight: bold;
            font-size: 18px;
        }
        .success { color: #10b981; }
        .danger { color: #ef4444; }
        .center { text-align: center; }
        .footer {
            margin-top: 60px;
            text-align: center;
            color: #999;
            font-size: 12px;
            border-top: 1px solid #e0e0e0;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?= htmlspecialchars($activeSave['club_name']) ?></h1>
        <p class="subtitle">Season Report - <?= htmlspecialchars($activeSave['season']) ?></p>
        <p style="color: #999; font-size: 14px;">Generated on <?= date('F j, Y') ?></p>
    </div>

    <h2>Season Overview</h2>
    <table>
        <tr>
            <th width="50%">Statistic</th>
            <th width="50%" class="center">Value</th>
        </tr>
        <tr>
            <td>Matches Played</td>
            <td class="center stat-value"><?= $played ?></td>
        </tr>
        <tr>
            <td>Wins</td>
            <td class="center stat-value success"><?= $wins ?></td>
        </tr>
        <tr>
            <td>Draws</td>
            <td class="center stat-value"><?= $draws ?></td>
        </tr>
        <tr>
            <td>Losses</td>
            <td class="center stat-value danger"><?= $losses ?></td>
        </tr>
        <tr>
            <td>Goals For</td>
            <td class="center stat-value"><?= $goalsFor ?></td>
        </tr>
        <tr>
            <td>Goals Against</td>
            <td class="center stat-value"><?= $goalsAgainst ?></td>
        </tr>
        <tr>
            <td>Goal Difference</td>
            <td class="center stat-value"><?= $goalsFor - $goalsAgainst ?></td>
        </tr>
        <tr>
            <td>Win Rate</td>
            <td class="center stat-value"><?= $played > 0 ? round(($wins / $played) * 100, 1) : 0 ?>%</td>
        </tr>
    </table>

    <div class="page-break"></div>

    <h2>Top Scorers</h2>
    <table>
        <tr>
            <th width="5%">#</th>
            <th width="40%">Player</th>
            <th width="15%">Position</th>
            <th width="15%" class="center">Goals</th>
            <th width="15%" class="center">Assists</th>
            <th width="10%" class="center">Matches</th>
        </tr>
        <?php foreach ($topScorers as $index => $player): ?>
        <tr>
            <td class="center"><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($player['player_name']) ?></td>
            <td class="center"><?= htmlspecialchars($player['position']) ?></td>
            <td class="center stat-value"><?= $player['goals'] ?></td>
            <td class="center"><?= $player['assists'] ?></td>
            <td class="center"><?= $player['games_played'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="page-break"></div>

    <h2>Top Performers (Season Rating)</h2>
    <table>
        <tr>
            <th width="5%">#</th>
            <th width="40%">Player</th>
            <th width="15%">Position</th>
            <th width="15%" class="center">Avg Rating</th>
            <th width="15%" class="center">Form</th>
            <th width="10%" class="center">Matches</th>
        </tr>
        <?php foreach ($topPerformers as $index => $player): ?>
        <tr>
            <td class="center"><?= $index + 1 ?></td>
            <td><?= htmlspecialchars($player['player_name']) ?></td>
            <td class="center"><?= htmlspecialchars($player['position']) ?></td>
            <td class="center stat-value"><?= number_format($player['average_rating'], 1) ?></td>
            <td class="center"><?= number_format($player['form_rating'], 1) ?></td>
            <td class="center"><?= $player['games_played'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <div class="page-break"></div>

    <h2>Squad Summary</h2>
    <table>
        <tr>
            <th width="50%">Metric</th>
            <th width="50%" class="center">Value</th>
        </tr>
        <tr>
            <td>Total Players</td>
            <td class="center stat-value"><?= $totalPlayers ?></td>
        </tr>
        <tr>
            <td>Average Age</td>
            <td class="center stat-value"><?= $avgAge ?> years</td>
        </tr>
        <tr>
            <td>Average Overall Rating</td>
            <td class="center stat-value"><?= $avgOverall ?></td>
        </tr>
    </table>

    <div class="footer">
        <p><strong>FC25 Manager</strong> - Career Mode Companion</p>
        <p>This report can be printed to PDF using your browser's Print function (Ctrl+P → Save as PDF)</p>
    </div>
</body>
</html>

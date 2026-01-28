<?php
require_once '../includes/functions.php';
requireLogin();

$activeSave = getActiveSave();
if (!$activeSave) {
    die('No active save found');
}

use FC25Manager\Player\PlayerRepository;
use FC25Manager\Match\MatchRepository;

// Get export type
$exportType = $_GET['type'] ?? 'squad';

// Initialize repositories
$playerRepo = new PlayerRepository();
$matchRepo = new MatchRepository();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $exportType . '_export_' . date('Y-m-d') . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

switch ($exportType) {
    case 'squad':
        // Squad data export
        fputcsv($output, [
            'Player Name',
            'Position',
            'Age',
            'Nationality',
            'Overall Rating',
            'Form Rating',
            'Average Rating',
            'Bench Score',
            'Goals',
            'Assists',
            'Matches Played',
            'Minutes Played',
            'Goals/Game',
            'Assists/Game',
            'Yellow Cards',
            'Red Cards',
            'Clean Sheets',
            'Value ($M)',
            'Wage ($K/week)'
        ]);
        
        $players = $playerRepo->findBySaveId($activeSave['save_id']);
        foreach ($players as $player) {
            $gamesPlayed = max($player['games_played'], 1);
            fputcsv($output, [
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
            ]);
        }
        break;
        
    case 'matches':
        // Match results export
        fputcsv($output, [
            'Date',
            'Competition',
            'Opponent',
            'Home/Away',
            'Result',
            'Goals For',
            'Goals Against',
            'Goal Difference',
            'Possession %',
            'Shots',
            'Shots on Target',
            'Pass Accuracy %',
            'Tackles',
            'Fouls'
        ]);
        
        $matches = $matchRepo->findBySaveId($activeSave['save_id']);
        foreach ($matches as $match) {
            if (empty($match['result'])) continue; // Skip unplayed matches
            
            fputcsv($output, [
                date('Y-m-d', strtotime($match['match_date'])),
                $match['competition_name'] ?? 'N/A',
                $match['opponent'],
                $match['is_home'] ? 'Home' : 'Away',
                $match['result'],
                $match['goals_for'],
                $match['goals_against'],
                $match['goals_for'] - $match['goals_against'],
                $match['possession'] ?? 'N/A',
                $match['shots'] ?? 'N/A',
                $match['shots_on_target'] ?? 'N/A',
                $match['pass_accuracy'] ?? 'N/A',
                $match['tackles'] ?? 'N/A',
                $match['fouls'] ?? 'N/A'
            ]);
        }
        break;
        
    case 'statistics':
        // Season statistics export
        $db = getDB();
        
        // Get matches with correct columns
        $stmt = $db->prepare("
            SELECT result, team_score, opponent_score
            FROM matches 
            WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'
        ");
        $stmt->execute([$activeSave['save_id']]);
        $matches = $stmt->fetchAll();
        
        $players = $playerRepo->findBySaveId($activeSave['save_id']);
        
        $played = count($matches);
        $wins = count(array_filter($matches, fn($m) => $m['result'] === 'win'));
        $draws = count(array_filter($matches, fn($m) => $m['result'] === 'draw'));
        $losses = count(array_filter($matches, fn($m) => $m['result'] === 'loss'));
        $goalsFor = array_sum(array_column($matches, 'team_score'));
        $goalsAgainst = array_sum(array_column($matches, 'opponent_score'));
        
        fputcsv($output, ['Category', 'Metric', 'Value']);
        
        // Match Statistics
        fputcsv($output, ['Match Statistics', 'Matches Played', $played]);
        fputcsv($output, ['Match Statistics', 'Wins', $wins]);
        fputcsv($output, ['Match Statistics', 'Draws', $draws]);
        fputcsv($output, ['Match Statistics', 'Losses', $losses]);
        fputcsv($output, ['Match Statistics', 'Win Rate %', $played > 0 ? round(($wins / $played) * 100, 1) : 0]);
        fputcsv($output, ['Match Statistics', 'Goals For', $goalsFor]);
        fputcsv($output, ['Match Statistics', 'Goals Against', $goalsAgainst]);
        fputcsv($output, ['Match Statistics', 'Goal Difference', $goalsFor - $goalsAgainst]);
        fputcsv($output, ['Match Statistics', 'Goals/Game', $played > 0 ? round($goalsFor / $played, 2) : 0]);
        fputcsv($output, ['Match Statistics', 'Conceded/Game', $played > 0 ? round($goalsAgainst / $played, 2) : 0]);
        
        // Squad Statistics
        $totalPlayers = count($players);
        $avgAge = $totalPlayers > 0 ? round(array_sum(array_column($players, 'age')) / $totalPlayers, 1) : 0;
        $avgOverall = $totalPlayers > 0 ? round(array_sum(array_column($players, 'overall_rating')) / $totalPlayers, 1) : 0;
        $totalValue = array_sum(array_map(fn($p) => $p['value'] ?? 0, $players));
        $totalWages = array_sum(array_map(fn($p) => $p['wage'] ?? 0, $players));
        
        fputcsv($output, ['Squad Statistics', 'Total Players', $totalPlayers]);
        fputcsv($output, ['Squad Statistics', 'Average Age', $avgAge]);
        fputcsv($output, ['Squad Statistics', 'Average Overall Rating', $avgOverall]);
        fputcsv($output, ['Squad Statistics', 'Total Squad Value ($M)', number_format($totalValue, 2)]);
        fputcsv($output, ['Squad Statistics', 'Total Weekly Wages ($K)', number_format($totalWages, 2)]);
        fputcsv($output, ['Squad Statistics', 'Annual Wage Bill ($M)', number_format(($totalWages * 52) / 1000, 2)]);
        
        // Top Scorer
        usort($players, fn($a, $b) => $b['goals'] <=> $a['goals']);
        if (!empty($players)) {
            fputcsv($output, ['Top Performers', 'Top Scorer', $players[0]['player_name'] . ' (' . $players[0]['goals'] . ' goals)']);
        }
        
        // Top Assister
        usort($players, fn($a, $b) => $b['assists'] <=> $a['assists']);
        if (!empty($players)) {
            fputcsv($output, ['Top Performers', 'Top Assister', $players[0]['player_name'] . ' (' . $players[0]['assists'] . ' assists)']);
        }
        
        // Best Rated
        usort($players, fn($a, $b) => $b['average_rating'] <=> $a['average_rating']);
        if (!empty($players)) {
            fputcsv($output, ['Top Performers', 'Best Rated', $players[0]['player_name'] . ' (' . number_format($players[0]['average_rating'], 1) . ' avg)']);
        }
        break;
        
    case 'player_performances':
        // Individual player performance export
        $playerId = isset($_GET['player_id']) ? (int)$_GET['player_id'] : 0;
        
        if (!$playerId) {
            fputcsv($output, ['Error: Player ID required']);
            break;
        }
        
        $player = $playerRepo->findById($playerId);
        if (!$player || $player['save_id'] != $activeSave['save_id']) {
            fputcsv($output, ['Error: Invalid player']);
            break;
        }
        
        // Get player performances
        $db = getDB();
        $stmt = $db->prepare("
            SELECT 
                m.match_date,
                m.opponent,
                m.result,
                c.competition_name,
                pp.match_rating,
                pp.goals,
                pp.assists,
                pp.minutes_played,
                pp.yellow_card,
                pp.red_card
            FROM player_performances pp
            JOIN matches m ON pp.match_id = m.match_id
            LEFT JOIN competitions c ON m.competition_id = c.competition_id
            WHERE pp.player_id = ?
            ORDER BY m.match_date DESC
        ");
        $stmt->execute([$playerId]);
        $performances = $stmt->fetchAll();
        
        fputcsv($output, [
            'Date',
            'Competition',
            'Opponent',
            'Result',
            'Rating',
            'Goals',
            'Assists',
            'Minutes',
            'Yellow Card',
            'Red Card'
        ]);
        
        foreach ($performances as $perf) {
            fputcsv($output, [
                date('Y-m-d', strtotime($perf['match_date'])),
                $perf['competition_name'] ?? 'N/A',
                $perf['opponent'],
                $perf['result'],
                number_format($perf['match_rating'], 1),
                $perf['goals'],
                $perf['assists'],
                $perf['minutes_played'],
                $perf['yellow_card'] ? 'Yes' : 'No',
                $perf['red_card'] ? 'Yes' : 'No'
            ]);
        }
        break;
        
    default:
        fputcsv($output, ['Error: Invalid export type']);
        break;
}

fclose($output);
exit;

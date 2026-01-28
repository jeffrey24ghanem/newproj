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

$exportType = $_GET['type'] ?? 'squad';

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $exportType . '_export_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

switch ($exportType) {
    case 'squad':
        fputcsv($output, ['Player Name', 'Position', 'Age', 'Nationality', 'Overall Rating', 'Form Rating', 'Average Rating', 'Bench Score', 'Goals', 'Assists', 'Matches Played', 'Minutes Played', 'Goals/Game', 'Assists/Game', 'Yellow Cards', 'Red Cards', 'Clean Sheets', 'Value ($M)', 'Wage ($K/week)']);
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
        fputcsv($output, ['Date', 'Competition', 'Opponent', 'Home/Away', 'Result', 'Goals For', 'Goals Against', 'Goal Difference', 'Possession %', 'Shots', 'Shots on Target', 'Pass Accuracy %', 'Tackles', 'Fouls']);
        $matches = $matchRepo->findBySaveId($activeSave['save_id']);
        foreach ($matches as $match) {
            if (empty($match['result'])) continue;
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
        
        fputcsv($output, ['Category', 'Metric', 'Value']);
        fputcsv($output, ['Match Statistics', 'Matches Played', $played]);
        fputcsv($output, ['Match Statistics', 'Wins', $wins]);
        fputcsv($output, ['Match Statistics', 'Draws', $draws]);
        fputcsv($output, ['Match Statistics', 'Losses', $losses]);
        fputcsv($output, ['Match Statistics', 'Win Rate %', $played > 0 ? round(($wins / $played) * 100, 1) : 0]);
        fputcsv($output, ['Match Statistics', 'Goals For', $goalsFor]);
        fputcsv($output, ['Match Statistics', 'Goals Against', $goalsAgainst]);
        fputcsv($output, ['Match Statistics', 'Goal Difference', $goalsFor - $goalsAgainst]);
        break;
}

fclose($output);
exit;

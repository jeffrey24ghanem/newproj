<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_players_by_position':
        $position = sanitize($_POST['position'] ?? '');
        $save_id = getActiveSave()['save_id'];
        
        $db = getDB();
        $stmt = $db->prepare("
            SELECT * FROM players 
            WHERE save_id = ? AND position = ? AND is_active = 1
            ORDER BY bench_score DESC
        ");
        $stmt->execute([$save_id, $position]);
        $players = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'players' => $players]);
        break;
        
    case 'quick_add_player':
        $save_id = getActiveSave()['save_id'];
        $name = sanitize($_POST['name'] ?? '');
        $position = sanitize($_POST['position'] ?? '');
        $overall = (int)($_POST['overall'] ?? 75);
        $age = (int)($_POST['age'] ?? 25);
        
        if ($name && $position) {
            $form = 7.0;
            $bench_score = calculateBenchScore($overall, $form);
            
            $db = getDB();
            $stmt = $db->prepare("
                INSERT INTO players (save_id, player_name, position, age, overall_rating, form_rating, bench_score, contract_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'rotation')
            ");
            
            if ($stmt->execute([$save_id, $name, $position, $age, $overall, $form, $bench_score])) {
                $player_id = $db->lastInsertId();
                echo json_encode(['success' => true, 'player_id' => $player_id, 'message' => 'Player added']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add player']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Name and position required']);
        }
        break;
        
    case 'update_player_form':
        $player_id = (int)($_POST['player_id'] ?? 0);
        $match_rating = (float)($_POST['rating'] ?? 0);
        
        if ($player_id && $match_rating > 0) {
            if (updatePlayerForm($player_id, $match_rating)) {
                echo json_encode(['success' => true, 'message' => 'Form updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid data']);
        }
        break;
        
    case 'get_squad_stats':
        $save_id = getActiveSave()['save_id'];
        $stats = getDashboardStats($save_id);
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;
        
    case 'search_players':
        $query = sanitize($_POST['query'] ?? '');
        $save_id = getActiveSave()['save_id'];
        
        if (strlen($query) >= 2) {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT * FROM players 
                WHERE save_id = ? AND is_active = 1 AND player_name LIKE ?
                ORDER BY bench_score DESC
                LIMIT 10
            ");
            $stmt->execute([$save_id, "%$query%"]);
            $players = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'players' => $players]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Query too short']);
        }
        break;
        
    case 'get_match_lineup':
        $match_id = (int)($_POST['match_id'] ?? 0);
        
        if ($match_id) {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT p.*, ml.lineup_type
                FROM match_lineups ml
                JOIN players p ON ml.player_id = p.player_id
                WHERE ml.match_id = ?
            ");
            $stmt->execute([$match_id]);
            $lineup = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'lineup' => $lineup]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid match ID']);
        }
        break;
        
    case 'calculate_bench_score':
        $overall = (int)($_POST['overall'] ?? 0);
        $form = (float)($_POST['form'] ?? 7.0);
        
        $bench_score = calculateBenchScore($overall, $form);
        echo json_encode(['success' => true, 'bench_score' => $bench_score]);
        break;
        
    case 'get_competition_matches':
        $competition_id = (int)($_POST['competition_id'] ?? 0);
        $save_id = getActiveSave()['save_id'];
        
        if ($competition_id) {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT * FROM matches 
                WHERE save_id = ? AND competition_id = ?
                ORDER BY match_date DESC
            ");
            $stmt->execute([$save_id, $competition_id]);
            $matches = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'matches' => $matches]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid competition']);
        }
        break;
        
    case 'get_player_stats':
        $player_id = (int)($_POST['player_id'] ?? 0);
        
        if ($player_id) {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM players WHERE player_id = ?");
            $stmt->execute([$player_id]);
            $player = $stmt->fetch();
            
            if ($player) {
                // Get recent performances
                $stmt = $db->prepare("
                    SELECT pp.*, m.match_date, m.opponent
                    FROM player_performances pp
                    JOIN matches m ON pp.match_id = m.match_id
                    WHERE pp.player_id = ?
                    ORDER BY m.match_date DESC
                    LIMIT 5
                ");
                $stmt->execute([$player_id]);
                $recent = $stmt->fetchAll();
                
                echo json_encode([
                    'success' => true,
                    'player' => $player,
                    'recent_performances' => $recent
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Player not found']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid player ID']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
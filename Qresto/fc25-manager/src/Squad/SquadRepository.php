<?php
namespace FC25Manager\Squad;

use FC25Manager\Database\Connection;
use FC25Manager\Player\PlayerRepository;
use PDO;

/**
 * Squad Repository - Data Access Layer
 */
class SquadRepository {
    private PDO $db;
    private PlayerRepository $playerRepo;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
        $this->playerRepo = new PlayerRepository();
    }
    
    /**
     * Get squad depth by position
     */
    public function getDepthByPosition(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                position,
                COUNT(*) as player_count,
                AVG(overall_rating) as avg_overall,
                AVG(form_rating) as avg_form,
                MAX(bench_score) as best_bench_score,
                MIN(bench_score) as worst_bench_score
            FROM players
            WHERE save_id = ? AND is_active = 1
            GROUP BY position
            ORDER BY 
                CASE position
                    WHEN 'GK' THEN 1
                    WHEN 'LB' THEN 2 WHEN 'CB' THEN 3 WHEN 'RB' THEN 4
                    WHEN 'CDM' THEN 5 WHEN 'CM' THEN 6 WHEN 'CAM' THEN 7
                    WHEN 'LW' THEN 8 WHEN 'RW' THEN 9 WHEN 'ST' THEN 10
                    ELSE 11
                END
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get starting eleven based on formation
     */
    public function getStartingEleven(int $saveId, string $formation): array {
        // Formation mapping to positions
        $formationMap = [
            '4-3-3' => ['GK', 'LB', 'CB', 'CB', 'RB', 'CDM', 'CM', 'CM', 'LW', 'ST', 'RW'],
            '4-4-2' => ['GK', 'LB', 'CB', 'CB', 'RB', 'LM', 'CM', 'CM', 'RM', 'ST', 'ST'],
            '4-2-3-1' => ['GK', 'LB', 'CB', 'CB', 'RB', 'CDM', 'CDM', 'CAM', 'LW', 'ST', 'RW'],
            '3-5-2' => ['GK', 'CB', 'CB', 'CB', 'LM', 'CDM', 'CM', 'CDM', 'RM', 'ST', 'ST']
        ];
        
        $positions = $formationMap[$formation] ?? $formationMap['4-3-3'];
        $starting11 = [];
        $usedPlayers = [];
        
        foreach ($positions as $position) {
            $players = $this->playerRepo->findByPosition($saveId, $position);
            
            // Find best available player for this position
            foreach ($players as $player) {
                if (!in_array($player['player_id'], $usedPlayers)) {
                    $starting11[] = $player;
                    $usedPlayers[] = $player['player_id'];
                    break;
                }
            }
        }
        
        return $starting11;
    }
    
    /**
     * Get bench players
     */
    public function getBench(int $saveId, int $limit = 7): array {
        $stmt = $this->db->prepare("
            SELECT * FROM players
            WHERE save_id = ? AND is_active = 1
            ORDER BY bench_score DESC
            LIMIT 18
        ");
        $stmt->execute([$saveId]);
        $allPlayers = $stmt->fetchAll();
        
        // Return players 12-18 (bench)
        return array_slice($allPlayers, 11, $limit);
    }
    
    /**
     * Get injured players
     */
    public function getInjured(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM players
            WHERE save_id = ? AND is_active = 1 AND injury_status IS NOT NULL
            ORDER BY injury_weeks_remaining DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get suspended players
     */
    public function getSuspended(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM players
            WHERE save_id = ? AND is_active = 1 AND suspension_games > 0
            ORDER BY suspension_games DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get players by age group
     */
    public function getByAgeGroup(int $saveId, string $group): array {
        $conditions = [
            'youth' => 'age < 21',
            'prime' => 'age BETWEEN 21 AND 29',
            'veteran' => 'age >= 30'
        ];
        
        $condition = $conditions[$group] ?? $conditions['prime'];
        
        $stmt = $this->db->prepare("
            SELECT * FROM players
            WHERE save_id = ? AND is_active = 1 AND $condition
            ORDER BY overall_rating DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
}

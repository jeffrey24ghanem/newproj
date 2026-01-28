<?php
namespace FC25Manager\Player;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Player Repository - Data Access Layer
 */
class PlayerRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Find all players for a save
     */
    public function findBySaveId(int $saveId, bool $activeOnly = true): array {
        $sql = "SELECT * FROM players WHERE save_id = ?";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY 
            CASE position
                WHEN 'GK' THEN 1
                WHEN 'LB' THEN 2 WHEN 'CB' THEN 3 WHEN 'RB' THEN 4
                WHEN 'CDM' THEN 5 WHEN 'CM' THEN 6 WHEN 'CAM' THEN 7
                WHEN 'LW' THEN 8 WHEN 'RW' THEN 9 WHEN 'ST' THEN 10
                ELSE 11
            END,
            bench_score DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Find player by ID
     */
    public function findById(int $playerId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM players WHERE player_id = ?");
        $stmt->execute([$playerId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * Find players by position
     */
    public function findByPosition(int $saveId, string $position, bool $activeOnly = true): array {
        $sql = "SELECT * FROM players WHERE save_id = ? AND position = ?";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY bench_score DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$saveId, $position]);
        return $stmt->fetchAll();
    }
    
    /**
     * Update player form rating
     */
    public function updateForm(int $playerId, float $formRating): bool {
        $stmt = $this->db->prepare("UPDATE players SET form_rating = ? WHERE player_id = ?");
        return $stmt->execute([$formRating, $playerId]);
    }
    
    /**
     * Update player bench score
     */
    public function updateBenchScore(int $playerId, float $benchScore): bool {
        $stmt = $this->db->prepare("UPDATE players SET bench_score = ? WHERE player_id = ?");
        return $stmt->execute([$benchScore, $playerId]);
    }
    
    /**
     * Update player statistics
     */
    public function updateStats(int $playerId, array $stats): bool {
        $sql = "UPDATE players SET
            games_played = games_played + ?,
            goals = goals + ?,
            assists = assists + ?,
            clean_sheets = clean_sheets + ?,
            yellow_cards = yellow_cards + ?,
            red_cards = red_cards + ?,
            total_minutes = total_minutes + ?
        WHERE player_id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $stats['games_played'] ?? 1,
            $stats['goals'] ?? 0,
            $stats['assists'] ?? 0,
            $stats['clean_sheets'] ?? 0,
            $stats['yellow_cards'] ?? 0,
            $stats['red_cards'] ?? 0,
            $stats['minutes_played'] ?? 0,
            $playerId
        ]);
    }
    
    /**
     * Update average rating
     */
    public function updateAverageRating(int $playerId, float $avgRating): bool {
        $stmt = $this->db->prepare("UPDATE players SET average_rating = ? WHERE player_id = ?");
        return $stmt->execute([$avgRating, $playerId]);
    }
    
    /**
     * Get top scorers for a save
     */
    public function getTopScorers(int $saveId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT * FROM players 
            WHERE save_id = ? AND is_active = 1
            ORDER BY goals DESC, assists DESC
            LIMIT ?
        ");
        $stmt->execute([$saveId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get average rating from performances
     */
    public function getAverageRating(int $playerId): ?float {
        $stmt = $this->db->prepare("
            SELECT AVG(match_rating) as avg_rating 
            FROM player_performances 
            WHERE player_id = ?
        ");
        $stmt->execute([$playerId]);
        $result = $stmt->fetch();
        return $result && $result['avg_rating'] ? (float)$result['avg_rating'] : null;
    }
    
    /**
     * Get players by form threshold
     */
    public function findByFormThreshold(int $saveId, float $threshold, string $operator = '>='): array {
        $sql = "SELECT * FROM players 
                WHERE save_id = ? AND is_active = 1 AND form_rating $operator ?
                ORDER BY form_rating DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$saveId, $threshold]);
        return $stmt->fetchAll();
    }
    
    /**
     * Create new player
     */
    public function create(array $playerData): int {
        $sql = "INSERT INTO players (
            save_id, player_name, position, age, nationality,
            overall_rating, potential_rating, form_rating, bench_score,
            market_value, wage, contract_years, is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $playerData['save_id'],
            $playerData['player_name'],
            $playerData['position'],
            $playerData['age'] ?? 25,
            $playerData['nationality'] ?? 'Unknown',
            $playerData['overall_rating'],
            $playerData['potential_rating'] ?? $playerData['overall_rating'],
            $playerData['form_rating'] ?? 7.0,
            $playerData['bench_score'] ?? 0,
            $playerData['market_value'] ?? 0,
            $playerData['wage'] ?? 0,
            $playerData['contract_years'] ?? 0,
            $playerData['is_active'] ?? 1
        ]);
        
        return (int)$this->db->lastInsertId();
    }
    
    /**
     * Deactivate player (transfer out)
     */
    public function deactivate(int $playerId): bool {
        $stmt = $this->db->prepare("UPDATE players SET is_active = 0 WHERE player_id = ?");
        return $stmt->execute([$playerId]);
    }
    
    /**
     * Get squad depth by position
     */
    public function getDepthByPosition(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                CASE 
                    WHEN position = 'GK' THEN 'Goalkeepers'
                    WHEN position IN ('LB', 'CB', 'RB', 'LWB', 'RWB') THEN 'Defenders'
                    WHEN position IN ('CDM', 'CM', 'CAM', 'LM', 'RM') THEN 'Midfielders'
                    ELSE 'Attackers'
                END as position_group,
                COUNT(*) as player_count,
                AVG(overall_rating) as avg_overall,
                AVG(form_rating) as avg_form
            FROM players
            WHERE save_id = ? AND is_active = 1
            GROUP BY position_group
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
}

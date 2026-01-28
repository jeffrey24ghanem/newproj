<?php
namespace FC25Manager\Match;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Match Repository - Data Access Layer
 */
class MatchRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Find all matches for a save
     */
    public function findBySaveId(int $saveId, ?string $orderBy = 'match_date DESC'): array {
        $sql = "SELECT m.*, c.competition_name, c.competition_type
                FROM matches m
                LEFT JOIN competitions c ON m.competition_id = c.competition_id
                WHERE m.save_id = ?";
        
        if ($orderBy) {
            $sql .= " ORDER BY " . $orderBy;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Find match by ID
     */
    public function findById(int $matchId): ?array {
        $stmt = $this->db->prepare("
            SELECT m.*, c.competition_name, c.competition_type
            FROM matches m
            LEFT JOIN competitions c ON m.competition_id = c.competition_id
            WHERE m.match_id = ?
        ");
        $stmt->execute([$matchId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * Find upcoming matches
     */
    public function findUpcoming(int $saveId, int $limit = 5): array {
        $stmt = $this->db->prepare("
            SELECT m.*, c.competition_name, c.competition_type
            FROM matches m
            LEFT JOIN competitions c ON m.competition_id = c.competition_id
            WHERE m.save_id = ? AND (m.result IS NULL OR m.result = 'pending')
            ORDER BY m.match_date ASC
            LIMIT ?
        ");
        $stmt->execute([$saveId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Find matches by competition
     */
    public function findByCompetition(int $saveId, int $competitionId): array {
        $stmt = $this->db->prepare("
            SELECT m.*, c.competition_name, c.competition_type
            FROM matches m
            LEFT JOIN competitions c ON m.competition_id = c.competition_id
            WHERE m.save_id = ? AND m.competition_id = ?
            ORDER BY m.match_date DESC
        ");
        $stmt->execute([$saveId, $competitionId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Create new match
     */
    public function create(array $matchData): int {
        $sql = "INSERT INTO matches (
            save_id, competition_id, opponent, match_date, venue, result,
            goals_for, goals_against, possession, shots, shots_on_target
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $matchData['save_id'],
            $matchData['competition_id'] ?? null,
            $matchData['opponent'],
            $matchData['match_date'] ?? date('Y-m-d'),
            $matchData['venue'] ?? 'Home',
            $matchData['result'] ?? null,
            $matchData['goals_for'] ?? null,
            $matchData['goals_against'] ?? null,
            $matchData['possession'] ?? null,
            $matchData['shots'] ?? null,
            $matchData['shots_on_target'] ?? null
        ]);
        
        return (int)$this->db->lastInsertId();
    }
    
    /**
     * Update match result
     */
    public function update(int $matchId, array $matchData): bool {
        $sql = "UPDATE matches SET
            result = ?,
            goals_for = ?,
            goals_against = ?,
            possession = ?,
            shots = ?,
            shots_on_target = ?
        WHERE match_id = ?";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $matchData['result'] ?? null,
            $matchData['goals_for'] ?? 0,
            $matchData['goals_against'] ?? 0,
            $matchData['possession'] ?? null,
            $matchData['shots'] ?? null,
            $matchData['shots_on_target'] ?? null,
            $matchId
        ]);
    }
    
    /**
     * Get results with filters
     */
    public function getResults(int $saveId, array $filters = []): array {
        $sql = "SELECT m.*, c.competition_name, c.competition_type
                FROM matches m
                LEFT JOIN competitions c ON m.competition_id = c.competition_id
                WHERE m.save_id = ? AND m.result IS NOT NULL";
        
        $params = [$saveId];
        
        if (isset($filters['result'])) {
            $sql .= " AND m.result = ?";
            $params[] = $filters['result'];
        }
        
        if (isset($filters['venue'])) {
            $sql .= " AND m.venue = ?";
            $params[] = $filters['venue'];
        }
        
        if (isset($filters['competition_id'])) {
            $sql .= " AND m.competition_id = ?";
            $params[] = $filters['competition_id'];
        }
        
        $sql .= " ORDER BY m.match_date DESC";
        
        if (isset($filters['limit'])) {
            $sql .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get form guide (last N results)
     */
    public function getFormGuide(int $saveId, int $limit = 5): array {
        return $this->getResults($saveId, ['limit' => $limit]);
    }
    
    /**
     * Get home/away statistics
     */
    public function getHomeAwayStats(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                venue,
                COUNT(*) as played,
                SUM(CASE WHEN result = 'W' THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN result = 'D' THEN 1 ELSE 0 END) as draws,
                SUM(CASE WHEN result = 'L' THEN 1 ELSE 0 END) as losses,
                SUM(goals_for) as goals_for,
                SUM(goals_against) as goals_against
            FROM matches
            WHERE save_id = ? AND result IS NOT NULL
            GROUP BY venue
        ");
        $stmt->execute([$saveId]);
        
        $stats = ['home' => [], 'away' => []];
        foreach ($stmt->fetchAll() as $row) {
            $venue = strtolower($row['venue']);
            $stats[$venue] = $row;
        }
        
        return $stats;
    }
    
    /**
     * Get statistics by competition
     */
    public function getStatsByCompetition(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                c.competition_name,
                c.competition_type,
                COUNT(*) as played,
                SUM(CASE WHEN m.result = 'W' THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN m.result = 'D' THEN 1 ELSE 0 END) as draws,
                SUM(CASE WHEN m.result = 'L' THEN 1 ELSE 0 END) as losses,
                SUM(m.goals_for) as goals_for,
                SUM(m.goals_against) as goals_against
            FROM matches m
            JOIN competitions c ON m.competition_id = c.competition_id
            WHERE m.save_id = ? AND m.result IS NOT NULL
            GROUP BY c.competition_id
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
}

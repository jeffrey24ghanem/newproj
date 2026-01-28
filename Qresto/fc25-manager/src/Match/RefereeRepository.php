<?php
namespace FC25Manager\Match;

use PDO;

class RefereeRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Find referee by name
     */
    public function findByName(string $name): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM referees 
            WHERE referee_name = ? 
            LIMIT 1
        ");
        $stmt->execute([$name]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Find all referees in a league
     */
    public function findByLeague(string $league): array {
        $stmt = $this->db->prepare("
            SELECT * FROM referees 
            WHERE league = ? 
            ORDER BY referee_name ASC
        ");
        $stmt->execute([$league]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get all referees
     */
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT * FROM referees 
            ORDER BY league ASC, referee_name ASC
        ");
        return $stmt->fetchAll();
    }
    
    /**
     * Get random referee for a league
     */
    public function getRandomForLeague(string $league): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM referees 
            WHERE league = ? 
            ORDER BY RAND() 
            LIMIT 1
        ");
        $stmt->execute([$league]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Create or update referee
     */
    public function upsert(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO referees 
            (referee_name, league, avg_cards_per_game, avg_yellows, avg_reds, strictness_rating, penalty_tendency)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                league = VALUES(league),
                avg_cards_per_game = VALUES(avg_cards_per_game),
                avg_yellows = VALUES(avg_yellows),
                avg_reds = VALUES(avg_reds),
                strictness_rating = VALUES(strictness_rating),
                penalty_tendency = VALUES(penalty_tendency)
        ");
        
        $stmt->execute([
            $data['referee_name'],
            $data['league'],
            $data['avg_cards_per_game'] ?? 0,
            $data['avg_yellows'] ?? 0,
            $data['avg_reds'] ?? 0,
            $data['strictness_rating'] ?? 5,
            $data['penalty_tendency'] ?? 'average'
        ]);
        
        return $this->db->lastInsertId() ?: $this->findByName($data['referee_name'])['referee_id'];
    }
}

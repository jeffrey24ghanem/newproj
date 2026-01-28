<?php
namespace FC25Manager\Match;

use PDO;

class OppositionRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Find opposition by team name
     */
    public function findByTeamName(string $teamName): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM opposition_profiles 
            WHERE team_name = ? 
            LIMIT 1
        ");
        $stmt->execute([$teamName]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Find all teams in a league
     */
    public function findByLeague(string $league): array {
        $stmt = $this->db->prepare("
            SELECT * FROM opposition_profiles 
            WHERE league = ? 
            ORDER BY team_name ASC
        ");
        $stmt->execute([$league]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get all leagues
     */
    public function getAllLeagues(): array {
        $stmt = $this->db->query("
            SELECT DISTINCT league 
            FROM opposition_profiles 
            ORDER BY league ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Search teams by name
     */
    public function searchTeams(string $query): array {
        $stmt = $this->db->prepare("
            SELECT * FROM opposition_profiles 
            WHERE team_name LIKE ? 
            ORDER BY team_name ASC 
            LIMIT 20
        ");
        $stmt->execute(["%$query%"]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get all opposition profiles
     */
    public function findAll(): array {
        $stmt = $this->db->query("
            SELECT * FROM opposition_profiles 
            ORDER BY league ASC, team_name ASC
        ");
        return $stmt->fetchAll();
    }
    
    /**
     * Create or update opposition profile
     */
    public function upsert(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO opposition_profiles 
            (team_name, league, avg_goals_scored, avg_goals_conceded, preferred_formation, tactical_style, key_player, strengths, weaknesses)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                league = VALUES(league),
                avg_goals_scored = VALUES(avg_goals_scored),
                avg_goals_conceded = VALUES(avg_goals_conceded),
                preferred_formation = VALUES(preferred_formation),
                tactical_style = VALUES(tactical_style),
                key_player = VALUES(key_player),
                strengths = VALUES(strengths),
                weaknesses = VALUES(weaknesses)
        ");
        
        $stmt->execute([
            $data['team_name'],
            $data['league'],
            $data['avg_goals_scored'] ?? 0,
            $data['avg_goals_conceded'] ?? 0,
            $data['preferred_formation'] ?? '4-4-2',
            $data['tactical_style'] ?? 'balanced',
            $data['key_player'] ?? '',
            $data['strengths'] ?? '',
            $data['weaknesses'] ?? ''
        ]);
        
        return $this->db->lastInsertId() ?: $this->findByTeamName($data['team_name'])['profile_id'];
    }
}

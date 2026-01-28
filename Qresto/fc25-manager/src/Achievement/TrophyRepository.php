<?php
// src/Achievement/TrophyRepository.php
namespace FC25Manager\Achievement;

use PDO;

class TrophyRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function addTrophy(int $saveId, string $competition, string $type, int $season): bool {
        $stmt = $this->db->prepare("
            INSERT INTO career_trophies (save_id, season_year, competition_name, trophy_type)
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$saveId, $season, $competition, $type]);
    }
    
    public function getTrophies(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM career_trophies 
            WHERE save_id = ? 
            ORDER BY season_year DESC, date_awarded DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    public function hasTrophy(int $saveId, string $type): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM career_trophies WHERE save_id = ? AND trophy_type = ?");
        $stmt->execute([$saveId, $type]);
        return $stmt->fetchColumn() > 0;
    }
    
    public function deleteTrophy(int $trophyId, int $saveId): bool {
        $stmt = $this->db->prepare("
            DELETE FROM career_trophies 
            WHERE trophy_id = ? AND save_id = ?
        ");
        return $stmt->execute([$trophyId, $saveId]);
    }
}

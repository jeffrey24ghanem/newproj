<?php
namespace FC25Manager\Player;

use PDO;

class DevelopmentService {
    private PDO $db;
    private PlayerRepository $playerRepo;
    
    public function __construct() {
        $this->db = getDB();
        $this->playerRepo = new PlayerRepository();
    }
    
    /**
     * Predict player growth based on age and potential
     */
    public function predictGrowth(array $player): array {
        $age = $player['age'];
        $current = $player['overall_rating'];
        $potential = $player['potential_rating'] ?? ($current + 10);
        
        // Age-based growth rate
        $growthRate = match(true) {
            $age <= 21 => 2.5,  // Fast growth
            $age <= 24 => 1.5,  // Moderate
            $age <= 27 => 0.5,  // Slow
            $age <= 30 => 0,    // Peak
            default => -0.5     // Decline
        };
        
        // Calculate predictions
        $yearsToPeak = $growthRate > 0 
            ? ceil(($potential - $current) / $growthRate)
            : 0;
            
        $predictedNextSeason = min($potential, $current + $growthRate);
        $peakRating = $potential;
        
        return [
            'current_rating' => $current,
            'predicted_next_season' => round($predictedNextSeason, 1),
            'potential_rating' => $potential,
            'years_to_peak' => $yearsToPeak,
            'growth_rate' => $growthRate,
            'peak_age' => min(27, $age + $yearsToPeak),
            'status' => $this->getGrowthStatus($age, $growthRate)
        ];
    }
    
    /**
     * Get growth status label
     */
    private function getGrowthStatus(int $age, float $growthRate): string {
        if ($growthRate > 2) return 'Rapid Growth';
        if ($growthRate > 1) return 'Developing';
        if ($growthRate > 0) return 'Improving';
        if ($growthRate == 0) return 'Peak';
        return 'Declining';
    }
    
    /**
     * Suggest training focus for player
     */
    public function suggestTrainingFocus(array $player): array {
        // Get player attributes (using overall as base if specific attrs not available)
        $overall = $player['overall_rating'];
        
        $attributes = [
            'pace' => $player['pace'] ?? $overall,
            'shooting' => $player['shooting'] ?? $overall,
            'passing' => $player['passing'] ?? $overall,
            'dribbling' => $player['dribbling'] ?? $overall,
            'defending' => $player['defending'] ?? $overall,
            'physical' => $player['physical'] ?? $overall
        ];
        
        // Find weakest attribute
        asort($attributes);
        $weakest = array_key_first($attributes);
        $weakestValue = $attributes[$weakest];
        
        // Position-specific recommendations
        $position = $player['position'];
        $positionFocus = $this->getPositionFocus($position);
        
        return [
            'recommended_focus' => ucfirst($weakest),
            'current_level' => $weakestValue,
            'target_level' => min(99, $weakestValue + 5),
            'estimated_weeks' => ceil((min(99, $weakestValue + 5) - $weakestValue) / 0.5),
            'position_priority' => $positionFocus,
            'all_attributes' => $attributes
        ];
    }
    
    /**
     * Get position-specific training priority
     */
    private function getPositionFocus(string $position): string {
        return match($position) {
            'GK' => 'Reflexes & Positioning',
            'CB' => 'Defending & Physical',
            'LB', 'RB' => 'Pace & Defending',
            'CDM' => 'Defending & Passing',
            'CM' => 'Passing & Physical',
            'CAM' => 'Passing & Dribbling',
            'LW', 'RW' => 'Pace & Dribbling',
            'ST' => 'Shooting & Pace',
            default => 'Balanced Development'
        };
    }
    
    /**
     * Log development for a season
     */
    public function logDevelopment(int $playerId, int $saveId, string $season, int $overallStart, int $overallEnd, ?int $potential = null, ?string $trainingFocus = null): int {
        $growthRate = $overallEnd - $overallStart;
        
        $stmt = $this->db->prepare("
            INSERT INTO player_development_log 
            (player_id, save_id, season, overall_start, overall_end, potential_rating, training_focus, growth_rate)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $playerId,
            $saveId,
            $season,
            $overallStart,
            $overallEnd,
            $potential,
            $trainingFocus,
            $growthRate
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Get development history for a player
     */
    public function getDevelopmentHistory(int $playerId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM player_development_log 
            WHERE player_id = ? 
            ORDER BY season ASC
        ");
        $stmt->execute([$playerId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get all active loans for a save
     */
    public function getActiveLoans(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT pl.*, p.player_name, p.position, p.overall_rating
            FROM player_loans pl
            JOIN players p ON pl.player_id = p.player_id
            WHERE pl.save_id = ? AND pl.status = 'active'
            ORDER BY pl.end_date ASC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Add milestone for a player
     */
    public function addMilestone(int $playerId, int $saveId, string $type, string $description): int {
        $stmt = $this->db->prepare("
            INSERT INTO development_milestones 
            (player_id, save_id, milestone_type, milestone_description)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([$playerId, $saveId, $type, $description]);
        return $this->db->lastInsertId();
    }
    
    /**
     * Get milestones for a player
     */
    public function getMilestones(int $playerId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM development_milestones 
            WHERE player_id = ? 
            ORDER BY achieved_at DESC
            LIMIT 10
        ");
        $stmt->execute([$playerId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get young players (under 23) with high potential
     */
    public function getYoungProspects(int $saveId, int $limit = 10): array {
        $players = $this->playerRepo->findBySaveId($saveId);
        
        $prospects = array_filter($players, function($p) {
            return $p['age'] < 23 && ($p['potential_rating'] ?? 0) > $p['overall_rating'];
        });
        
        usort($prospects, fn($a, $b) => ($b['potential_rating'] ?? 0) <=> ($a['potential_rating'] ?? 0));
        
        return array_slice($prospects, 0, $limit);
    }
}

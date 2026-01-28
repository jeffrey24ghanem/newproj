<?php
namespace FC25Manager\Player;

/**
 * Player Service - Business Logic Layer
 */
class PlayerService {
    private PlayerRepository $repository;
    
    public function __construct(?PlayerRepository $repository = null) {
        $this->repository = $repository ?? new PlayerRepository();
    }
    
    /**
     * Calculate bench score
     * Formula: (Overall * 0.6) + (Form * 4)
     */
    public function calculateBenchScore(int $overall, float $form): float {
        return round(($overall * 0.6) + ($form * 4), 1);
    }
    
    /**
     * Update player form after match
     * Formula: (current_form + match_rating) / 2
     */
    public function updateFormAfterMatch(int $playerId, float $matchRating): bool {
        $player = $this->repository->findById($playerId);
        
        if (!$player) {
            return false;
        }
        
        // Calculate new form
        $newForm = round(($player['form_rating'] + $matchRating) / 2, 1);
        
        // Update form
        $this->repository->updateForm($playerId, $newForm);
        
        // Recalculate and update bench score
        $newBenchScore = $this->calculateBenchScore($player['overall_rating'], $newForm);
        $this->repository->updateBenchScore($playerId, $newBenchScore);
        
        return true;
    }
    
    /**
     * Update player stats after match
     */
    public function updateStatsAfterMatch(int $playerId, array $performanceData): bool {
        // Update basic stats
        $this->repository->updateStats($playerId, [
            'games_played' => 1,
            'goals' => $performanceData['goals'] ?? 0,
            'assists' => $performanceData['assists'] ?? 0,
            'clean_sheets' => ($performanceData['clean_sheet'] ?? false) ? 1 : 0,
            'yellow_cards' => ($performanceData['yellow_card'] ?? false) ? 1 : 0,
            'red_cards' => ($performanceData['red_card'] ?? false) ? 1 : 0,
            'minutes_played' => $performanceData['minutes_played'] ?? 90
        ]);
        
        // Update average rating
        $avgRating = $this->repository->getAverageRating($playerId);
        if ($avgRating !== null) {
            $this->repository->updateAverageRating($playerId, $avgRating);
        }
        
        // Update form if match rating provided
        if (isset($performanceData['match_rating'])) {
            $this->updateFormAfterMatch($playerId, $performanceData['match_rating']);
        }
        
        return true;
    }
    
    /**
     * Get hot players (form >= threshold)
     */
    public function getHotPlayers(int $saveId, float $threshold = 7.5): array {
        return $this->repository->findByFormThreshold($saveId, $threshold, '>=');
    }
    
    /**
     * Get cold players (form < threshold)
     */
    public function getColdPlayers(int $saveId, float $threshold = 6.0): array {
        return $this->repository->findByFormThreshold($saveId, $threshold, '<');
    }
    
    /**
     * Get players needing rest (low fitness)
     */
    public function getPlayersNeedingRest(int $saveId, int $fitnessThreshold = 75): array {
        $allPlayers = $this->repository->findBySaveId($saveId);
        
        return array_filter($allPlayers, function($player) use ($fitnessThreshold) {
            return ($player['fitness'] ?? 100) < $fitnessThreshold;
        });
    }
    
    /**
     * Predict player growth (for future Phase 3)
     */
    public function predictGrowth(array $player): array {
        $age = $player['age'];
        $current = $player['overall_rating'];
        $potential = $player['potential_rating'] ?? $current;
        
        // Growth rate based on age
        if ($age <= 21) {
            $growthRate = 2.5; // Fast growth
        } elseif ($age <= 24) {
            $growthRate = 1.5; // Moderate growth
        } elseif ($age <= 27) {
            $growthRate = 0.5; // Slow growth
        } else {
            $growthRate = -0.5; // Decline
        }
        
        $predictedOVR = min($potential, $current + $growthRate);
        
        return [
            'current' => $current,
            'predicted_next_season' => round($predictedOVR),
            'potential' => $potential,
            'growth_rate' => $growthRate,
            'years_to_peak' => max(0, ceil(($potential - $current) / max($growthRate, 0.1)))
        ];
    }
}

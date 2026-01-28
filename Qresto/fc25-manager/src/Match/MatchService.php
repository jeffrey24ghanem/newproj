<?php
namespace FC25Manager\Match;

use FC25Manager\Player\PlayerService;
use FC25Manager\Database\Connection;
use PDO;

/**
 * Match Service - Business Logic Layer
 */
class MatchService {
    private MatchRepository $repository;
    private PlayerService $playerService;
    private PDO $db;
    
    public function __construct(?MatchRepository $repository = null, ?PlayerService $playerService = null) {
        $this->repository = $repository ?? new MatchRepository();
        $this->playerService = $playerService ?? new PlayerService();
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Record match result with all data
     */
    public function recordResult(int $matchId, array $resultData): bool {
        // Update match
        $this->repository->update($matchId, $resultData);
        
        // Record lineup if provided
        if (isset($resultData['lineup'])) {
            $this->recordLineup($matchId, $resultData['lineup']);
        }
        
        // Record performances if provided
        if (isset($resultData['performances'])) {
            $this->recordPerformances($matchId, $resultData['performances']);
        }
        
        return true;
    }
    
    /**
     * Record match lineup
     */
    public function recordLineup(int $matchId, array $lineupData): bool {
        $stmt = $this->db->prepare("
            INSERT INTO match_lineups (match_id, player_id, position, is_starter)
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($lineupData as $player) {
            $stmt->execute([
                $matchId,
                $player['player_id'],
                $player['position'] ?? null,
                $player['is_starter'] ?? 1
            ]);
        }
        
        return true;
    }
    
    /**
     * Record player performances
     */
    public function recordPerformances(int $matchId, array $performancesData): bool {
        $stmt = $this->db->prepare("
            INSERT INTO player_performances (
                match_id, player_id, match_rating, goals, assists,
                yellow_card, red_card, minutes_played
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($performancesData as $performance) {
            // Insert performance
            $stmt->execute([
                $matchId,
                $performance['player_id'],
                $performance['match_rating'] ?? 7.0,
                $performance['goals'] ?? 0,
                $performance['assists'] ?? 0,
                $performance['yellow_card'] ?? 0,
                $performance['red_card'] ?? 0,
                $performance['minutes_played'] ?? 90
            ]);
            
            // Update player stats
            $this->playerService->updateStatsAfterMatch(
                $performance['player_id'],
                $performance
            );
        }
        
        return true;
    }
    
    /**
     * Calculate form guide
     */
    public function calculateFormGuide(int $saveId, int $limit = 5): array {
        $matches = $this->repository->getFormGuide($saveId, $limit);
        
        $form = [];
        foreach ($matches as $match) {
            $form[] = [
                'result' => $match['result'],
                'opponent' => $match['opponent'],
                'score' => $match['goals_for'] . '-' . $match['goals_against'],
                'date' => $match['match_date']
            ];
        }
        
        return $form;
    }
    
    /**
     * Get home/away statistics with win percentages
     */
    public function getHomeAwayStats(int $saveId): array {
        $stats = $this->repository->getHomeAwayStats($saveId);
        
        foreach ($stats as $venue => &$data) {
            if (!empty($data) && $data['played'] > 0) {
                $data['win_percentage'] = round(($data['wins'] / $data['played']) * 100, 1);
                $data['points'] = ($data['wins'] * 3) + $data['draws'];
                $data['goal_difference'] = $data['goals_for'] - $data['goals_against'];
            }
        }
        
        return $stats;
    }
    
    /**
     * Get overall season statistics
     */
    public function getSeasonStats(int $saveId): array {
        $homeAway = $this->getHomeAwayStats($saveId);
        
        $overall = [
            'played' => 0,
            'wins' => 0,
            'draws' => 0,
            'losses' => 0,
            'goals_for' => 0,
            'goals_against' => 0
        ];
        
        foreach ($homeAway as $stats) {
            if (!empty($stats)) {
                $overall['played'] += $stats['played'];
                $overall['wins'] += $stats['wins'];
                $overall['draws'] += $stats['draws'];
                $overall['losses'] += $stats['losses'];
                $overall['goals_for'] += $stats['goals_for'];
                $overall['goals_against'] += $stats['goals_against'];
            }
        }
        
        if ($overall['played'] > 0) {
            $overall['win_percentage'] = round(($overall['wins'] / $overall['played']) * 100, 1);
            $overall['points'] = ($overall['wins'] * 3) + $overall['draws'];
            $overall['goal_difference'] = $overall['goals_for'] - $overall['goals_against'];
        }
        
        return [
            'overall' => $overall,
            'home' => $homeAway['home'] ?? [],
            'away' => $homeAway['away'] ?? []
        ];
    }
}

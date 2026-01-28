<?php
namespace FC25Manager\Analytics;

use FC25Manager\Player\PlayerRepository;
use FC25Manager\Database\Connection;
use PDO;

/**
 * Player Analytics Service
 * Advanced analytics and statistics for player performance
 */
class PlayerAnalytics {
    private PlayerRepository $playerRepo;
    private PDO $db;
    
    public function __construct() {
        $this->playerRepo = new PlayerRepository();
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Get player performance trend (last N matches)
     */
    public function getPerformanceTrend(int $playerId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT 
                pp.match_rating,
                pp.goals,
                pp.assists,
                pp.minutes_played,
                m.opponent,
                m.match_date,
                m.result,
                m.home_away,
                c.competition_name
            FROM player_performances pp
            JOIN matches m ON pp.match_id = m.match_id
            LEFT JOIN competitions c ON m.competition_id = c.competition_id
            WHERE pp.player_id = ?
            ORDER BY m.match_date DESC
            LIMIT ?
        ");
        $stmt->execute([$playerId, $limit]);
        return array_reverse($stmt->fetchAll());
    }
    
    /**
     * Get player form history over time
     */
    public function getFormHistory(int $playerId, int $limit = 20): array {
        $stmt = $this->db->prepare("
            SELECT 
                DATE(m.match_date) as date,
                pp.match_rating as rating,
                m.opponent
            FROM player_performances pp
            JOIN matches m ON pp.match_id = m.match_id
            WHERE pp.player_id = ?
            ORDER BY m.match_date ASC
            LIMIT ?
        ");
        $stmt->execute([$playerId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get comprehensive player statistics
     */
    public function getPlayerStats(int $playerId): array {
        $player = $this->playerRepo->findById($playerId);
        
        if (!$player) {
            return [];
        }
        
        // Calculate additional metrics
        $gamesPlayed = $player['games_played'] ?: 1;
        
        return [
            'basic' => $player,
            'metrics' => [
                'goals_per_game' => round($player['goals'] / $gamesPlayed, 2),
                'assists_per_game' => round($player['assists'] / $gamesPlayed, 2),
                'minutes_per_game' => round($player['total_minutes'] / $gamesPlayed, 0),
                'goal_contribution' => $player['goals'] + $player['assists'],
                'contribution_per_game' => round(($player['goals'] + $player['assists']) / $gamesPlayed, 2)
            ],
            'ratings' => [
                'average' => $player['average_rating'],
                'form' => $player['form_rating'],
                'bench_score' => $player['bench_score']
            ]
        ];
    }
    
    /**
     * Compare multiple players
     */
    public function comparePlayers(array $playerIds): array {
        if (empty($playerIds)) {
            return [];
        }
        
        $placeholders = implode(',', array_fill(0, count($playerIds), '?'));
        
        $stmt = $this->db->prepare("
            SELECT 
                p.player_id,
                p.player_name,
                p.position,
                p.age,
                p.overall_rating,
                p.form_rating,
                p.average_rating,
                p.goals,
                p.assists,
                p.games_played,
                p.total_minutes,
                p.yellow_cards,
                p.red_cards,
                ROUND(p.goals / NULLIF(p.games_played, 0), 2) as goals_per_game,
                ROUND(p.assists / NULLIF(p.games_played, 0), 2) as assists_per_game,
                ROUND((p.goals + p.assists) / NULLIF(p.games_played, 0), 2) as contributions_per_game
            FROM players p
            WHERE p.player_id IN ($placeholders)
        ");
        $stmt->execute($playerIds);
        return $stmt->fetchAll();
    }
    
    /**
     * Get player milestones and achievements
     */
    public function getMilestones(int $playerId): array {
        $player = $this->playerRepo->findById($playerId);
        
        if (!$player) {
            return [];
        }
        
        $milestones = [];
        
        // Goals milestones
        if ($player['goals'] >= 10) {
            $milestones[] = [
                'icon' => '⚽',
                'title' => 'Double Figures',
                'description' => '10+ Goals',
                'category' => 'goals'
            ];
        }
        if ($player['goals'] >= 20) {
            $milestones[] = [
                'icon' => '🔥',
                'title' => 'Prolific Scorer',
                'description' => '20+ Goals',
                'category' => 'goals'
            ];
        }
        if ($player['goals'] >= 50) {
            $milestones[] = [
                'icon' => '👑',
                'title' => 'Half Century',
                'description' => '50+ Goals',
                'category' => 'goals'
            ];
        }
        if ($player['goals'] >= 100) {
            $milestones[] = [
                'icon' => '🏆',
                'title' => 'Centurion',
                'description' => '100+ Goals',
                'category' => 'goals'
            ];
        }
        
        // Assists milestones
        if ($player['assists'] >= 10) {
            $milestones[] = [
                'icon' => '🎯',
                'title' => 'Playmaker',
                'description' => '10+ Assists',
                'category' => 'assists'
            ];
        }
        if ($player['assists'] >= 25) {
            $milestones[] = [
                'icon' => '🌟',
                'title' => 'Master Creator',
                'description' => '25+ Assists',
                'category' => 'assists'
            ];
        }
        
        // Appearances milestones
        if ($player['games_played'] >= 50) {
            $milestones[] = [
                'icon' => '🎖️',
                'title' => 'Veteran',
                'description' => '50+ Appearances',
                'category' => 'appearances'
            ];
        }
        if ($player['games_played'] >= 100) {
            $milestones[] = [
                'icon' => '💯',
                'title' => 'Century',
                'description' => '100+ Appearances',
                'category' => 'appearances'
            ];
        }
        
        // Rating milestones
        if ($player['average_rating'] >= 7.5) {
            $milestones[] = [
                'icon' => '⭐',
                'title' => 'Consistent Performer',
                'description' => '7.5+ Average Rating',
                'category' => 'rating'
            ];
        }
        if ($player['average_rating'] >= 8.0) {
            $milestones[] = [
                'icon' => '🌟',
                'title' => 'World Class',
                'description' => '8.0+ Average Rating',
                'category' => 'rating'
            ];
        }
        if ($player['average_rating'] >= 8.5) {
            $milestones[] = [
                'icon' => '👑',
                'title' => 'Elite',
                'description' => '8.5+ Average Rating',
                'category' => 'rating'
            ];
        }
        
        // Form milestones
        if ($player['form_rating'] >= 8.0) {
            $milestones[] = [
                'icon' => '🔥',
                'title' => 'On Fire',
                'description' => 'Excellent Current Form',
                'category' => 'form'
            ];
        }
        
        return $milestones;
    }
    
    /**
     * Get player's best and worst performances
     */
    public function getPerformanceExtremes(int $playerId): array {
        $stmt = $this->db->prepare("
            SELECT 
                pp.match_rating,
                pp.goals,
                pp.assists,
                m.opponent,
                m.match_date,
                m.result
            FROM player_performances pp
            JOIN matches m ON pp.match_id = m.match_id
            WHERE pp.player_id = ?
            ORDER BY pp.match_rating DESC
            LIMIT 1
        ");
        $stmt->execute([$playerId]);
        $best = $stmt->fetch();
        
        $stmt = $this->db->prepare("
            SELECT 
                pp.match_rating,
                pp.goals,
                pp.assists,
                m.opponent,
                m.match_date,
                m.result
            FROM player_performances pp
            JOIN matches m ON pp.match_id = m.match_id
            WHERE pp.player_id = ?
            ORDER BY pp.match_rating ASC
            LIMIT 1
        ");
        $stmt->execute([$playerId]);
        $worst = $stmt->fetch();
        
        return [
            'best' => $best ?: null,
            'worst' => $worst ?: null
        ];
    }
    
    /**
     * Get position-specific rankings
     */
    public function getPositionRanking(int $playerId, int $saveId): array {
        $player = $this->playerRepo->findById($playerId);
        
        if (!$player) {
            return [];
        }
        
        // Rank by average rating in position
        $stmt = $this->db->prepare("
            SELECT COUNT(*) + 1 as rank
            FROM players
            WHERE save_id = ? 
            AND position = ? 
            AND is_active = 1
            AND average_rating > ?
        ");
        $stmt->execute([$saveId, $player['position'], $player['average_rating']]);
        $ratingRank = $stmt->fetchColumn();
        
        // Rank by goals in position (for attackers)
        $stmt = $this->db->prepare("
            SELECT COUNT(*) + 1 as rank
            FROM players
            WHERE save_id = ? 
            AND position = ? 
            AND is_active = 1
            AND goals > ?
        ");
        $stmt->execute([$saveId, $player['position'], $player['goals']]);
        $goalsRank = $stmt->fetchColumn();
        
        return [
            'rating_rank' => (int)$ratingRank,
            'goals_rank' => (int)$goalsRank,
            'position' => $player['position']
        ];
    }
}

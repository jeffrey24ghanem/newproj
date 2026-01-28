<?php
namespace FC25Manager\Achievement;

use PDO;

class AchievementEngine {
    private PDO $db;
    private AchievementRepository $achievementRepo;
    
    public function __construct() {
        $this->db = getDB();
        $this->achievementRepo = new AchievementRepository();
    }
    
    /**
     * Check all achievements for a save and unlock any that are earned
     */
    public function checkAllAchievements(int $saveId): array {
        $unlocked = [];
        
        // Get season stats
        $stats = $this->getSeasonStats($saveId);
        $careerStats = $this->getCareerStats($saveId);
        
        // Check season achievements
        if ($stats['points'] >= 100) {
            $unlocked[] = $this->unlock($saveId, 'centurion');
        }
        
        if ($stats['losses'] == 0 && $stats['played'] >= 38) {
            $unlocked[] = $this->unlock($saveId, 'invincibles');
        }
        
        if ($stats['wins'] == $stats['played'] && $stats['played'] >= 38) {
            $unlocked[] = $this->unlock($saveId, 'perfect_season');
        }
        
        if ($stats['goals_for'] >= 100) {
            $unlocked[] = $this->unlock($saveId, 'goal_fest');
        }
        
        // Check match streaks
        if ($stats['win_streak'] >= 5) {
            $unlocked[] = $this->unlock($saveId, 'win_streak_5');
        }
        
        if ($stats['win_streak'] >= 10) {
            $unlocked[] = $this->unlock($saveId, 'win_streak_10');
        }
        
        if ($stats['clean_sheet_streak'] >= 5) {
            $unlocked[] = $this->unlock($saveId, 'clean_sweep');
        }
        
        if ($stats['clean_sheets'] >= 15) {
            $unlocked[] = $this->unlock($saveId, 'clean_sheet_king');
        }
        
        // Check career milestones
        if ($careerStats['total_wins'] >= 1) {
            $unlocked[] = $this->unlock($saveId, 'first_win');
        }
        
        if ($careerStats['total_wins'] >= 50) {
            $unlocked[] = $this->unlock($saveId, 'fifty_wins');
        }
        
        if ($careerStats['total_games'] >= 100) {
            $unlocked[] = $this->unlock($saveId, 'hundred_games');
        }
        
        if ($careerStats['seasons'] >= 1) {
            $unlocked[] = $this->unlock($saveId, 'first_season');
        }
        
        if ($careerStats['seasons'] >= 10) {
            $unlocked[] = $this->unlock($saveId, 'veteran');
        }
        
        if ($careerStats['seasons'] >= 20) {
            $unlocked[] = $this->unlock($saveId, 'legend');
        }
        
        // Check player achievements
        $players = $this->getPlayers($saveId);
        foreach ($players as $player) {
            if ($player['goals'] >= 100) {
                $unlocked[] = $this->unlock($saveId, 'goal_machine');
            }
            
            if ($player['assists'] >= 50) {
                $unlocked[] = $this->unlock($saveId, 'assist_master');
            }
            
            if (($player['average_rating'] ?? 0) >= 7.5 && $player['games_played'] >= 20) {
                $unlocked[] = $this->unlock($saveId, 'mr_consistent');
            }
        }
        
        // Check trophy achievements
        $trophyRepo = new TrophyRepository();
        $trophies = $trophyRepo->getTrophies($saveId);
        
        $hasLeague = false;
        $hasCup = false;
        $hasEurope = false;
        
        foreach ($trophies as $trophy) {
            if ($trophy['trophy_type'] === 'league') $hasLeague = true;
            if ($trophy['trophy_type'] === 'cup_domestic') $hasCup = true;
            if ($trophy['trophy_type'] === 'cup_european') $hasEurope = true;
        }
        
        if ($hasLeague) $unlocked[] = $this->unlock($saveId, 'winner_league');
        if ($hasCup) $unlocked[] = $this->unlock($saveId, 'winner_domestic_cup');
        if ($hasEurope) $unlocked[] = $this->unlock($saveId, 'winner_ucl');
        
        if ($hasLeague && $hasCup && $hasEurope) {
            $unlocked[] = $this->unlock($saveId, 'treble_winner');
        }

        // Filter out nulls and return unique achievements
        return array_values(array_filter(array_unique($unlocked, SORT_REGULAR)));
    }
    
    /**
     * Unlock an achievement
     */
    private function unlock(int $saveId, string $achievementKey): ?array {
        $achievement = $this->achievementRepo->findByKey($achievementKey);
        if (!$achievement) {
            return null;
        }
        
        // Check if already unlocked
        $existing = $this->achievementRepo->getUserAchievement($saveId, $achievement['achievement_id']);
        if ($existing && $existing['unlocked']) {
            return null;
        }
        
        // Unlock achievement
        $this->achievementRepo->unlock($saveId, $achievement['achievement_id']);
        
        // Create notification
        $this->createNotification($saveId, $achievement['achievement_id']);
        
        return $achievement;
    }
    
    /**
     * Create notification for unlocked achievement
     */
    private function createNotification(int $saveId, int $achievementId): void {
        $stmt = $this->db->prepare("
            INSERT INTO achievement_notifications (save_id, achievement_id)
            VALUES (?, ?)
        ");
        $stmt->execute([$saveId, $achievementId]);
    }
    
    /**
     * Get season statistics
     */
    private function getSeasonStats(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as played,
                SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN result = 'draw' THEN 1 ELSE 0 END) as draws,
                SUM(CASE WHEN result = 'loss' THEN 1 ELSE 0 END) as losses,
                SUM(team_score) as goals_for,
                SUM(opponent_score) as goals_against,
                SUM(CASE WHEN result = 'win' THEN 3 WHEN result = 'draw' THEN 1 ELSE 0 END) as points,
                SUM(CASE WHEN opponent_score = 0 AND result IS NOT NULL THEN 1 ELSE 0 END) as clean_sheets
            FROM matches 
            WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'
        ");
        $stmt->execute([$saveId]);
        $stats = $stmt->fetch();
        
        // Calculate streaks
        $stats['win_streak'] = $this->getCurrentWinStreak($saveId);
        $stats['clean_sheet_streak'] = $this->getCurrentCleanSheetStreak($saveId);
        
        return $stats;
    }
    
    /**
     * Get career statistics
     */
    private function getCareerStats(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_games,
                SUM(CASE WHEN result = 'win' THEN 1 ELSE 0 END) as total_wins
            FROM matches 
            WHERE save_id = ? AND result IS NOT NULL
        ");
        $stmt->execute([$saveId]);
        $stats = $stmt->fetch();
        
        // Default to 1 season (can be enhanced later with actual season tracking)
        $stats['seasons'] = $stats['total_games'] > 0 ? 1 : 0;
        
        return $stats;
    }
    
    /**
     * Get current win streak
     */
    private function getCurrentWinStreak(int $saveId): int {
        $stmt = $this->db->prepare("
            SELECT result FROM matches 
            WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'
            ORDER BY match_date DESC 
            LIMIT 20
        ");
        $stmt->execute([$saveId]);
        $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $streak = 0;
        foreach ($results as $result) {
            if ($result === 'win') {
                $streak++;
            } else {
                break;
            }
        }
        
        return $streak;
    }
    
    /**
     * Get current clean sheet streak
     */
    private function getCurrentCleanSheetStreak(int $saveId): int {
        $stmt = $this->db->prepare("
            SELECT opponent_score, result FROM matches 
            WHERE save_id = ? AND result IS NOT NULL AND result != 'pending'
            ORDER BY match_date DESC 
            LIMIT 20
        ");
        $stmt->execute([$saveId]);
        $matches = $stmt->fetchAll();
        
        $streak = 0;
        foreach ($matches as $match) {
            if ($match['opponent_score'] == 0 && $match['result'] === 'win') {
                $streak++;
            } else {
                break;
            }
        }
        
        return $streak;
    }
    
    /**
     * Get players for achievement checking
     */
    private function getPlayers(int $saveId): array {
        $stmt = $this->db->prepare("SELECT * FROM players WHERE save_id = ?");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
}

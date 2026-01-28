<?php
namespace FC25Manager\Achievement;

use PDO;

class AchievementRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Find achievement by key
     */
    public function findByKey(string $key): ?array {
        $stmt = $this->db->prepare("SELECT * FROM achievements WHERE achievement_key = ? LIMIT 1");
        $stmt->execute([$key]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Get all achievements
     */
    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM achievements ORDER BY category ASC, points DESC");
        return $stmt->fetchAll();
    }
    
    /**
     * Get achievements by category
     */
    public function findByCategory(string $category): array {
        $stmt = $this->db->prepare("SELECT * FROM achievements WHERE category = ? ORDER BY points DESC");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get user achievement progress
     */
    public function getUserAchievement(int $saveId, int $achievementId): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM user_achievements 
            WHERE save_id = ? AND achievement_id = ? 
            LIMIT 1
        ");
        $stmt->execute([$saveId, $achievementId]);
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Get all user achievements with details
     */
    public function getUserAchievements(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT a.*, ua.unlocked, ua.unlocked_at, ua.progress
            FROM achievements a
            LEFT JOIN user_achievements ua ON a.achievement_id = ua.achievement_id AND ua.save_id = ?
            ORDER BY ua.unlocked DESC, a.category ASC, a.points DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Unlock achievement for user
     */
    public function unlock(int $saveId, int $achievementId): void {
        $stmt = $this->db->prepare("
            INSERT INTO user_achievements (save_id, achievement_id, unlocked, unlocked_at)
            VALUES (?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE unlocked = 1, unlocked_at = NOW()
        ");
        $stmt->execute([$saveId, $achievementId]);
    }
    
    /**
     * Get unlocked count for save
     */
    public function getUnlockedCount(int $saveId): int {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM user_achievements 
            WHERE save_id = ? AND unlocked = 1
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Get total points for save
     */
    public function getTotalPoints(int $saveId): int {
        $stmt = $this->db->prepare("
            SELECT SUM(a.points) 
            FROM user_achievements ua
            JOIN achievements a ON ua.achievement_id = a.achievement_id
            WHERE ua.save_id = ? AND ua.unlocked = 1
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchColumn() ?: 0;
    }
    
    /**
     * Get unread notifications
     */
    public function getUnreadNotifications(int $saveId): array {
        $stmt = $this->db->prepare("
            SELECT n.*, a.name, a.icon, a.rarity
            FROM achievement_notifications n
            JOIN achievements a ON n.achievement_id = a.achievement_id
            WHERE n.save_id = ? AND n.is_read = 0
            ORDER BY n.created_at DESC
        ");
        $stmt->execute([$saveId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Mark notification as read
     */
    public function markNotificationRead(int $notificationId): void {
        $stmt = $this->db->prepare("UPDATE achievement_notifications SET is_read = 1 WHERE notification_id = ?");
        $stmt->execute([$notificationId]);
    }
}

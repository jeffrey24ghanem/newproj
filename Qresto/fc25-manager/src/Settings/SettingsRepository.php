<?php
namespace FC25Manager\Settings;

use PDO;

class SettingsRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Get a setting value
     */
    public function get(int $userId, string $key, string $default = ''): string {
        $stmt = $this->db->prepare("SELECT setting_value FROM user_settings WHERE user_id = ? AND setting_key = ?");
        $stmt->execute([$userId, $key]);
        return $stmt->fetchColumn() ?: $default;
    }
    
    /**
     * Save a setting
     */
    public function set(int $userId, string $key, string $value): bool {
        $stmt = $this->db->prepare("
            INSERT INTO user_settings (user_id, setting_key, setting_value)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        return $stmt->execute([$userId, $key, $value]);
    }
    
    /**
     * Get Gemini API Key
     */
    public function getGeminiKey(int $userId): string {
        return $this->get($userId, 'gemini_api_key');
    }
    
    /**
     * Get Gemini Model
     */
    public function getGeminiModel(int $userId): string {
        return $this->get($userId, 'gemini_model', 'gemini-1.5-flash');
    }
}

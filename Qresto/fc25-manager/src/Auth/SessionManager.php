<?php
namespace FC25Manager\Auth;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Session Manager
 */
class SessionManager {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    public function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    public function regenerateId(): void {
        session_regenerate_id(true);
    }
    
    public function set(string $key, $value): void {
        $_SESSION[$key] = $value;
    }
    
    public function get(string $key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    public function has(string $key): bool {
        return isset($_SESSION[$key]);
    }
    
    public function remove(string $key): void {
        unset($_SESSION[$key]);
    }
    
    public function destroy(): void {
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        session_destroy();
    }
    
    public function isLoggedIn(): bool {
        return $this->has('user_id') && !empty($this->get('user_id'));
    }
    
    public function getUserId(): ?int {
        return $this->get('user_id');
    }
    
    public function setUserId(int $userId): void {
        $this->set('user_id', $userId);
    }
    
    public function updateLastLogin(int $userId, string $ipAddress): void {
        $stmt = $this->db->prepare("
            UPDATE users
            SET last_login = NOW(), last_login_ip = ?
            WHERE user_id = ?
        ");
        $stmt->execute([$ipAddress, $userId]);
    }
}

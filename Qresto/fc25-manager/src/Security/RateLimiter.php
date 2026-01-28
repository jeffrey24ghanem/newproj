<?php
namespace FC25Manager\Security;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Login Rate Limiter
 */
class RateLimiter {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    public function isBlocked(string $username, string $ipAddress): bool {
        $cutoffTime = date('Y-m-d H:i:s', strtotime('-' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as attempts
            FROM login_attempts
            WHERE (username = ? OR ip_address = ?)
            AND attempted_at > ?
            AND success = 0
        ");
        $stmt->execute([$username, $ipAddress, $cutoffTime]);
        $result = $stmt->fetch();
        
        return $result['attempts'] >= LOGIN_MAX_ATTEMPTS;
    }
    
    public function recordAttempt(string $username, string $ipAddress, bool $success): void {
        $stmt = $this->db->prepare("
            INSERT INTO login_attempts (username, ip_address, success, attempted_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$username, $ipAddress, $success ? 1 : 0]);
    }
    
    public function clearAttempts(string $username, string $ipAddress): void {
        $stmt = $this->db->prepare("
            DELETE FROM login_attempts
            WHERE username = ? OR ip_address = ?
        ");
        $stmt->execute([$username, $ipAddress]);
    }
    
    public function getRemainingAttempts(string $username, string $ipAddress): int {
        $cutoffTime = date('Y-m-d H:i:s', strtotime('-' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as attempts
            FROM login_attempts
            WHERE (username = ? OR ip_address = ?)
            AND attempted_at > ?
            AND success = 0
        ");
        $stmt->execute([$username, $ipAddress, $cutoffTime]);
        $result = $stmt->fetch();
        
        return max(0, LOGIN_MAX_ATTEMPTS - $result['attempts']);
    }
    
    public function getBlockedUntil(string $username, string $ipAddress): ?string {
        $cutoffTime = date('Y-m-d H:i:s', strtotime('-' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
        
        $stmt = $this->db->prepare("
            SELECT MAX(attempted_at) as last_attempt
            FROM login_attempts
            WHERE (username = ? OR ip_address = ?)
            AND attempted_at > ?
            AND success = 0
        ");
        $stmt->execute([$username, $ipAddress, $cutoffTime]);
        $result = $stmt->fetch();
        
        if ($result['last_attempt']) {
            return date('Y-m-d H:i:s', strtotime($result['last_attempt'] . ' +' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
        }
        
        return null;
    }
}

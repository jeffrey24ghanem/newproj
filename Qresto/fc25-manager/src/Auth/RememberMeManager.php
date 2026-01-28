<?php
namespace FC25Manager\Auth;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Remember Me Token Manager
 */
class RememberMeManager {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    public function createToken(int $userId): array {
        // Generate selector and validator
        $selector = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $validator);
        
        // Calculate expiry
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . REMEMBER_ME_DAYS . ' days'));
        
        // Store in database
        $stmt = $this->db->prepare("
            INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $selector, $tokenHash, $expiresAt]);
        
        // Return combined token for cookie
        return [
            'selector' => $selector,
            'validator' => $validator,
            'token' => $selector . ':' . $validator
        ];
    }
    
    public function validateToken(string $token): ?int {
        $parts = explode(':', $token);
        if (count($parts) !== 2) {
            return null;
        }
        
        [$selector, $validator] = $parts;
        
        // Fetch token from database
        $stmt = $this->db->prepare("
            SELECT user_id, token_hash, expires_at
            FROM remember_tokens
            WHERE selector = ? AND expires_at > NOW()
        ");
        $stmt->execute([$selector]);
        $tokenData = $stmt->fetch();
        
        if (!$tokenData) {
            return null;
        }
        
        // Verify token hash
        $validatorHash = hash('sha256', $validator);
        if (!hash_equals($tokenData['token_hash'], $validatorHash)) {
            // Invalid token - delete it
            $this->deleteToken($selector);
            return null;
        }
        
        return (int)$tokenData['user_id'];
    }
    
    public function deleteToken(string $selector): void {
        $stmt = $this->db->prepare("DELETE FROM remember_tokens WHERE selector = ?");
        $stmt->execute([$selector]);
    }
    
    public function deleteAllUserTokens(int $userId): void {
        $stmt = $this->db->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    public function cleanExpiredTokens(): void {
        $stmt = $this->db->prepare("DELETE FROM remember_tokens WHERE expires_at < NOW()");
        $stmt->execute();
    }
    
    public function setCookie(string $token): void {
        $expires = time() + (REMEMBER_ME_DAYS * 24 * 60 * 60);
        setcookie(
            'remember_me',
            $token,
            [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'httponly' => true,
                'samesite' => 'Strict'
            ]
        );
    }
    
    public function deleteCookie(): void {
        setcookie(
            'remember_me',
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'httponly' => true,
                'samesite' => 'Strict'
            ]
        );
    }
}

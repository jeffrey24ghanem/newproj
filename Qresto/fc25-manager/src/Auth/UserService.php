<?php
namespace FC25Manager\Auth;

use FC25Manager\Database\Connection;
use FC25Manager\Security\RateLimiter;
use PDO;

/**
 * User Service - Authentication Logic
 */
class UserService {
    private PDO $db;
    private SessionManager $session;
    private RateLimiter $rateLimiter;
    private RememberMeManager $rememberMe;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
        $this->session = new SessionManager();
        $this->rateLimiter = new RateLimiter();
        $this->rememberMe = new RememberMeManager();
    }
    
    public function register(string $username, string $email, string $password): array {
        // Validate input
        if (strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username must be 3-50 characters'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email address'];
        }
        
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        // Check if username exists
        $stmt = $this->db->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username already exists'];
        }
        
        // Check if email exists
        $stmt = $this->db->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Hash password with bcrypt
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        
        // Insert user
        $stmt = $this->db->prepare("
            INSERT INTO users (username, email, password_hash, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        
        try {
            $stmt->execute([$username, $email, $hashedPassword]);
            $userId = (int)$this->db->lastInsertId();
            
            return [
                'success' => true,
                'message' => 'Registration successful',
                'user_id' => $userId
            ];
        } catch (\PDOException $e) {
            error_log('Registration error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    
    public function login(string $username, string $password, bool $rememberMe = false): array {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        // Check rate limiting
        if ($this->rateLimiter->isBlocked($username, $ipAddress)) {
            $blockedUntil = $this->rateLimiter->getBlockedUntil($username, $ipAddress);
            return [
                'success' => false,
                'message' => 'Too many failed attempts. Try again at ' . date('H:i', strtotime($blockedUntil))
            ];
        }
        
        // Fetch user
        $stmt = $this->db->prepare("
            SELECT user_id, username, password_hash, email
            FROM users
            WHERE username = ?
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $this->rateLimiter->recordAttempt($username, $ipAddress, false);
            $remaining = $this->rateLimiter->getRemainingAttempts($username, $ipAddress);
            return [
                'success' => false,
                'message' => "Invalid credentials. {$remaining} attempts remaining."
            ];
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->rateLimiter->recordAttempt($username, $ipAddress, false);
            $remaining = $this->rateLimiter->getRemainingAttempts($username, $ipAddress);
            return [
                'success' => false,
                'message' => "Invalid credentials. {$remaining} attempts remaining."
            ];
        }
        
        // Check if password needs rehashing (if cost changed)
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
            $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->execute([$newHash, $user['user_id']]);
        }
        
        // Successful login
        $this->rateLimiter->recordAttempt($username, $ipAddress, true);
        $this->rateLimiter->clearAttempts($username, $ipAddress);
        
        // Start session
        $this->session->start();
        $this->session->regenerateId();
        $this->session->setUserId($user['user_id']);
        $this->session->updateLastLogin($user['user_id'], $ipAddress);
        
        // Handle remember me
        if ($rememberMe) {
            $token = $this->rememberMe->createToken($user['user_id']);
            $this->rememberMe->setCookie($token['token']);
        }
        
        // Check if user has club
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as count
            FROM career_saves
            WHERE user_id = ?
        ");
        $stmt->execute([$user['user_id']]);
        $hasClub = $stmt->fetchColumn() > 0;
        
        return [
            'success' => true,
            'message' => 'Login successful',
            'has_club' => $hasClub,
            'user' => [
                'user_id' => $user['user_id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ];
    }
    
    public function logout(): void {
        $this->session->start();
        
        // Delete remember me token if exists
        if (isset($_COOKIE['remember_me'])) {
            $parts = explode(':', $_COOKIE['remember_me']);
            if (count($parts) === 2) {
                $this->rememberMe->deleteToken($parts[0]);
            }
            $this->rememberMe->deleteCookie();
        }
        
        $this->session->destroy();
    }
    
    public function checkRememberMe(): ?int {
        if (!isset($_COOKIE['remember_me'])) {
            return null;
        }
        
        $userId = $this->rememberMe->validateToken($_COOKIE['remember_me']);
        
        if ($userId) {
            // Auto-login
            $this->session->start();
            $this->session->regenerateId();
            $this->session->setUserId($userId);
            
            // Refresh token
            $this->rememberMe->deleteToken(explode(':', $_COOKIE['remember_me'])[0]);
            $newToken = $this->rememberMe->createToken($userId);
            $this->rememberMe->setCookie($newToken['token']);
            
            return $userId;
        }
        
        // Invalid token - clear cookie
        $this->rememberMe->deleteCookie();
        return null;
    }
    
    public function getCurrentUser(): ?array {
        $this->session->start();
        
        if (!$this->session->isLoggedIn()) {
            return null;
        }
        
        $userId = $this->session->getUserId();
        $stmt = $this->db->prepare("
            SELECT user_id, username, email, created_at, last_login
            FROM users
            WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        
        return $stmt->fetch() ?: null;
    }
}

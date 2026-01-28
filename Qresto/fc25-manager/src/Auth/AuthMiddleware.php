<?php
namespace FC25Manager\Auth;

use FC25Manager\Auth\SessionManager;
use FC25Manager\Auth\UserService;

/**
 * Authentication Middleware
 */
class AuthMiddleware {
    private SessionManager $session;
    private UserService $userService;
    
    public function __construct() {
        $this->session = new SessionManager();
        $this->userService = new UserService();
    }
    
    public function requireLogin(): void {
        $this->session->start();
        
        // Check remember me if not logged in
        if (!$this->session->isLoggedIn()) {
            $this->userService->checkRememberMe();
        }
        
        // If still not logged in, redirect
        if (!$this->session->isLoggedIn()) {
            header('Location: ../index.php');
            exit;
        }
    }
    
    public function getCurrentUser(): ?array {
        return $this->userService->getCurrentUser();
    }
    
    public function getActiveSave(): ?array {
        $this->session->start();
        
        if (!$this->session->isLoggedIn()) {
            return null;
        }
        
        $db = \FC25Manager\Database\Connection::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT cs.*, c.club_name, c.primary_color, c.secondary_color,
                   l.league_name, l.country
            FROM career_saves cs
            JOIN clubs c ON cs.club_id = c.club_id
            JOIN leagues l ON c.league_id = l.league_id
            WHERE cs.user_id = ? AND cs.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$this->session->getUserId()]);
        
        return $stmt->fetch() ?: null;
    }
}

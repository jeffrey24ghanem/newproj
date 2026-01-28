<?php
namespace FC25Manager\Security;

/**
 * CSRF Protection
 */
class CsrfProtection {
    private const TOKEN_NAME = 'csrf_token';
    
    public static function generateToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::TOKEN_NAME])) {
            $_SESSION[self::TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION[self::TOKEN_NAME];
    }
    
    public static function validateToken(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[self::TOKEN_NAME]) || $token === null) {
            return false;
        }
        
        return hash_equals($_SESSION[self::TOKEN_NAME], $token);
    }
    
    public static function tokenField(): string {
        $token = self::generateToken();
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::TOKEN_NAME,
            htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
        );
    }
    
    public static function getTokenName(): string {
        return self::TOKEN_NAME;
    }
}

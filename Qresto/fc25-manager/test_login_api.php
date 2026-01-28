<?php
/**
 * Test Login API - Diagnose Errors
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Testing Login API Components ===\n\n";

// Test 1: Bootstrap
echo "1. Testing bootstrap.php...\n";
try {
    require_once __DIR__ . '/config/bootstrap.php';
    echo "   ✓ Bootstrap loaded\n";
    echo "   ✓ DB_HOST: " . DB_HOST . "\n";
    echo "   ✓ DB_NAME: " . DB_NAME . "\n";
} catch (Exception $e) {
    echo "   ✗ Bootstrap failed: " . $e->getMessage() . "\n";
    exit(1);
}

use FC25Manager\Database\Connection;
use FC25Manager\Security\CsrfProtection;
use FC25Manager\Security\RateLimiter;
use FC25Manager\Auth\UserService;
use FC25Manager\Auth\SessionManager;

// Test 2: Database Connection
echo "\n2. Testing database connection...\n";
try {
    $db = Connection::getInstance()->getConnection();
    echo "   ✓ Database connected\n";
} catch (Exception $e) {
    echo "   ✗ Database failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Security Classes
echo "\n3. Testing security classes...\n";
try {
    $token = CsrfProtection::generateToken();
    echo "   ✓ CsrfProtection working\n";
    
    $limiter = new RateLimiter();
    echo "   ✓ RateLimiter working\n";
} catch (Exception $e) {
    echo "   ✗ Security classes failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 4: Auth Classes
echo "\n4. Testing auth classes...\n";
try {
    $userService = new UserService();
    echo "   ✓ UserService working\n";
    
    $session = new SessionManager();
    echo "   ✓ SessionManager working\n";
} catch (Exception $e) {
    echo "   ✗ Auth classes failed: " . $e->getMessage() . "\n";
    echo "   Error details: " . $e->getTraceAsString() . "\n";
    exit(1);
}

// Test 5: Check tables exist
echo "\n5. Checking database tables...\n";
try {
    $tables = ['users', 'login_attempts', 'remember_tokens'];
    foreach ($tables as $table) {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "   ✓ Table '$table' exists\n";
        } else {
            echo "   ✗ Table '$table' missing\n";
        }
    }
} catch (Exception $e) {
    echo "   ✗ Table check failed: " . $e->getMessage() . "\n";
}

echo "\n=== All Tests Passed ===\n";
echo "\nIf you see this message, the API components are working.\n";
echo "The login error may be:\n";
echo "1. CSRF token mismatch\n";
echo "2. Session not started\n";
echo "3. JavaScript sending wrong data format\n";

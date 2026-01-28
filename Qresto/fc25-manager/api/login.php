<?php
require_once __DIR__ . '/../config/bootstrap.php';

use FC25Manager\Auth\UserService;
use FC25Manager\Security\CsrfProtection;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Validate CSRF token
if (!CsrfProtection::validateToken($_POST[CsrfProtection::getTokenName()] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$rememberMe = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';

if (empty($username) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Username and password required']);
    exit;
}

$userService = new UserService();
$result = $userService->login($username, $password, $rememberMe);

echo json_encode($result);
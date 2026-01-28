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
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'All fields required']);
    exit;
}

$userService = new UserService();
$result = $userService->register($username, $email, $password);

echo json_encode($result);
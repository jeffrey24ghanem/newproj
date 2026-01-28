<?php
/**
 * Helper Functions for Backward Compatibility
 * Bridges old function calls to new architecture
 */

use FC25Manager\Auth\AuthMiddleware;
use FC25Manager\Database\Connection;

function requireLogin(): void {
    $auth = new AuthMiddleware();
    $auth->requireLogin();
}

function isLoggedIn(): bool {
    $auth = new AuthMiddleware();
    return $auth->getCurrentUser() !== null;
}

function getCurrentUser(): ?array {
    $auth = new AuthMiddleware();
    return $auth->getCurrentUser();
}

function getActiveSave(): ?array {
    $auth = new AuthMiddleware();
    return $auth->getActiveSave();
}

function getDB(): PDO {
    return Connection::getInstance()->getConnection();
}

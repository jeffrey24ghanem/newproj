<?php
/**
 * /system/session.php - Session Handling
 * 
 * Purpose: Starts session safely, provides helper functions
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Get current user ID
 */
function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function get_user_rol() {
    return $_SESSION['role_type_id'] ?? null;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Get staff ID (alias for waiter system)
 */
function get_staff_id() {
    return $_SESSION['staff_id'] ?? null;
}

/**
 * Get venue ID
 */
function get_venue_id() {
    return $_SESSION['venue_id'] ?? 1;
}
?>
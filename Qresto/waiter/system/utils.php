<?php
/**
 * /system/utils.php - Utility Helpers
 * 
 * Purpose: Input cleaning, redirects, flash messages
 */

include_once __DIR__ . "/session.php";

/**
 * Clean/sanitize input string
 */
function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Set flash message
 */
function set_flash($message) {
    $_SESSION['flash'] = clean($message);
}

/**
 * Display and clear flash message
 */
function flash_message() {
    if (!empty($_SESSION['flash'])) {
        echo "<div class='alert alert-success'>" . $_SESSION['flash'] . "</div>";
        unset($_SESSION['flash']);
    }
}

/**
 * Format price
 */
function format_price($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Format date/time
 */
function format_datetime($datetime) {
    return date('M j, Y H:i', strtotime($datetime));
}

/**
 * Format time only
 */
function format_time($datetime) {
    return date('H:i', strtotime($datetime));
}
?>
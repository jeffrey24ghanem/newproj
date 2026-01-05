<?php
/**
 * /system/auth.php - Authentication & Role Protection
 * 
 * SHARED FILE - Contains functions from multiple devs
 * 
 * Dev1 Functions:
 * - require_login()
 * 
 * Dev4 Functions:
 * - require_owner()
 * 
 * Dev3 Functions (added below):
 * - require_waiter()
 * - require_kitchen()
 * - require_staff()
 */

include_once __DIR__ . "/session.php";
include_once __DIR__ . "/db.php";

// ============================================
// DEV1 FUNCTIONS (if not already defined)
// ============================================

if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            header('Location: /Qresto/login.php');
            exit();
        }
    }
}

// ============================================
// DEV4 FUNCTIONS (if not already defined)
// ============================================

if (!function_exists('require_owner')) {
    function require_owner() {
        require_login();
        $role = get_user_rol();
        if ($role !== 'owner') {
            header("Location: /Qresto/error.php?type=unauthorized");
            exit();
        }
    }
}

// ============================================
// DEV3 FUNCTIONS - Waiter System
// ============================================

if (!function_exists('require_waiter')) {
    /**
     * Require waiter role
     * Allows: waiter, manager
     */
    function require_waiter() {
        require_login();
        $role = get_user_rol();
        if (!in_array($role, ['waiter', 'manager'])) {
            header("Location: /Qresto/login.php?error=unauthorized");
            exit();
        }
    }
}

if (!function_exists('require_kitchen')) {
    /**
     * Require kitchen role
     */
    function require_kitchen() {
        require_login();
        $role = get_user_rol();
        if ($role !== 'kitchen') {
            header("Location: /Qresto/login.php?error=unauthorized");
            exit();
        }
    }
}

if (!function_exists('require_staff')) {
    /**
     * Require any staff role
     * Allows: waiter, kitchen, manager
     */
    function require_staff() {
        require_login();
        $role = get_user_rol();
        if (!in_array($role, ['waiter', 'kitchen', 'manager'])) {
            header("Location: /Qresto/login.php?error=unauthorized");
            exit();
        }
    }
}
?>
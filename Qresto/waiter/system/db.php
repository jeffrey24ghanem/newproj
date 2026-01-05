<?php
/**
 * /system/db.php - Database Connection
 * 
 * Purpose: Creates a single MySQL connection for the whole system
 * Must be used by all backend logic
 * 
 * Usage: include_once "../system/db.php";
 * 
 * Notes:
 * - Uses $con (global)
 * - UTF-8 enabled
 * - If DB fails → system stops
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'Dq1w2e3r4';  // Your database password
$db_name = 'qresto_db';  // Your database name

// Create connection
$con = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($con->connect_error) {
    die("Database connection failed: " . $con->connect_error);
}

// Set charset to UTF-8
$con->set_charset("utf8mb4");
?>
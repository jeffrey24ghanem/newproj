<?php
/**
 * WAITER BACKEND API FUNCTIONS
 * Place this in /system/waiter.php
 */

/**
 * Check if user is waiter
 */
function is_waiter($user_id) {
    global $con;
    
    $query = "SELECT rt.name as role_name 
              FROM user u 
              JOIN role_type rt ON u.role_type_id = rt.role_type_id 
              WHERE u.user_id = ?";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    
    return ($user && $user['role_name'] === 'waiter');
}

/**
 * Require waiter authentication
 */
function require_waiter() {
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    
    if (!is_waiter($user_id)) {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Access Denied</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 50px; text-align: center; }
                .error-box { background: #ffebee; padding: 30px; border-radius: 10px; max-width: 500px; margin: 0 auto; }
            </style>
        </head>
        <body>
            <div class="error-box">
                <h2>⛔ Access Denied</h2>
                <p>Only waiters can access this page.</p>
                <p><a href="../login.php">Login as Waiter</a> | <a href="../">Go Home</a></p>
            </div>
        </body>
        </html>
        <?php
        exit();
    }
}

/**
 * Get waiter's tables
 */
function get_waiter_tables($user_id) {
    global $con;
    
    $query = "SELECT rt.*, b.name as branch_name 
              FROM restaurant_table rt 
              JOIN branch b ON rt.branch_id = b.branch_id 
              WHERE rt.is_active = 1 
              ORDER BY rt.table_number";
    $result = mysqli_query($con, $query);
    return $result;
}

/**
 * Create new order
 */
function create_order($table_id, $user_id, $branch_id) {
    global $con;
    
    $query = "INSERT INTO `order` (branch_id, table_id, user_id, status_id, created_at) 
              VALUES (?, ?, ?, 1, NOW())";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "iii", $branch_id, $table_id, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        return mysqli_insert_id($con);
    }
    
    return false;
}
?>
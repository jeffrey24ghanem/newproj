<?php
// login_process.php
session_start();
header('Content-Type: application/json');

// Include database connection
require_once '../../../system/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) && $_POST['remember'] == '1';
    
    // Validation
    if (empty($email) || empty($password)) {
        echo json_encode([
            'success' => false,
            'message' => 'Please fill in all fields'
        ]);
        exit();
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email format'
        ]);
        exit();
    }
    
    // Get user from database
    $stmt = $con->prepare("SELECT user_id, name, email, password_hash, role_type_id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password_hash'])) {
            // Set session variables
             $_SESSION['user_id'] = intval($user['user_id']);
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role_type_id'] = $user['role_type_id'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Handle remember me (simple cookie approach - no database table needed)
            if ($remember) {
                // Set cookie for 30 days
                setcookie('remembered_email', $email, time() + (86400 * 30), '/', '', false, true);
            } else {
                // Delete cookie if unchecked
                setcookie('remembered_email', '', time() - 3600, '/');
            }
          
            // Redirect based on role; prefer staff role (waiter/chef) when present
            $basePath = ''; // explicit base path

            // Check staff role
           $staff_role = null;
$staff_branch_id = null;
if (in_array((int)$user['role_type_id'], [3, 4])) {

    $staff_stmt = $con->prepare(
        "SELECT *
         FROM staff
         WHERE email = ?
         AND status = 'active'
         LIMIT 1"
    );

    $staff_stmt->bind_param('s', $user['email']);
    $staff_stmt->execute();

    $staff_res = $staff_stmt->get_result();

    if ($staff_res && $staff_res->num_rows === 1) {
        $staff_row = $staff_res->fetch_assoc();
        $staff_role = $staff_row['role'];
        $staff_branch_id = (int)$staff_row['branch_id'];
        $staff_id = (int)$staff_row['staff_id'];
        $_SESSION['staff_id'] = $staff_id;
    }

    $staff_stmt->close();
}

            if ($staff_role === 'waiter') {
                if ($staff_branch_id) {
                    $_SESSION['branch_id'] = $staff_branch_id;
                }
                $redirect = $basePath . '/waiter/waiter/dashboard.php';
            } elseif ($staff_role === 'chef') {
                if ($staff_branch_id) {
                    $_SESSION['branch_id'] = $staff_branch_id;
                }
                $redirect = $basePath . '/kitchen/ticket.php';
            } else {
                // Fallback to role_type_id mapping
                switch($user['role_type_id']) {
                    case 1: // customer
                        $redirect = $basePath . '/customer/branches_map.php';
                        break;
                    case 2: // restaurant_owner
                        $redirect = $basePath . '/owner/dashboard.php';
                        break;
                    case 3: // waiter
                        $redirect = $basePath . '/waiter/waiter/dashboard.php';
                        break;
                    case 4: // admin
                        // Treat admin as kitchen lead for now
                        $redirect = $basePath . '/kitchen/ticket.php';
                        break;
                    default:
                        $redirect = $basePath . '/customer/home.php';
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful',
                'redirect' => $redirect,
                'user' => [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role_type_id' => $user['role_type_id']
                ]
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid password'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Account not found. Please register.'
        ]);
    }
    
    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$con->close();
?>

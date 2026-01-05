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
            $_SESSION['user_id'] = $user['user_id'];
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
          
            // Redirect based on role
            switch($user['role_type_id']) {
                case 1: // customer
                    $redirect = '/customer/home.php';
                    break;
                case 2: // restaurant_owner
                    $redirect = '/owner/dashboard.php';
                    break;
                case 3: // waiter
                    $redirect = '/waiter/dashboard.php';
                    break;
                case 4: // admin
                    $redirect = '/admin/admin_dashboard.php';
                    break;
                default:
                    $redirect = '/customer/home.php';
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
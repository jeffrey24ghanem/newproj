<?php
// signup.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Include database connection
require_once '../../../system/db.php';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $role_type_id = intval($_POST['role'] ?? 0);
    $dateOfBirth = $_POST['dob'] ?? '';
    
    // Basic validation
    if (empty($name) || empty($email) || empty($password) || empty($phone) || $role_type_id == 0 || empty($dateOfBirth)) {
        die("Error: All fields are required");
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Error: Invalid email format");
    }
    
    // Validate password length
    if (strlen($password) < 8) {
        die("Error: Password must be at least 8 characters long");
    }
    
    // Validate role exists
    $role_check = $con->prepare("SELECT role_type_id FROM role_type WHERE role_type_id = ?");
    $role_check->bind_param("i", $role_type_id);
    $role_check->execute();
    $role_result = $role_check->get_result();
    
    if ($role_result->num_rows === 0) {
        die("Error: Invalid role selected");
    }
    $role_check->close();
    
    // Check if email already exists
    $stmt = $con->prepare("SELECT user_id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        die("Error: Email already exists. <a href='../login/login.html'>Login here</a>");
    }
    $stmt->close();
    
    // Hash the password
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert new user
    $stmt = $con->prepare("INSERT INTO user (name, email, password_hash, phone, role_type_id, dateofbirth) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $name, $email, $password_hash, $phone, $role_type_id, $dateOfBirth);
    
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        
        // Store user info in session
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['role_type_id'] = $role_type_id;
        
        // Redirect based on role
        switch($role_type_id) {
            case 1: // customer
                header('Location: customer_dashboard.php');
                break;
            case 2: // restaurant_owner
                header('Location: restaurant_dashboard.php');
                break;
            case 3: // waiter
                header('Location: waiter_dashboard.php');
                break;
            case 4: // admin
                header('Location: admin_dashboard.php');
                break;
            default:
                header('Location: dashboard.php');
        }
        exit();
        
    } else {
        die("Error: Failed to create account - " . $stmt->error);
    }
    
    $stmt->close();
    
} else {
    header('Location: register.php');
    exit();
}

$con->close();
?>
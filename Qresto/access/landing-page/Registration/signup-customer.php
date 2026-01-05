<?php
// signup-customer.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Include database connection
require_once '../../../system/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $dob = $_POST['dob'] ?? '';

    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($dob)) {
        die("Error: All required fields must be filled");
    }

   /* if ($password !== $confirmPassword) {
        die("Error: Passwords do not match. Please re-enter.");
    }*/

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Error: Invalid email format");
    }

    if (strlen($password) < 8) {
        die("Error: Password must be at least 8 characters long");
    }

    // Check if email exists (no username check since not in DB)
    $stmt = $con->prepare("SELECT user_id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        die("Error: Email already exists. <a href='../login/login.html'>Do you want to log in?</a> Or <a href='register-customer.html'>try a different one</a>");
    }
    $stmt->close();

    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $con->prepare("INSERT INTO user (name, email, password_hash, phone, dateofbirth, role_type_id) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("sssss", $name, $email, $password_hash, $phone, $dob);

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['role_type_id'] = 1;
        $_SESSION['logged_in'] = true;
        header('Location: ../../../customer/home.php');
        exit();
    } else {
        die("Error: Failed to create account - " . $stmt->error);
    }
    $stmt->close();
} else {
    header('Location: register-customer.html');
    exit();
}

$con->close();
?>
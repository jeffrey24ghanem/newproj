<?php
// signup-owner.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Include database connection
require_once '../../../system/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    if (empty($fullName) || empty($email) || empty($password) || empty($confirmPassword) || empty($phone)) {
        die("Error: All fields are required");
    }

    if ($password !== $confirmPassword) {
        die("Error: Passwords do not match. Please re-enter.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Error: Invalid email format");
    }

    if (strlen($password) < 8) {
        die("Error: Password must be at least 8 characters long");
    }

    // Check if email exists
    $stmt = $con->prepare("SELECT user_id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        die("Error: Email already exists. <a href='../login/login.html'>Do you want to log in?</a> Or <a href='register-owner.html'>try a different one</a>");
    }
    $stmt->close();

    $password_hash = password_hash($password, PASSWORD_BCRYPT);

    // Insert owner (role_type_id = 2)
    $stmt = $con->prepare("INSERT INTO user (name, email, password_hash, phone, role_type_id) VALUES (?, ?, ?, ?, 2)");
    $stmt->bind_param("ssss", $fullName, $email, $password_hash, $phone);

    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $fullName;
        $_SESSION['user_email'] = $email;
        $_SESSION['role_type_id'] = 2;
        $_SESSION['logged_in'] = true;

        // Create initial venue entry (basic setup; wizard will update)
        $venueStmt = $con->prepare("INSERT INTO venue (user_id, name) VALUES (?, ?)");
        $venueStmt->bind_param("is", $user_id, $fullName);
        $venueStmt->execute();
        $venueStmt->close();

        // Redirect to restaurant setup wizard
        header('Location: ../../../owner/dashboard.php');
        exit();
    } else {
        die("Error: Failed to create account - " . $stmt->error);
    }
    $stmt->close();
} else {
    header('Location: register-owner.html');
    exit();
}

$con->close();
?>
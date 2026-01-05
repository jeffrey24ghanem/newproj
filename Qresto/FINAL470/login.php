<?php
# author: Jeffrey Ghanem
session_start();
include_once("db.php");
if (!isset($_POST['email'], $_POST['pass'])) {
    die("Invalid request");
}
$email = trim($_POST['email']);
$password = $_POST['pass'];
$stmt = $conn->prepare("SELECT id, name, password FROM users  WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        header("Location: events.html");
        exit();
    } else {
        echo "Invalid email or password";
        echo "<br>try logging in again <a href='login.html'>here</a>";
    }

} 
?>

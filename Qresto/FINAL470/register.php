<?php 
#author jeffrey ghanem
    session_start();
include_once ("db.php");
$name = $_POST['name'];
$email = $_POST['email'];
$password = $_POST['pass'];
$confirm_password = $_POST['check-pass'];

if($password === $confirm_password){

    $checkemail=mysqli_query($conn, "SELECT * FROM users  WHERE email='$email'");;
    if(mysqli_num_rows($checkemail) > 0){
        echo "Email already exists.";
        header("Location: login.html");
        exit();
    }    
    $hashpass=password_hash($password, PASSWORD_DEFAULT );
    $stmt=$conn->prepare("INSERT INTO users (name,email,password) VALUES (?,?,?)");
    $stmt->bind_param("sss",$name,$email,$hashpass);
    $stmt->execute();
    header("Location: login.html");
}
else{
    echo "Passwords do not match.";
    header("Location: register.php");
}
?>
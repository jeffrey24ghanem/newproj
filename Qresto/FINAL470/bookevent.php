<?php 
#author: Jeffrey Ghanem

session_start();
include_once("db.php");
if(!isset($_SESSION['user_id'])){
    header("Location: login.html");
    exit();
}
$user_id=$_SESSION['user_id'];
$event_id=$_POST['eventid'];
$seats=$_POST['seats'];
$sql="INSERT INTO bookings (user_id,event_id,seats) VALUES ('$user_id','$event_id','$seats')";
mysqli_query($conn,$sql);
header("Location: events.html");

?>
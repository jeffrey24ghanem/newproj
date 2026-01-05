<?php   
//auhtor jeffrey ghanem
$host="localhost";
$user="root";
$pass="Dq1w2e3r4";
$database="eventbooking";
$conn=mysqli_connect($host,$user,$pass,$database);

if(!$conn){
    die("connection failed");
}
?>
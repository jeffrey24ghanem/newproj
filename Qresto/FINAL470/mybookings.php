<?php 
session_start();
include_once("db.php");

if(!isset($_SESSION['user_id'])){
    echo json_encode([]);
    exit();
}
$user_id = $_SESSION['user_id'];
$sql = "SELECT bookings.id, events.title, events.location, events.event_date, events.price, events.image, bookings.seats FROM bookings  JOIN events ON bookings.event_id = events.id  WHERE bookings.user_id =  ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
echo json_encode($bookings);
?>
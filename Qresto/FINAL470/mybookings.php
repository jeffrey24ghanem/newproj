<?php 

session_start();
include_once("db.php");
if(!isset($_SESSION['user_id'])){
  echo json_encode([]);
  exit();
}
$user_id=$_SESSION['user_id'];
$sql="SELECT events.title,events.location,events.event_date,bookings.seats FROM  bookings  join events on bookings.events_id = events.id WHERE booking.user_id=?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result=$stmt->get_result();
$bookings=[];
while($row=mysqli_fetch_assoc($result)){
    $bookings[]=$row;
}
echo json_encode($bookings);
?>
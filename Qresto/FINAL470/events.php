<?php 
include_once("db.php");

$sql="SELECT * FROM events";
$result=mysqli_query($conn,$sql);
$events=[];
while($row=mysqli_fetch_assoc($result)){
    $events[]=$row;
}

echo json_encode($events);
?>
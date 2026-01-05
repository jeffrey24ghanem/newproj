<?php
include_once("db.php");
$id=$_GET['id'];
$sql="SELECT * FROM events WHERE id=$id";
$res=mysqli_query($conn,$sql);
$event=mysqli_fetch_assoc($res);
echo json_encode($event);
?>

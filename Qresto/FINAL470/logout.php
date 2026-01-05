<?php 
#author jeffrey ghanem
session_start();
session_destroy();
header("Location: login.html");
exit();
?>
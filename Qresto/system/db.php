<?php
## author: jeffrey
## date: 2024-04-15
## description: Database connection
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = 'Dq1w2e3r4';
$DB_NAME = 'qresto_db';

$con= mysqli_connect($DB_HOST, $DB_USER, $DB_PASS,$DB_NAME);
if($con->connect_error){
    die("Connection failed: ".$con->connect_error);
}

$con->set_charset("utf8");
?>
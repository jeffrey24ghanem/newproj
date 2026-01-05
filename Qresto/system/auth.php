<?php 
## author: jeffrey
## date: 2024-04-15
## description: Authentication related functions
include_once 'session.php';
include_once 'db.php';

function require_login(){
    if(!is_logged_in()){
        header('Location: /Qresto/login.php');
        exit();
    }
}
function require_owner(){
    require_login();
      
    $role = get_user_rol();
    if($role !== 2){
        header("location: /error.php?type=unauthorized");
        exit();
    }
}
function require_waiter(){
    require_login();
    if(get_user_rol() !== 'waiter'){
        header("location: /error.php?type=unauthorized");
        exit();
    }
}
?>
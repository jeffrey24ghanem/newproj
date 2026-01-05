<?php
if(session_status() == PHP_SESSION_NONE){
    session_start();
}
function get_user_id(){
    return $_SESSION['user_id'] ?? null;
}

function get_user_rol(){
      
    return $_SESSION['role_type_id'] ?? null;
}

function is_logged_in(){
    return isset($_SESSION['user_id']);
}
?>
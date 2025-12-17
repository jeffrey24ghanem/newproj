<?php 
## author: jeffrey 
## date: 2024-04-15
## description: Utility functions 
function clean($str){
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function redirect($url){
    header("Location: $url");
    exit();
}
function flash_message(){
    if(!empty($_SESSION['flash'])){
        echo "<div class='flash-message'>".$_SESSION['flash']."</div>";
        unset($_SESSION['flash']);
    }
}
function set_flash($message){
    $_SESSION['flash'] = clean( $message);
}
?>
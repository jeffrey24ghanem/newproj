<?php
## author: Jeffrey 
## date: 2024-06-15
## description: Owner functions for managing menu categories and items

// include_once("db.php");
function get_categories($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT category_id,name FROM menu_category WHERE branch_id=? ORDER BY name ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    $result=$stmt->get_result();
}
function add_category($venue_id,$name){
    global $con;
    $stmt=$con->prepare("INSERT INTO menu_category (branch_id,name) VALUES (?,?)");
    $stmt->bind_param("is",$venue_id,$name);
    return $stmt->execute();
}
function delete_category($category_id){
    global $con;
    $stmt=$con->prepare("DELETE FROM menu_category WHERE category_id=?");
    $stmt->bind_param("i",$category_id);
    return $stmt->execute();
}

function get_items_by_category($category_id){
    global $con;
    $stmt="SELECT item_id,name,price,description FROM menu_item WHERE category_id=? ORDER BY name ASC";
    $stmt=$con->prepare($stmt);
    $stmt->bind_param("i",$category_id);
    $stmt->execute();
    return $stmt->get_result();

}
function add_menu_item($category_id,$name,$price,$description){
    global $con;
    $stmt=$con->prepare("INSERT INTO menu_item (category_id,name,price,description) VALUES (?,?,?,?)");
 $stmt->bind_param("isds",$category_id,$name,$price,$description);
    return $stmt->execute();
}

function get_menu_item($item_id){
    global $con;
    $stmt=$con->prepare("SELECT item_id,name,price,description FROM menu_item WHERE item_id=?");
    $stmt->bind_param("i",$item_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function update_menu_item($item_id,$name,$price,$description){
    global $con;
    $stmt=$con->prepare("UPDATE menu_item SET name=?,price=?,description=? WHERE item_id=?");
    $stmt->bind_param("sdsi",$name,$price,$description,$item_id);
    return $stmt->execute();
}

function get_tables($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT table_id,table_code,capacity FROM venue_table WHERE venue_id=? ORDER BY table_code ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

function add_table($venue_id,$table_code,$capacity){
    global $con;
    $stmt=$con->prepare("INSERT into venue_table (venue_id,table_code,capacity) VALUES (?,?,?)");
    $stmt->bind_param("isi",$venue_id,$table_code,$capacity);
    return $stmt->execute();
}
function get_table($table_id){
    global $con;
    $stmt=$con->prepare("SELECT * FROM venue_table WHERE table_id=?");
    $stmt->bind_param("i",$table_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_staff_by_venue($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT s.staff_id,u.full_name,u.email,s.staff_role,s.is_active FROM staff s JOIN user u on s.user_id=u.user_id WHERE s.venue_id=? ORDER BY u.full_name ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

function add_staff($user_id,$venue_id,$staff_role){
    global $con;
    $stmt=$con->prepare("ISERT INTO staff (user_id,venue_id,staff_role,is_active) VALUES (?,?,?,1)");
    $stmt->bind_param("iii",$user_id,$venue_id,$staff_role);
    return $stmt->execute();
}

function update_staff_status($staff_id,$is_active){
    global $con;
    $stmt=$con->prepare("UPDATE staff SET is_active=? WHERE staff_id=?");
    $stmt->bind_param("ii",$is_active,$staff_id);
    return $stmt->execute();
}

function get_user_by_email($email){
    global $con;
    $stmt=$con->prepare("SELECT user_id,full_name FROM user WHERE email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
?>

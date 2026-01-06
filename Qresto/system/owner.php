<?php
## author: Jeffrey 
## date: 2024-06-15
## description: Owner functions for managing menu categories and items

function get_categories($venue_id){
    global $con;
         $stmt=$con->prepare("SELECT category_id,name FROM menu_category WHERE branch_id=? ORDER BY name ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $result=$stmt->get_result();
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
    $stmt=$con->prepare("SELECT item_id,category_id,name,price,description FROM menu_item WHERE item_id=?");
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
    $stmt=$con->prepare("SELECT table_id,table_number,capacity FROM restaurant_table WHERE venue_id=? ORDER BY table_number ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

function add_table($venue_id,$table_code,$capacity){
    global $con;
    $stmt=$con->prepare("INSERT into restaurant_table (venue_id,table_number,capacity) VALUES (?,?,?)");
    $stmt->bind_param("isi",$venue_id,$table_code,$capacity);
    return $stmt->execute();
}
function get_table($table_id){
    global $con;
    $stmt=$con->prepare("SELECT * FROM restaurant_table WHERE table_id=?");
    $stmt->bind_param("i",$table_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_staff_by_venue($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT s.staff_id,u.name,u.email,s.role,s.status FROM staff s JOIN user u on s.staff_id=u.user_id WHERE s.branch_id=? ORDER BY u.name ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

function add_staff($user_id,$venue_id,$staff_role){
    global $con;
    $stmt=$con->prepare("INSERT INTO staff (staff_id,branch_id,role,status) VALUES (?,?,?,1)");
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
    $stmt=$con->prepare("SELECT user_id,name FROM user WHERE email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
function get_reservations_by_venue($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT r.reservation_id,r.reservation_time,r.status,u.name,u.email FROM reservation r JOIN user u ON r.user_id=u.user_id WHERE r.branch_id=? ORDER BY r.reservation_time ASC");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

function update_reservation_status($reservation_id,$status){

    global $con;
    $stmt=$con->prepare("UPDATE reservation SET status=? WHERE reservation_id=?");
    $stmt->bind_param("si",$status,$reservation_id);
    return $stmt->execute();
}

function get_loyalty_rules($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT * FROM loyalty_rules WHERE venue_id=?");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result();
}

// function save_loyalty_rule($venue_id,$points_per_dollar,$min_redeem,$is_active){
//     global $con;
//     $check=$con->prepare("SELECT rule_id FROM loyalty_rules WHERE venue_id=?");
//     $check->bind_param("i",$venue_id);
//     $check->execute();
//     $exists=$check->get_result()->num_rows >0;
//     if($exists){
//         $stmt=$con->prepare("UPDATE loyalty_rules SET  points_per_dollar=?,min_redeem_points=?,is_active=? WHERE venue_id=?");
//         $stmt->bind_param("diii",$points_per_dollar,$min_redeem,$is_active,$venue_id);
//     }
//     else{
//         $stmt=$con->prepare("INSERT INTO loyalty_rules(venue_id,points_per_dollar,min_redeem_points,is_active) VALUE (?,?,?,?)");
//     }
//     return $stmt->execute();
// }
function save_loyalty_rule($venue_id, $points_per_dollar, $min_redeem, $is_active){
    global $con;

    $check = $con->prepare("
        SELECT rule_id 
        FROM loyalty_rules 
        WHERE venue_id = ?
    ");
    $check->bind_param("i", $venue_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {

        /* ===== UPDATE EXISTING RULE ===== */
        $stmt = $con->prepare("
            UPDATE loyalty_rules 
            SET 
                points_per_dollar = ?, 
                min_redeem_points = ?, 
                is_active = ?
            WHERE venue_id = ?
        ");
        $stmt->bind_param(
            "diii",
            $points_per_dollar,
            $min_redeem,
            $is_active,
            $venue_id
        );

    } else {

        /* ===== INSERT NEW RULE ===== */
        $stmt = $con->prepare("
            INSERT INTO loyalty_rules
            (venue_id, points_per_dollar, min_redeem_points, is_active)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "idii",
            $venue_id,
            $points_per_dollar,
            $min_redeem,
            $is_active
        );
    }

    return $stmt->execute();
}


function get_total_revenue($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT IFNULL(SUM(total_amount),0) AS revenue FROM `order` WHERE branch_id=? AND status_id=2");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['revenue'];
}

function get_total_orders($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT COUNT(*)  AS total FROM `order` WHERE branch_id=?");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function get_total_reservations($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT COUNT(*) AS total FROM reservation WHERE branch_id=?");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function get_loyal_customer_count($venue_id){
    global $con;
    $stmt=$con->prepare("SELECT COUNT(DISTINCT customer_id) AS total FROM loyalty_points where venue_id=? AND points_redeemed >150");
    $stmt->bind_param("i",$venue_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function get_top_items($venue_id,$limit=5){
    global $con;
    $stmt=$con->prepare("SELECT mi.name,COUNT(oi.quantity) AS qty FROM order_item oi JOIN menu_item mi ON oi.item_id=mi.item_id JOIN `order` o ON oi.order_id=o.order_id WHERE o.branch_id=? GROUP BY mi.item_id ORDER BY qty DESC LIMIT ?");
    $stmt->bind_param("ii",$venue_id,$limit);
    $stmt->execute();
return $stmt->get_result();

}   
function create_staff_account(
    $branch_id,
    $first_name,
    $last_name,
    $email,
    $phone,
    $role,
    $username,
    $password
){
    global $con;

    /* ================= CREATE USER ================= */
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Role mapping → users.role_type_id
    $role_map = [
        'owner'   => 1,
        'manager' => 2,
        'waiter'  => 3,
        'chef'    => 4,
        'cashier' => 5
    ];
    $role_type_id = $role_map[$role] ?? 3;

    $stmt = $con->prepare("
        INSERT INTO user (name, email, password_hash, phone, role_type_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $full_name = $first_name . ' ' . $last_name;
    $stmt->bind_param(
        "ssssi",
        $full_name,
        $email,
        $password_hash,
        $phone,
        $role_type_id
    );

    if (!$stmt->execute()) {
        return false;
    }

    /* ================= CREATE STAFF ================= */
    $stmt = $con->prepare("
        INSERT INTO staff
        (branch_id, first_name, last_name, email, phone, role, username, password, status, hire_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', CURDATE())
    ");
    $stmt->bind_param(
        "isssssss",
        $branch_id,
        $first_name,
        $last_name,
        $email,
        $phone,
        $role,
        $username,
        $password_hash
    );

    return $stmt->execute();
}
function load_owner_branch_context($user_id) {
    global $con;

    $stmt = $con->prepare("
        SELECT 
            v.venue_id,
            b.branch_id,
            b.name AS branch_name
        FROM venue v
        JOIN branch b ON b.venue_id = v.venue_id
        WHERE v.user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}

?>
<?php
// ============================================
// ORDER STATUS HELPERS
// ============================================

function get_status_id($status_name) {
    global $con;
    $stmt = $con->prepare("SELECT status_id FROM ORDER_STATUS WHERE name = ?");
    $stmt->bind_param("s", $status_name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? $row['status_id'] : null;
}

function get_status_name($status_id) {
    global $con;
    $stmt = $con->prepare("SELECT name FROM ORDER_STATUS WHERE status_id = ?");
    $stmt->bind_param("i", $status_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? $row['name'] : 'unknown';
}

// ============================================
// ORDER FUNCTIONS
// ============================================

function get_orders_by_table($table_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name AS order_status, u.name AS waiter_name, vt.table_number
        FROM `ORDER` o
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN USER u ON o.user_id = u.user_id
        LEFT JOIN restaurant_table vt ON o.table_id = vt.table_id
        WHERE o.table_id = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("i", $table_id);
    $stmt->execute();
    return $stmt->get_result();
}

function get_active_orders($branch_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name AS order_status, u.name AS waiter_name, vt.table_number
        FROM `ORDER` o
        JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN USER u ON o.user_id = u.user_id
        LEFT JOIN restaurant_table vt ON o.table_id = vt.table_id
        WHERE o.branch_id = ?
          AND os.name NOT IN ('served', 'cancelled')
        ORDER BY vt.table_number, o.created_at DESC
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    return $stmt->get_result();
}

function get_order($order_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name AS order_status, u.name AS waiter_name, vt.table_number
        FROM `ORDER` o
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN USER u ON o.user_id = u.user_id
        LEFT JOIN restaurant_table vt ON o.table_id = vt.table_id
        WHERE o.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function create_order($branch_id, $table_id, $user_id, $total_amount) {
    global $con;
    $status_id = get_status_id('pending');
    $stmt = $con->prepare("
        INSERT INTO `ORDER` (branch_id, table_id, user_id, total_amount, status_id, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iiidi", $branch_id, $table_id, $user_id, $total_amount, $status_id);
    return $stmt->execute() ? $con->insert_id : false;
}

function update_order_status($order_id, $status_name) {
    global $con;
    $status_id = get_status_id($status_name);
    if (!$status_id) return false;

    $stmt = $con->prepare("UPDATE `ORDER` SET status_id = ? WHERE order_id = ?");
    $stmt->bind_param("ii", $status_id, $order_id);
    return $stmt->execute();
}

function update_order_total($order_id) {
    global $con;
    $stmt = $con->prepare("
        UPDATE `ORDER`
        SET total_amount = (
            SELECT COALESCE(SUM(price * quantity), 0)
            FROM ORDER_ITEM
            WHERE order_id = ? AND item_status != 'cancelled'
        )
        WHERE order_id = ?
    ");
    $stmt->bind_param("ii", $order_id, $order_id);
    return $stmt->execute();
}

function get_order_stats($branch_id, $user_id = null) {
    global $con;
    $today = date('Y-m-d');
    $stats = [];

    $stmt = $con->prepare("
        SELECT COUNT(*) as count FROM `ORDER`
        WHERE branch_id = ? AND DATE(created_at) = ?
    ");
    $stmt->bind_param("is", $branch_id, $today);
    $stmt->execute();
    $stats['total_today'] = $stmt->get_result()->fetch_assoc()['count'];

    $stmt = $con->prepare("
        SELECT COUNT(*) AS count
        FROM `ORDER` o
        JOIN ORDER_STATUS os ON o.status_id = os.status_id
        WHERE o.branch_id = ?
          AND os.name NOT IN ('served', 'cancelled')
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $stats['active'] = $stmt->get_result()->fetch_assoc()['count'];

    if ($user_id) {
        $stmt = $con->prepare("
            SELECT COUNT(*) AS count
            FROM `ORDER`
            WHERE user_id = ? AND DATE(created_at) = ?
        ");
        $stmt->bind_param("is", $user_id, $today);
        $stmt->execute();
        $stats['my_orders'] = $stmt->get_result()->fetch_assoc()['count'];
    }

    return $stats;
}

function get_recent_orders($branch_id, $limit = 10) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name AS order_status, u.name AS waiter_name, vt.table_number
        FROM `ORDER` o
        JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN USER u ON o.user_id = u.user_id
        LEFT JOIN restaurant_table vt ON o.table_id = vt.table_id
        WHERE o.branch_id = ?
        ORDER BY o.created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $branch_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

// ============================================
// ORDER ITEM FUNCTIONS (UNCHANGED – SCHEMA OK)
// ============================================

function get_order_items($order_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT oi.*, mi.name AS menu_item_name, mi.description
        FROM ORDER_ITEM oi
        JOIN MENU_ITEM mi ON oi.item_id = mi.item_id
        WHERE oi.order_id = ?
        ORDER BY oi.order_item_id
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result();
}

function add_order_item($order_id, $item_id, $quantity, $unit_price, $instructions = null) {
    global $con;
    $stmt = $con->prepare("
        INSERT INTO ORDER_ITEM
        (order_id, item_id, quantity, price, special_instructions, item_status, created_at)
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param("iiids", $order_id, $item_id, $quantity, $unit_price, $instructions);
    return $stmt->execute();
}

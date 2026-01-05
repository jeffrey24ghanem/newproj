<?php
/**
 * /system/waiter.php - Waiter Backend Logic (Dev3)
 * 
 * RULES:
 * - Contains ONLY functions
 * - No HTML
 * - No redirects
 * - Uses prepared statements
 * 
 * NOTE: Authentication is handled by Dev1
 * Dev3 only checks role via require_waiter() in auth.php
 * 
 * SESSION VARIABLES EXPECTED (set by Dev1 on login):
 * - $_SESSION['user_id'] - User ID
 * - $_SESSION['staff_id'] - Staff ID  
 * - $_SESSION['role'] - 'waiter', 'kitchen', or 'manager'
 * - $_SESSION['branch_id'] - Branch ID
 * - $_SESSION['full_name'] or $_SESSION['name'] - Display name
 */

// ============================================
// ORDER STATUS HELPERS
// ============================================

/**
 * Get status_id by name
 */
function get_status_id($status_name) {
    global $con;
    $stmt = $con->prepare("SELECT status_id FROM ORDER_STATUS WHERE name = ?");
    $stmt->bind_param("s", $status_name);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['status_id'] : null;
}

/**
 * Get status name by id
 */
function get_status_name($status_id) {
    global $con;
    $stmt = $con->prepare("SELECT name FROM ORDER_STATUS WHERE status_id = ?");
    $stmt->bind_param("i", $status_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['name'] : 'unknown';
}

// ============================================
// ORDER FUNCTIONS
// ============================================

/**
 * Get all orders for a specific table
 */
function get_orders_by_table($table_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name as order_status, u.name as waiter_name, vt.table_code 
        FROM `ORDER` o 
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN STAFF s ON o.staff_id = s.staff_id
        LEFT JOIN USER u ON s.user_id = u.user_id
        LEFT JOIN VENUE_TABLE vt ON o.table_id = vt.table_id
        WHERE o.table_id = ? 
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("i", $table_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get active orders (not served/cancelled)
 */
function get_active_orders($branch_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name as order_status, u.name as waiter_name, vt.table_code 
        FROM `ORDER` o 
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN STAFF s ON o.staff_id = s.staff_id
        LEFT JOIN USER u ON s.user_id = u.user_id
        LEFT JOIN VENUE_TABLE vt ON o.table_id = vt.table_id
        WHERE o.branch_id = ? AND os.name NOT IN ('served', 'cancelled')
        ORDER BY vt.table_code, o.created_at DESC
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get single order by ID
 */
function get_order($order_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name as order_status, u.name as waiter_name, vt.table_code, vt.table_id
        FROM `ORDER` o 
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN STAFF s ON o.staff_id = s.staff_id
        LEFT JOIN USER u ON s.user_id = u.user_id
        LEFT JOIN VENUE_TABLE vt ON o.table_id = vt.table_id
        WHERE o.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Create new order
 */
function create_order($branch_id, $table_id, $staff_id, $customer_name, $total_amount) {
    global $con;
    $status_id = get_status_id('pending');
    $stmt = $con->prepare("
        INSERT INTO `ORDER` (branch_id, table_id, staff_id, customer_name, total_amount, status_id, order_type, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'dine_in', NOW())
    ");
    $stmt->bind_param("iiisdi", $branch_id, $table_id, $staff_id, $customer_name, $total_amount, $status_id);
    if ($stmt->execute()) {
        return $con->insert_id;
    }
    return false;
}

/**
 * Update order status
 */
function update_order_status($order_id, $status_name) {
    global $con;
    $status_id = get_status_id($status_name);
    if (!$status_id) return false;
    
    $stmt = $con->prepare("UPDATE `ORDER` SET status_id = ?, updated_at = NOW() WHERE order_id = ?");
    $stmt->bind_param("ii", $status_id, $order_id);
    return $stmt->execute();
}

/**
 * Update order customer name
 */
function update_order_customer($order_id, $customer_name) {
    global $con;
    $stmt = $con->prepare("UPDATE `ORDER` SET customer_name = ? WHERE order_id = ?");
    $stmt->bind_param("si", $customer_name, $order_id);
    return $stmt->execute();
}

/**
 * Update order total amount
 */
function update_order_total($order_id) {
    global $con;
    $stmt = $con->prepare("
        UPDATE `ORDER` SET total_amount = (
            SELECT COALESCE(SUM(price * quantity), 0) FROM ORDER_ITEM 
            WHERE order_id = ? AND item_status != 'cancelled'
        ) WHERE order_id = ?
    ");
    $stmt->bind_param("ii", $order_id, $order_id);
    return $stmt->execute();
}

/**
 * Get order statistics for dashboard
 */
function get_order_stats($branch_id, $staff_id = null) {
    global $con;
    $today = date('Y-m-d');
    
    $stats = [];
    
    // Total orders today
    $stmt = $con->prepare("
        SELECT COUNT(*) as count FROM `ORDER`
        WHERE branch_id = ? AND DATE(created_at) = ?
    ");
    $stmt->bind_param("is", $branch_id, $today);
    $stmt->execute();
    $stats['total_today'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // Active orders
    $stmt = $con->prepare("
        SELECT COUNT(*) as count FROM `ORDER` o
        JOIN ORDER_STATUS os ON o.status_id = os.status_id
        WHERE o.branch_id = ? AND os.name NOT IN ('served', 'cancelled')
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $stats['active'] = $stmt->get_result()->fetch_assoc()['count'];
    
    // My orders today (if staff_id provided)
    if ($staff_id) {
        $stmt = $con->prepare("
            SELECT COUNT(*) as count FROM `ORDER` 
            WHERE staff_id = ? AND DATE(created_at) = ?
        ");
        $stmt->bind_param("is", $staff_id, $today);
        $stmt->execute();
        $stats['my_orders'] = $stmt->get_result()->fetch_assoc()['count'];
    }
    
    return $stats;
}

/**
 * Get recent orders
 */
function get_recent_orders($branch_id, $limit = 10) {
    global $con;
    $stmt = $con->prepare("
        SELECT o.*, os.name as order_status, u.name as waiter_name, vt.table_code 
        FROM `ORDER` o 
        LEFT JOIN ORDER_STATUS os ON o.status_id = os.status_id
        LEFT JOIN STAFF s ON o.staff_id = s.staff_id
        LEFT JOIN USER u ON s.user_id = u.user_id
        LEFT JOIN VENUE_TABLE vt ON o.table_id = vt.table_id
        WHERE o.branch_id = ?
        ORDER BY o.created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("ii", $branch_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

// ============================================
// ORDER ITEM FUNCTIONS
// ============================================

/**
 * Get items for an order
 */
function get_order_items($order_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT oi.*, mi.name as menu_item_name, mi.description as menu_item_desc
        FROM ORDER_ITEM oi
        JOIN MENU_ITEM mi ON oi.item_id = mi.item_id
        WHERE oi.order_id = ? 
        ORDER BY oi.order_item_id
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get items for multiple orders
 */
function get_items_for_orders($order_ids) {
    global $con;
    if (empty($order_ids)) return [];
    
    $placeholders = str_repeat('?,', count($order_ids) - 1) . '?';
    $types = str_repeat('i', count($order_ids));
    
    $stmt = $con->prepare("
        SELECT oi.*, mi.name as menu_item_name 
        FROM ORDER_ITEM oi
        JOIN MENU_ITEM mi ON oi.item_id = mi.item_id
        WHERE oi.order_id IN ($placeholders) 
        ORDER BY oi.order_item_id
    ");
    $stmt->bind_param($types, ...$order_ids);
    $stmt->execute();
    
    $items = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $items[$row['order_id']][] = $row;
    }
    return $items;
}

/**
 * Add item to order
 */
function add_order_item($order_id, $item_id, $quantity, $unit_price, $special_instructions = null) {
    global $con;
    $stmt = $con->prepare("
        INSERT INTO ORDER_ITEM (order_id, item_id, quantity, price, special_instructions, item_status, created_at) 
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param("iiids", $order_id, $item_id, $quantity, $unit_price, $special_instructions);
    return $stmt->execute();
}

/**
 * Update item status
 */
function update_item_status($order_item_id, $status) {
    global $con;
    $valid_statuses = ['pending', 'preparing', 'ready', 'served', 'cancelled'];
    if (!in_array($status, $valid_statuses)) {
        return false;
    }
    $stmt = $con->prepare("UPDATE ORDER_ITEM SET item_status = ? WHERE order_item_id = ?");
    $stmt->bind_param("si", $status, $order_item_id);
    return $stmt->execute();
}

/**
 * Get order_id from order_item_id
 */
function get_order_id_from_item($order_item_id) {
    global $con;
    $stmt = $con->prepare("SELECT order_id FROM ORDER_ITEM WHERE order_item_id = ?");
    $stmt->bind_param("i", $order_item_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    return $result ? $result['order_id'] : null;
}

/**
 * Check if all items in order are served
 */
function check_all_items_served($order_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT COUNT(*) as total, 
               SUM(CASE WHEN item_status = 'served' THEN 1 ELSE 0 END) as served
        FROM ORDER_ITEM 
        WHERE order_id = ? AND item_status != 'cancelled'
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $counts = $stmt->get_result()->fetch_assoc();
    return $counts['total'] > 0 && $counts['total'] == $counts['served'];
}

// ============================================
// KITCHEN TICKET FUNCTIONS
// ============================================

/**
 * Create kitchen ticket for order
 */
function create_kitchen_ticket($order_id, $table_id, $priority = 'normal') {
    global $con;
    $stmt = $con->prepare("
        INSERT INTO KITCHEN_TICKET (order_id, table_id, priority, ticket_status, created_at) 
        VALUES (?, ?, ?, 'new', NOW())
    ");
    $stmt->bind_param("iis", $order_id, $table_id, $priority);
    return $stmt->execute();
}

/**
 * Get active kitchen tickets
 */
function get_active_tickets($branch_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT kt.*, o.customer_name, os.name as order_status, o.created_at as order_time,
               u.name as waiter_name, vt.table_code
        FROM KITCHEN_TICKET kt
        JOIN `ORDER` o ON kt.order_id = o.order_id
        JOIN ORDER_STATUS os ON o.status_id = os.status_id
        JOIN VENUE_TABLE vt ON kt.table_id = vt.table_id
        LEFT JOIN STAFF s ON o.staff_id = s.staff_id
        LEFT JOIN USER u ON s.user_id = u.user_id
        WHERE vt.branch_id = ? AND kt.ticket_status != 'served'
        ORDER BY 
            CASE kt.priority 
                WHEN 'urgent' THEN 1 
                WHEN 'high' THEN 2 
                WHEN 'normal' THEN 3 
                WHEN 'low' THEN 4 
            END,
            kt.created_at ASC
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get ticket by ID
 */
function get_ticket($ticket_id) {
    global $con;
    $stmt = $con->prepare("SELECT * FROM KITCHEN_TICKET WHERE ticket_id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Update ticket status
 */
function update_ticket_status($ticket_id, $status) {
    global $con;
    $valid_statuses = ['new', 'preparing', 'ready', 'served'];
    if (!in_array($status, $valid_statuses)) {
        return false;
    }
    
    $extra_field = '';
    if ($status === 'preparing') {
        $extra_field = ', started_at = NOW()';
    } elseif ($status === 'ready' || $status === 'served') {
        $extra_field = ', completed_at = NOW()';
    }
    
    $stmt = $con->prepare("UPDATE KITCHEN_TICKET SET ticket_status = ? $extra_field WHERE ticket_id = ?");
    $stmt->bind_param("si", $status, $ticket_id);
    return $stmt->execute();
}

/**
 * Update ticket priority
 */
function update_ticket_priority($ticket_id, $priority) {
    global $con;
    $valid_priorities = ['low', 'normal', 'high', 'urgent'];
    if (!in_array($priority, $valid_priorities)) {
        return false;
    }
    $stmt = $con->prepare("UPDATE KITCHEN_TICKET SET priority = ? WHERE ticket_id = ?");
    $stmt->bind_param("si", $priority, $ticket_id);
    return $stmt->execute();
}

/**
 * Get ticket statistics
 */
function get_ticket_stats($branch_id) {
    global $con;
    $stats = ['new' => 0, 'preparing' => 0, 'ready' => 0, 'total' => 0];
    
    $stmt = $con->prepare("
        SELECT kt.ticket_status, COUNT(*) as count 
        FROM KITCHEN_TICKET kt
        JOIN VENUE_TABLE vt ON kt.table_id = vt.table_id
        WHERE vt.branch_id = ? AND kt.ticket_status != 'served'
        GROUP BY kt.ticket_status
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $stats[$row['ticket_status']] = $row['count'];
        $stats['total'] += $row['count'];
    }
    
    return $stats;
}

// ============================================
// TABLE FUNCTIONS - WRAPPERS FOR DEV4
// ============================================

if (!function_exists('get_tables')) {
    /**
     * Get all tables for branch (Fallback if owner.php not loaded)
     */
    function get_tables($branch_id) {
        global $con;
        $stmt = $con->prepare("SELECT * FROM VENUE_TABLE WHERE branch_id = ? AND is_active = 1 ORDER BY table_code ASC");
        $stmt->bind_param("i", $branch_id);
        $stmt->execute();
        return $stmt->get_result();
    }
}

if (!function_exists('get_table')) {
    /**
     * Get table by ID (Fallback if owner.php not loaded)
     */
    function get_table($table_id) {
        global $con;
        $stmt = $con->prepare("SELECT * FROM VENUE_TABLE WHERE table_id = ?");
        $stmt->bind_param("i", $table_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

// ============================================
// MENU FUNCTIONS - WRAPPERS FOR DEV4
// ============================================

if (!function_exists('get_categories')) {
    /**
     * Get menu categories for branch (Fallback if owner.php not loaded)
     */
    function get_categories($branch_id) {
        global $con;
        $stmt = $con->prepare("SELECT * FROM MENU_CATEGORY WHERE branch_id = ? ORDER BY name ASC");
        $stmt->bind_param("i", $branch_id);
        $stmt->execute();
        return $stmt->get_result();
    }
}

if (!function_exists('get_items_by_category')) {
    /**
     * Get menu items by category (Fallback if owner.php not loaded)
     */
    function get_items_by_category($category_id) {
        global $con;
        $stmt = $con->prepare("SELECT * FROM MENU_ITEM WHERE category_id = ? ORDER BY name ASC");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        return $stmt->get_result();
    }
}

if (!function_exists('get_menu_item')) {
    /**
     * Get single menu item (Fallback if owner.php not loaded)
     */
    function get_menu_item($item_id) {
        global $con;
        $stmt = $con->prepare("SELECT * FROM MENU_ITEM WHERE item_id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

/**
 * Get all menu items for branch with category names
 */
function get_all_menu_items($branch_id) {
    global $con;
    $stmt = $con->prepare("
        SELECT mi.*, mc.name as category_name 
        FROM MENU_ITEM mi
        JOIN MENU_CATEGORY mc ON mi.category_id = mc.category_id
        WHERE mc.branch_id = ?
        ORDER BY mc.name, mi.name
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    return $stmt->get_result();
}
?>
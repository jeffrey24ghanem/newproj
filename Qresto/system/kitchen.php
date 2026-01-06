<?php
/**
 * Kitchen Backend API (Dev3)
 * Handles kitchen tickets and display system
 */

/**
 * Create kitchen ticket for order item
 */
function create_kitchen_ticket($order_id, $item_id, $quantity, $special_instructions = '') {
    global $con;
    
    // Get item details
    $stmt = $con->prepare("
        SELECT name, estimated_time 
        FROM menu_item 
        WHERE item_id = ?
    ");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    
    if (!$item) return false;
    
    // Get order/table info
    $stmt = $con->prepare("
        SELECT oh.table_id, vt.table_code
        FROM order_header oh
        JOIN venue_table vt ON oh.table_id = vt.table_id
        WHERE oh.order_id = ?
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    
    // Create kitchen ticket
    $stmt = $con->prepare("
        INSERT INTO kitchen_ticket (
            order_id, item_id, item_name, table_code, quantity,
            special_instructions, estimated_time, status, created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param(
        "iissisis", 
        $order_id, $item_id, $item['name'], $order['table_code'], 
        $quantity, $special_instructions, $item['estimated_time']
    );
    
    return $stmt->execute();
}

/**
 * Update kitchen ticket (for edits/cancellations)
 */
function update_kitchen_ticket($order_id, $item_id, $new_quantity, $status = 'pending') {
    global $con;
    
    if ($status == 'cancelled') {
        // Mark ticket as cancelled
        $stmt = $con->prepare("
            UPDATE kitchen_ticket 
            SET status = 'cancelled', completed_at = NOW()
            WHERE order_id = ? AND item_id = ? AND status = 'pending'
        ");
        $stmt->bind_param("ii", $order_id, $item_id);
    } else {
        // Update quantity
        $stmt = $con->prepare("
            UPDATE kitchen_ticket 
            SET quantity = ?, status = ?
            WHERE order_id = ? AND item_id = ? AND status = 'pending'
        ");
        $stmt->bind_param("isii", $new_quantity, $status, $order_id, $item_id);
    }
    
    return $stmt->execute();
}

/**
 * Cancel all kitchen tickets for an order
 */
function cancel_all_kitchen_tickets($order_id) {
    global $con;
    
    $stmt = $con->prepare("
        UPDATE kitchen_ticket 
        SET status = 'cancelled', completed_at = NOW()
        WHERE order_id = ? AND status = 'pending'
    ");
    $stmt->bind_param("i", $order_id);
    
    return $stmt->execute();
}

/**
 * Get pending kitchen tickets (for KDS - Kitchen Display Screen)
 */
function get_pending_kitchen_tickets($venue_id, $limit = 20) {
    global $con;
    
    $stmt = $con->prepare("
        SELECT kt.*, mi.category_id,
               TIMESTAMPDIFF(MINUTE, kt.created_at, NOW()) as minutes_ago
        FROM kitchen_ticket kt
        JOIN order_header oh ON kt.order_id = oh.order_id
        JOIN venue_table vt ON oh.table_id = vt.table_id
        JOIN menu_item mi ON kt.item_id = mi.item_id
        WHERE vt.venue_id = ? 
        AND kt.status = 'pending'
        ORDER BY 
            CASE 
                WHEN kt.priority = 'high' THEN 1
                WHEN kt.priority = 'medium' THEN 2
                ELSE 3
            END,
            kt.created_at ASC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $venue_id, $limit);
    $stmt->execute();
    
    return $stmt->get_result();
}

/**
 * Mark kitchen ticket as preparing
 */
function mark_ticket_preparing($ticket_id) {
    global $con;
    
    $stmt = $con->prepare("
        UPDATE kitchen_ticket 
        SET status = 'preparing', started_at = NOW()
        WHERE ticket_id = ? AND status = 'pending'
    ");
    $stmt->bind_param("i", $ticket_id);
    
    return $stmt->execute();
}

/**
 * Mark kitchen ticket as ready
 */
function mark_ticket_ready($ticket_id) {
    global $con;
    
    $stmt = $con->prepare("
        UPDATE kitchen_ticket 
        SET status = 'ready', completed_at = NOW()
        WHERE ticket_id = ? AND status = 'preparing'
    ");
    $stmt->bind_param("i", $ticket_id);
    
    return $stmt->execute();
}

/**
 * Set ticket priority (high/medium/low)
 */
function set_ticket_priority($ticket_id, $priority) {
    global $con;
    
    $valid_priorities = ['high', 'medium', 'low'];
    if (!in_array($priority, $valid_priorities)) {
        $priority = 'medium';
    }
    
    $stmt = $con->prepare("
        UPDATE kitchen_ticket 
        SET priority = ?
        WHERE ticket_id = ?
    ");
    $stmt->bind_param("si", $priority, $ticket_id);
    
    return $stmt->execute();
}

/**
 * Get kitchen statistics
 */
function get_kitchen_stats($venue_id) {
    global $con;
    
    $stmt = $con->prepare("
        SELECT 
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'preparing' THEN 1 END) as preparing,
            COUNT(CASE WHEN status = 'ready' THEN 1 END) as ready,
            AVG(TIMESTAMPDIFF(MINUTE, created_at, completed_at)) as avg_prep_time
        FROM kitchen_ticket kt
        JOIN order_header oh ON kt.order_id = oh.order_id
        JOIN venue_table vt ON oh.table_id = vt.table_id
        WHERE vt.venue_id = ? 
        AND kt.created_at >= CURDATE()
    ");
    $stmt->bind_param("i", $venue_id);
    $stmt->execute();
    
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}
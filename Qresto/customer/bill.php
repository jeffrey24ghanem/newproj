<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit();
}

// Connect to DB
$con = new mysqli('localhost', 'root', 'Dq1w2e3r4', 'qresto_db');

$user_id = $_SESSION['user_id'];
$table_id = $_SESSION['table_id'] ?? 1;
// Handle payment action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_bill']) && isset($_POST['order_id'])) {
    $order_id_to_pay = intval($_POST['order_id']);
    
    // Update order status to 'paid'
    $con->query("UPDATE `order` SET status_id = (SELECT status_id FROM order_status WHERE name='paid' LIMIT 1) WHERE order_id=$order_id_to_pay");

    // Optionally clear table session
    unset($_SESSION['table_id']);

    // Return JSON response for AJAX
    echo json_encode(['success' => true]);
    exit();
}

// Get latest order for this table
$bill_query = "SELECT o.order_id, o.total_amount, o.created_at, o.table_id, os.name as status 
               FROM `order` o 
               LEFT JOIN order_status os ON o.status_id = os.status_id
               WHERE o.user_id = $user_id 
               AND o.table_id = $table_id
               AND os.name != 'paid'
               ORDER BY o.created_at DESC 
               LIMIT 1";
$bill_result = $con->query($bill_query);

$bill = null;
$order_items = [];
$tax_rate = 0.10;
$service_fee = 2.00;
$loyalty_points = 0; // Initialize points

if ($bill_result->num_rows > 0) {
    $bill = $bill_result->fetch_assoc();
    
    // Get order items
    $items_query = "SELECT mi.name, oi.quantity, oi.price 
                    FROM order_item oi 
                    JOIN menu_item mi ON oi.item_id = mi.item_id 
                    WHERE oi.order_id = {$bill['order_id']}";
    $items_result = $con->query($items_query);
    
    while ($item = $items_result->fetch_assoc()) {
        $order_items[] = $item;
    }
    
    // Calculate totals
    $subtotal = $bill['total_amount'];
    $tax_amount = $subtotal * $tax_rate;
    $grand_total = $subtotal + $tax_amount + $service_fee;

    // --- LOYALTY POINTS LOGIC ---
    // Get active loyalty rule for venue
    $rule_stmt = $con->prepare("SELECT points_per_dollar, min_redeem_points 
                                FROM loyalty_rules 
                                WHERE venue_id=? AND is_active=1 
                                ORDER BY created_at DESC LIMIT 1");
    $rule_stmt->bind_param("i", $_SESSION['venue_id']);
    $rule_stmt->execute();
    $rule_result = $rule_stmt->get_result();

    if($rule_result->num_rows > 0){
        $rule = $rule_result->fetch_assoc();
        $points_per_dollar = $rule['points_per_dollar'];
        $min_redeem_points = $rule['min_redeem_points'];
        // Calculate earned points (rounded down)
        $loyalty_points = floor($subtotal * $points_per_dollar);

        // Check if user already has points record for this venue
        $lp_check = $con->query("SELECT id, points_earned, points_redeemed 
                                 FROM loyalty_points 
                                 WHERE customer_id=$user_id 
                                 AND venue_id={$_SESSION['venue_id']} LIMIT 1");
        if($lp_check->num_rows > 0){
            $lp = $lp_check->fetch_assoc();
            $new_points = $lp['points_earned'] + $loyalty_points;
            $con->query("UPDATE loyalty_points 
                         SET points_earned=$new_points, last_updated=NOW() 
                         WHERE id={$lp['id']}");
        } else {
            $con->query("INSERT INTO loyalty_points (customer_id, venue_id, points_earned, points_redeemed) 
                         VALUES ($user_id, {$_SESSION['venue_id']}, $loyalty_points, 0)");
        }
    }
    $rule_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Bill - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --dark: #1F2937;
            --light: #F9FAFB;
            --gray: #6B7280;
            --border: #E5E7EB;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .invoice-container {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 40px 80px rgba(0, 0, 0, 0.2);
        }
        
        /* Invoice Header */
        .invoice-header {
            background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .restaurant-name {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }
        
        .invoice-title {
            font-size: 24px;
            font-weight: 600;
            opacity: 0.9;
            margin-bottom: 5px;
        }
        
        .invoice-number {
            font-size: 18px;
            opacity: 0.8;
        }
        
        /* Invoice Info */
        .invoice-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
            padding: 40px;
            background: var(--light);
        }
        
        .info-section h3 {
            font-size: 14px;
            text-transform: uppercase;
            color: var(--gray);
            letter-spacing: 1px;
            margin-bottom: 10px;
        }
        
        .info-section p {
            font-size: 16px;
            color: var(--dark);
            font-weight: 500;
        }
        
        /* Items Table */
        .invoice-items {
            padding: 0 40px;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }
        
        .items-table th {
            text-align: left;
            padding: 15px 0;
            border-bottom: 2px solid var(--border);
            color: var(--gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        
        .items-table td {
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
            color: var(--dark);
        }
        
        .item-name {
            font-weight: 500;
        }
        
        .item-quantity, .item-price, .item-total {
            text-align: center;
            font-weight: 600;
        }
        
        .item-total {
            color: var(--primary);
        }
        
        /* Totals */
        .invoice-totals {
            padding: 30px 40px;
            background: var(--light);
            border-top: 2px solid var(--border);
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
        }
        
        .total-label {
            color: var(--gray);
            font-size: 16px;
        }
        
        .total-value {
            font-weight: 600;
            color: var(--dark);
            font-size: 16px;
        }
        
        .grand-total {
            border-top: 2px solid var(--border);
            margin-top: 15px;
            padding-top: 20px;
        }
        
        .grand-total .total-label {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
        }
        
        .grand-total .total-value {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary);
        }
        
        /* Payment */
        .payment-section {
            padding: 40px;
            text-align: center;
            border-top: 2px dashed var(--border);
        }
        
        .payment-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 20px;
        }
        
        .payment-methods {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .payment-method {
            width: 60px;
            height: 40px;
            border: 2px solid var(--border);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-method:hover, .payment-method.active {
            border-color: var(--primary);
            background: var(--light);
            transform: translateY(-2px);
        }
        
        .pay-btn {
            background: var(--secondary);
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 20px;
        }
        
        .pay-btn:hover {
            background: #0DA271;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(16, 185, 129, 0.3);
        }
        
        /* Footer */
        .invoice-footer {
            padding: 30px 40px;
            background: var(--dark);
            color: white;
            text-align: center;
        }
        
        .footer-text {
            font-size: 14px;
            opacity: 0.8;
            margin-bottom: 5px;
        }
        
        /* No Bill */
        .no-bill {
            text-align: center;
            padding: 80px 40px;
        }
        
        .no-bill-icon {
            font-size: 80px;
            color: var(--gray);
            opacity: 0.3;
            margin-bottom: 20px;
        }
        
        .no-bill-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .no-bill-description {
            color: var(--gray);
            margin-bottom: 30px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <?php if ($bill): ?>
            <!-- Invoice Header -->
            <div class="invoice-header">
                <h1 class="restaurant-name">QRESTO</h1>
                <p class="invoice-title">RESTAURANT INVOICE</p>
                <p class="invoice-number">Invoice #<?php echo str_pad($bill['order_id'], 6, '0', STR_PAD_LEFT); ?></p>
            </div>
            
            <!-- Invoice Info -->
            <div class="invoice-info">
                <div class="info-section">
                    <h3>Bill To</h3>
                    <p><?php echo $_SESSION['user_name']; ?></p>
                    <p>Table <?php echo $bill['table_id']; ?></p>
                </div>
                
                <div class="info-section">
                    <h3>Invoice Details</h3>
                    <p>Date: <?php echo date('F j, Y', strtotime($bill['created_at'])); ?></p>
                    <p>Time: <?php echo date('g:i A', strtotime($bill['created_at'])); ?></p>
                    <p>Status: <span style="color: var(--secondary); font-weight: 600;"><?php echo ucfirst($bill['status']); ?></span></p>
                </div>
            </div>
            
            <!-- Items Table -->
            <div class="invoice-items">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 40%;">Item</th>
                            <th style="width: 20%;">Quantity</th>
                            <th style="width: 20%;">Unit Price</th>
                            <th style="width: 20%;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td class="item-name"><?php echo htmlspecialchars($item['name']); ?></td>
                            <td class="item-quantity"><?php echo $item['quantity']; ?></td>
                            <td class="item-price">$<?php echo number_format($item['price'], 2); ?></td>
                            <td class="item-total">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

         
            
            <!-- Totals -->
            <div class="invoice-totals">
                <div class="total-row">
                    <span class="total-label">Subtotal</span>
                    <span class="total-value">$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                
                <div class="total-row">
                    <span class="total-label">Tax (10%)</span>
                    <span class="total-value">$<?php echo number_format($tax_amount, 2); ?></span>
                </div>
                
                <div class="total-row">
                    <span class="total-label">Service Fee</span>
                    <span class="total-value">$<?php echo number_format($service_fee, 2); ?></span>
                </div>
                
                <div class="total-row grand-total">
                    <span class="total-label">Grand Total</span>
                    <span class="total-value">$<?php echo number_format($grand_total, 2); ?></span>
                </div>
            </div>
            
            <!-- Payment Section -->
            <div class="payment-section">
                <h3 class="payment-title">Select Payment Method</h3>
                
                <div class="payment-methods">
                    <div class="payment-method active" onclick="selectPayment('card')">💳</div>
                    <div class="payment-method" onclick="selectPayment('cash')">💵</div>
                    <div class="payment-method" onclick="selectPayment('mobile')">📱</div>
                </div>
                
                <button class="pay-btn" onclick="processPayment()">
                    Pay $<?php echo number_format($grand_total, 2); ?>
                </button>
            </div>
            
            <!-- Footer -->
            <div class="invoice-footer">
                <p class="footer-text">Thank you for dining with us!</p>
                <p class="footer-text">Qresto Digital Restaurant System</p>
                <p class="footer-text">© 2024 Qresto. All rights reserved.</p>
            </div>
        <?php else: ?>
            <!-- No Active Bill -->
            <div class="no-bill">
                <div class="no-bill-icon">💰</div>
                <h2 class="no-bill-title">No Active Bill</h2>
                <p class="no-bill-description">
                    There's no active bill for your table at the moment. 
                    Place an order first to generate your bill.
                </p>
                <a href="menu.php" style="display: inline-flex; align-items: center; gap: 10px; padding: 15px 30px; background: var(--primary); color: white; text-decoration: none; border-radius: 12px; font-weight: 600;">
                    <span>Browse Menu</span>
                    <span>→</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        let selectedPayment = 'card';
        
        function selectPayment(method) {
            selectedPayment = method;
            
            // Update UI
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
function processPayment() {
    if (confirm(`Process payment of $<?php echo isset($grand_total) ? number_format($grand_total, 2) : '0.00'; ?> via ${selectedPayment.toUpperCase()}?`)) {
        // Disable button immediately
        const btn = document.querySelector('.pay-btn');
        btn.disabled = true;
        btn.innerHTML = 'Processing...';

        // Send AJAX request to same page
        fetch("", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "pay_bill=1&order_id=<?php echo $bill ? $bill['order_id'] : 0; ?>"
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                btn.innerHTML = '✅ Payment Successful!';
                btn.style.background = '#10B981';

                // Remove bill UI immediately
                document.querySelector('.invoice-container').innerHTML = `
                    <div class="no-bill">
                        <div class="no-bill-icon">💰</div>
                        <h2 class="no-bill-title">No Active Bill</h2>
                        <p class="no-bill-description">
                            There's no active bill for your table at the moment. 
                            Place an order first to generate your bill.
                        </p>
                        <a href="menu.php" style="display: inline-flex; align-items: center; gap: 10px; padding: 15px 30px; background: var(--primary); color: white; text-decoration: none; border-radius: 12px; font-weight: 600;">
                            <span>Browse Menu</span>
                            <span>→</span>
                        </a>
                    </div>
                `;
            } else {
                btn.disabled = false;
                btn.innerHTML = 'Pay $<?php echo number_format($grand_total, 2); ?>';
                alert('Payment failed. Please try again.');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Pay $<?php echo number_format($grand_total, 2); ?>';
            alert('Error processing payment.');
            console.error(err);
        });
    }
}


        
        // Print invoice
        function printInvoice() {
            window.print();
        }
    </script>
</body>
</html>
<?php if (isset($con)) $con->close(); ?>
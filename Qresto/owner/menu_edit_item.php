<?php 
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

$item_id=intval($_GET['id']??0);
$item=get_menu_item($item_id);
if(!$item){
    die("Item not found.");
}
if($_SERVER['REQUEST_METHOD']==="POST"){
    $name=clean($_POST['name']);
    $price=floatval($_POST['price']);
    $desc=clean($_POST['description']);
    update_menu_item($item_id,$name,$price,$desc);
    set_flash("Item updated successfully.");
    redirect("manage_menu.php?category=".$item['category_id']);

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Item - Qresto</title>
    <style>
        :root {
            --primary: #4F46E5;
            --primary-dark: #4338CA;
            --secondary: #10B981;
            --danger: #EF4444;
            --warning: #F59E0B;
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .edit-container {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            width: 100%;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .header p {
            color: var(--gray);
            font-size: 16px;
        }
        
        /* Form Styling */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
            font-size: 16px;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .form-textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }
        
        .form-hint {
            font-size: 14px;
            color: var(--gray);
            margin-top: 5px;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 40px;
        }
        
        .btn {
            flex: 1;
            padding: 16px;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 16px;
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }
        
        .btn-cancel {
            background: var(--light);
            color: var(--dark);
            border: 1px solid var(--border);
        }
        
        .btn-cancel:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Price Display */
        .price-display {
            background: var(--light);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .price-icon {
            font-size: 24px;
            color: var(--primary);
        }
        
        .price-info h4 {
            color: var(--dark);
            margin-bottom: 5px;
            font-size: 16px;
        }
        
        .price-value {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .edit-container {
            animation: fadeIn 0.6s ease;
        }
    </style>
</head>
<body>
    <div class="edit-container">
        <div class="header">
            <h1>
                <span>✏️</span>
                <span>Edit Menu Item</span>
            </h1>
            <p>Update the details of your menu item below</p>
        </div>
        
        <!-- Current Price Display -->
        <div class="price-display">
            <div class="price-icon">💰</div>
            <div class="price-info">
                <h4>Current Price</h4>
                <div class="price-value">$<?= number_format($item['price'], 2); ?></div>
            </div>
        </div>
        
        <!-- Edit Form -->
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Item Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($item['name']); ?>" 
                       class="form-input" required>
                <div class="form-hint">Enter the name of your menu item</div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Price ($)</label>
                <input type="number" step="0.01" name="price" value="<?= $item['price']; ?>" 
                       class="form-input" required>
                <div class="form-hint">Set the price for this item</div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-textarea" 
                          placeholder="Describe this menu item..."><?= htmlspecialchars($item['description']); ?></textarea>
                <div class="form-hint">Optional: Add a description to help customers choose</div>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="btn btn-save">
                    <span>💾</span>
                    <span>Save Changes</span>
                </button>
                <a href="manage_menu.php?category=<?= $item['category_id']; ?>" class="btn btn-cancel">
                    <span>←</span>
                    <span>Cancel</span>
                </a>
            </div>
        </form>
    </div>
    
    <script>
        // Add button animations
        document.addEventListener('DOMContentLoaded', function() {
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.addEventListener('mouseenter', () => {
                    btn.style.transform = 'translateY(-3px)';
                });
                
                btn.addEventListener('mouseleave', () => {
                    btn.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>
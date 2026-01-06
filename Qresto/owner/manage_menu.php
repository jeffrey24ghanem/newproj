<?php
// manage_menu.php - COMPLETE CORRECTED VERSION
include_once("../system/auth.php");
require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");
include_once "../system/owner.php";
$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];
$venue_id = $_SESSION['venue_id'];
$branch_id = $_SESSION['branch_id'];
$categories = get_categories($branch_id);
$category_id = isset($_GET['category']) ? intval($_GET['category']) : null;

if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['add_item'])) {
    $name = clean($_POST['name']);
    $price = floatval($_POST['price']);
    $description = clean($_POST['description']);
    $cat_id = intval($_POST['category_id']);
    
    if ($name && $price > 0) {
        add_menu_item($cat_id, $name, $price, $description);
        set_flash("Item added successfully.");
        redirect("manage_menu.php?category=" . $cat_id);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu - Qresto</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
            margin-bottom: 30px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 32px;
            font-weight: 800;
            color: white;
            text-decoration: none;
        }
        
        .back-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .main-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            font-size: 28px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .flash-message {
            background: var(--secondary);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 600;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .category-selector {
            margin-bottom: 40px;
        }
        
        .selector-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 10px;
            font-size: 18px;
        }
        
        .selector-dropdown {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 16px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .selector-dropdown:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-full {
            grid-column: span 2;
        }
        
        .btn {
            padding: 15px 30px;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }
        
        .items-list {
            margin-top: 40px;
        }
        
        .items-header {
            font-size: 22px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .item-card {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .item-card:hover {
            background: white;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .item-info h4 {
            color: var(--dark);
            margin-bottom: 5px;
            font-size: 18px;
        }
        
        .item-price {
            color: var(--primary);
            font-weight: 600;
            font-size: 18px;
        }
        
        .item-description {
            color: var(--gray);
            font-size: 14px;
            margin-top: 5px;
        }
        
        .item-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit {
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .btn-edit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--dark);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .main-card {
                padding: 20px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-full {
                grid-column: span 1;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="dashboard.php" class="back-btn">
                ← Back to Dashboard
            </a>
            <a href="dashboard.php" class="logo">
                <span style="font-size: 40px;">🍽️</span>
                <span>Qresto Menu</span>
            </a>
        </div>
        
        <div class="main-card">
            <div class="card-header">
                <span>📋</span>
                <span>Menu Management</span>
            </div>
            
            <?php if(isset($_SESSION['flash'])): ?>
                <div class="flash-message">
                    <?php 
                    echo htmlspecialchars($_SESSION['flash']);
                    unset($_SESSION['flash']);
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="category-selector">
                <label class="selector-label">📁 Select Category</label>
                <form method="GET">
                    <select name="category" class="selector-dropdown" onchange="this.form.submit()">
                        <option value="">Choose a category to manage...</option>
                        <?php 
                        // Reset categories pointer to beginning
                        if ($categories) {
                            // Store categories in array for reuse
                            $categories_data = [];
                            while($c = $categories->fetch_assoc()) {
                                $categories_data[] = $c;
                            }
                            
                            foreach($categories_data as $c): 
                        ?>
                            <option value="<?= $c['category_id']; ?>" 
                                <?= ($category_id == $c['category_id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php 
                            endforeach; 
                            
                            // Reset for potential reuse
                            $categories = new mysqli_result_wrapper($categories_data);
                        }
                        ?>
                    </select>
                </form>
            </div>
            
            <?php if($category_id): ?>
                <div style="margin-bottom: 40px;">
                    <h3 class="items-header">
                        <span>➕</span>
                        <span>Add New Item</span>
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="category_id" value="<?= $category_id ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Item Name</label>
                                <input type="text" name="name" class="form-input" placeholder="Enter item name" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Price ($)</label>
                                <input type="number" step="0.01" name="price" class="form-input" placeholder="0.00" required>
                            </div>
                            <div class="form-group form-full">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-textarea" placeholder="Enter item description (optional)"></textarea>
                            </div>
                        </div>
                        <button name="add_item" class="btn btn-primary">
                            <span>➕</span>
                            <span>Add Item to Menu</span>
                        </button>
                    </form>
                </div>
                
                <div class="items-list">
                    <h3 class="items-header">
                        <span>📝</span>
                        <span>Menu Items</span>
                    </h3>
                    
                    <?php
                    $items = get_items_by_category($category_id);
                    if($items && $items->num_rows > 0): 
                        while($i = $items->fetch_assoc()): 
                    ?>
                        <div class="item-card">
                            <div class="item-info">
                                <h4><?= htmlspecialchars($i['name']) ?></h4>
                                <div class="item-price">$<?= number_format($i['price'], 2); ?></div>
                                <?php if(!empty($i['description'])): ?>
                                    <div class="item-description"><?= htmlspecialchars($i['description']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="item-actions">
                                <a href="menu_edit_item.php?id=<?= $i['item_id']; ?>" class="btn-edit">
                                    <span>✏️</span>
                                    <span>Edit</span>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <h3>📭 No Items in This Category</h3>
                            <p>Add your first item using the form above.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>📂 Select a Category</h3>
                    <p>Choose a category from the dropdown above to start managing menu items.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const itemCards = document.querySelectorAll('.item-card');
            itemCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateX(0)';
                }, index * 100);
            });
            
            const buttons = document.querySelectorAll('.btn, .btn-edit');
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
<?php
// Helper class to simulate mysqli_result for array data
class mysqli_result_wrapper {
    private $data;
    private $position = 0;
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    public function fetch_assoc() {
        if ($this->position < count($this->data)) {
            return $this->data[$this->position++];
        }
        return false;
    }
    
    public function num_rows() {
        return count($this->data);
    }
    
    public function data_seek($offset) {
        $this->position = $offset;
    }
}
?>
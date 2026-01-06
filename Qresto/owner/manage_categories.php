<?php 
include_once("../system/auth.php");
// require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

$context = load_owner_branch_context($_SESSION['user_id']);

if (!$context) {
    die("No venue or branch assigned to this owner.");
}

$_SESSION['venue_id']  = $context['venue_id'];
$_SESSION['branch_id'] = $context['branch_id'];
$_SESSION['branch_name'] = $context['branch_name'];

$venue_id = $_SESSION['venue_id'];
$branch_id = $_SESSION['branch_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=clean($_POST['name']);
    if(!empty($name)){
        add_category($branch_id,$name);
        set_flash("Category added successfully");
        redirect("manage_categories.php");
    }else{
        set_flash("Category name cannot be empty");
}
}
if(isset($_GET['delete'])){
    $cat_id=intval($_GET['delete']);
    delete_category($cat_id);
    set_flash("Category deleted successfully");
    redirect("manage_categories.php");
}
else{
  
    $categories=get_categories($branch_id);

}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Qresto</title>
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
        
        /* Header */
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
        
        /* Main Card */
        .main-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            margin-bottom: 30px;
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
        
        /* Flash Message */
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
        
        /* Form */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .form-input {
            width: 100%;
            padding: 15px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .submit-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .submit-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }
        
        /* Categories List */
        .categories-list {
            margin-top: 40px;
        }
        
        .categories-header {
            font-size: 22px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background: var(--light);
            border-radius: 12px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        
        .category-item:hover {
            background: white;
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .category-name {
            font-weight: 600;
            color: var(--dark);
            font-size: 18px;
        }
        
        .delete-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 14px;
        }
        
        .delete-btn:hover {
            background: #DC2626;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <a href="dashboard.php" class="back-btn">
                ← Back to Dashboard
            </a>
            <a href="dashboard.php" class="logo">
                <span style="font-size: 40px;">🏷️</span>
                <span>Qresto Categories</span>
            </a>
        </div>
        
        <!-- Main Card -->
        <div class="main-card">
            <div class="card-header">
                <span>📝</span>
                <span>Manage Menu Categories</span>
            </div>
            
            <?php 
            if(isset($_SESSION['flash'])): 
            ?>
                <div class="flash-message">
                    <?php 
                    echo htmlspecialchars($_SESSION['flash']);
                    unset($_SESSION['flash']);
                    ?>
                </div>
            <?php endif; ?>
            
            <!-- Add Category Form -->
            <div style="margin-bottom: 40px;">
                <h3 class="categories-header">
                    <span>➕</span>
                    <span>Add New Category</span>
                </h3>
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-input" 
                               placeholder="Ex: Appetizers, Main Course, Desserts" required>
                    </div>
                    <button type="submit" name="add_cat" class="submit-btn">
                        <span>➕</span>
                        <span>Add Category</span>
                    </button>
                </form>
            </div>
            
            <!-- Existing Categories -->
            <div class="categories-list">
                <h3 class="categories-header">
                    <span>📋</span>
                    <span>Existing Categories</span>
                </h3>
                
                <?php if($categories && $categories->num_rows > 0): ?>
                    <?php while($c = $categories->fetch_assoc()): ?>
                    <div class="category-item">
                        <div class="category-name">
                            <?= htmlspecialchars($c['name']); ?>
                        </div>
                        <a href="?delete=<?= $c['category_id']; ?>" 
                           class="delete-btn" 
                           onclick="return confirm('Are you sure you want to delete this category? This will also delete all items in this category.');">
                            <span>🗑️</span>
                            <span>Delete</span>
                        </a>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>📭 No Categories Found</h3>
                        <p>Start by adding your first category above.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            const categoryItems = document.querySelectorAll('.category-item');
            categoryItems.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    item.style.transition = 'all 0.5s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateX(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
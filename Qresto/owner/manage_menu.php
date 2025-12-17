<?php
include_once ("../system/auth.php");
require_owner();
include_once ("../system/owner.php");
include_once ("../system/utils.php");
$venue_id=1;
$categories=get_categories($venue_id);
$category_id=isset($_GET['category']    )?intval($_GET['category']):null;
if($_SERVER['REQUEST_METHOD']==="POST" && isset($_POST['add_item'])){
$name=clean($_POST['name']);
$price=floatval($_POST['price']);
$description=clean($_POST['description']);
$cat_id=intval($_POST['category_id']);
if($name && $price>0){
    add_menu_item($cat_id,$name,$price,$description);
    set_flash("Item added successfully.");
    redirect("manage_menu.php?category=".$cat_id);
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Menu-Qresto</title>
    <link rel="stylesheet" href="../assets/styles.css">
    <link rel="stylesheet" href="https://cdnjsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-3">
        <a href="dashboard.php" class="navbar-brand">← Dashboard</a>    
        <span class="navbar-text text-white">Menu Management</span>
    </nav>
    <div class="container my-4">
        <?php flash_message();?>
        <form method="GET" class="mb-4">
            <label for="category" class="form-label">Select Category</label>
            <select name="category" class="form-select" onchange="this.form.submit()" required>
            <option value="">Choose Category</option>
            <?php while($c=$categories->fetch_assoc()):?>
                <option value="<?= $c['category_id']; ?>" <?= ($category_id==$c['category_id'])?'selected' :''; ?>>
                    <?= htmlspecialchars($c['name']) ?>
                </option>
            <?php endwhile; ?>
            </select>
        </form>
        <?php if($category_id): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">Add New Item</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="category_id" value="<?= $category_id ?>">
                        <div class="mb-2">
                            <input type="text" name="name" class="form-control" placeholder="Item name" required>
                        </div>
                        <div class="mb-2">
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="Price" required>
                        </div>
                        <div class="mb-2">
                            <textarea name="description" class="form-control" placeholder="Description"></textarea>
                        </div>
                        <button name="add_item" class="btn btn-primary">Add Item</button>
                    </form>

                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-header">Item</div>
                <ul class="list-group list-group-flush">
                    <?php
                    $items=get_items_by_category($category_id);
                    while($i=$items ->fetch_assoc()):?>
                    <li class="list-group-item d-flex justify-content-between">
                        <div>
                            <strong><?= htmlspecialchars($i['name']) ?></strong>
                            <small>$<?= number_format($i['price'],2); ?></small>
                        </div>
                        <div>
                            <a href="menu_edit_item.php?id=<?= $i['item_id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
    </div>
    <?php endif; ?>
</body>
</html>
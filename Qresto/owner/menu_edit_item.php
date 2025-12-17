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
    <title>Edit Item</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">    
</head>
<body class="bg-light">
    <div class="container my-5">
        <h3>Edit Menu Item</h3>
        <form method="POST">
            <div class="mb-2">
                <label>Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($item['name']); ?>" class="form-control">
            </div>
            <div class="mb-2">
                <label>price</label>
                <input type="number" step="0.01" name="price" value="<?= $item['price']; ?>" class="form-control">
            </div>
            <div class="mb-2">
                <label>Description</label>
                <textarea name="description" class="form-control"><?= htmlspecialchars($item['description']); ?></textarea>
            </div>
    
         <button class="btn btn-success">Save</button>
         <a href="manage_menu.php?category=<?= $item['category_id']; ?>" class="btn btn-secondary ">Cancel</a>
        </form>
    </div>
    
</body>
</html>
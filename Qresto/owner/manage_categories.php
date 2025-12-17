<?php 
include_once("../system/auth.php");
// require_owner();
include_once("../system/owner.php");
include_once("../system/utils.php");

//for now we will use a hardcoded venue id
$venue_id=1;
if($_SERVER['REQUEST_METHOD']==='POST'){
    $name=clean($_POST['name']);
    if(!empty($name)){
        add_category($venue_id,$name);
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
  
    $categories=get_categories($venue_id);

}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Qresto Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark  px-3">
        <a href="dashboard.php" class="navbar-brand">← Back to Dashboard</a>"
        <span class="navbar-text text-white">Manage Categories</span>
    </nav>
    <div class="container mt-4">
        <?php flash_message(); ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header">
               <h4>Add New Category</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="name" class="form-label">Category Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Ex : Appetizers" required>
                    </div>
                    <button type="submit" name="add_cat" class="btn btn-primary">Add Category</button>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header">
                <h4>Existing Categories</h4>
            </div>
            <ul class="list-group list-group-flush">
                <?php 
                while($c=$categories->fetch_assoc()): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <?php  htmlspecialchars($c['name']); ?>
                <a href="?delete=<?php $c['category_id'];?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?');">delete</a>
                </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>
    
</body>
</html>
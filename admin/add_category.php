<?php
session_start();
include '../database.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php'); exit;
}
$msg = '';
if(isset($_POST['add'])){
    $cat = $conn->real_escape_string($_POST['category']);
    if($cat != ''){
        $conn->query("INSERT INTO categories (category_name) VALUES ('$cat')");
        $msg = 'Category added.';
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Add Category</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <h4>Add Category</h4>
  <?php if($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>
  <form method="post">
    <div class="form-group">
      <input type="text" name="category" class="form-control" placeholder="Category name" required>
    </div>
    <button class="btn btn-primary" name="add">Add</button>
    <a href="dashboard.php" class="btn btn-link">Back</a>
  </form>
</div>
</body>
</html>
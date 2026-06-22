<?php
session_start();
include '../database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// Validate id
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$id = (int) $_GET['id'];

// Handle form submit (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['category_name']);

    if ($name !== '') {
        $stmt = $conn->prepare("UPDATE categories SET category_name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $id);

        if ($stmt->execute()) {
            $_SESSION['flash'] = "Category updated successfully.";
            $stmt->close();
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Failed to update category.";
        }

        $stmt->close();
    } else {
        $error = "Category name cannot be empty.";
    }
}

// Fetch existing category data
$stmt = $conn->prepare("SELECT category_name FROM categories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();
$stmt->close();

if (!$category) {
    $_SESSION['flash'] = "Category not found.";
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Edit Category</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Edit Category</h3>
    <a href="dashboard.php" class="btn btn-secondary btn-sm">Back to Dashboard</a>
  </div>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <label for="category_name">Category Name</label>
      <input
        type="text"
        name="category_name"
        id="category_name"
        class="form-control"
        value="<?php echo htmlspecialchars($category['category_name']); ?>"
        required
      >
    </div>
    <button type="submit" class="btn btn-primary">Update Category</button>
  </form>
</div>
</body>
</html>

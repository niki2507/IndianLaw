<?php
session_start();
include '../database.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php'); exit;
}

$res = $conn->query("SELECT l.*, c.category_name FROM laws l LEFT JOIN categories c ON l.category_id=c.id ORDER BY l.created_at DESC");

if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    # delete file
    $row = $conn->query("SELECT file_path FROM laws WHERE id=$id")->fetch_assoc();
    if($row && file_exists(__DIR__ . '/../' . $row['file_path'])) unlink(__DIR__ . '/../' . $row['file_path']);
    $conn->query("DELETE FROM laws WHERE id=$id");
    header('Location: manage_laws.php'); exit;
}

?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Manage Laws</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <h4>Manage Documents</h4>
  <a href="dashboard.php" class="btn btn-link">Back</a>
  <table class="table table-striped mt-3">
    <thead><tr><th>Title</th><th>Category</th><th>Lawyer</th><th>Uploaded</th><th>Actions</th></tr></thead>
    <tbody>
      <?php while($r = $res->fetch_assoc()): ?>
      <tr>
        <td><?php echo htmlspecialchars($r['title']); ?></td>
        <td><?php echo htmlspecialchars($r['category_name']); ?></td>
        <td><?php echo htmlspecialchars($r['lawyer_name']); ?></td>
        <td><?php echo $r['created_at']; ?></td>
        <td>
          <a href="../<?php echo $r['file_path']; ?>" class="btn btn-sm btn-success" download>Download</a>
          <a href="manage_laws.php?delete=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>
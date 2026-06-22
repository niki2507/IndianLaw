<?php
session_start();
include '../database.php';
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header('Location: ../index.php'); exit;
}

$msg='';
// fetch categories
$cats = $conn->query("SELECT * FROM categories");

if(isset($_POST['upload'])){
    $title = $conn->real_escape_string($_POST['title']);
    $desc = $conn->real_escape_string($_POST['description']);
    $cat = intval($_POST['category']);
    $keywords = $conn->real_escape_string($_POST['keywords']);
    $lawyer = $conn->real_escape_string($_POST['lawyer']);
    $mobile = $conn->real_escape_string($_POST['mobile']);

    if(isset($_FILES['file']) && $_FILES['file']['error'] == 0){
        $filename = time() . '_' . basename($_FILES['file']['name']);
        $target = __DIR__ . '/../uploads/' . $filename;
        if(move_uploaded_file($_FILES['file']['tmp_name'], $target)){
            $path = 'uploads/' . $filename;
            $conn->query("INSERT INTO laws (title, description, category_id, keywords, file_path, lawyer_name, lawyer_mobile)
                          VALUES ('$title','$desc',$cat,'$keywords','$path','$lawyer','$mobile')");
            $msg = 'Uploaded successfully.';
        } else { $msg = 'Failed to move uploaded file.'; }
    } else { $msg = 'Please upload a file.'; }
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Upload Law</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <h4>Upload Law / Document</h4>
  <?php if($msg): ?><div class="alert alert-info"><?php echo $msg; ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <div class="form-group">
      <input type="text" name="title" class="form-control" placeholder="Document Title" required>
    </div>
    <div class="form-group">
      <textarea name="description" class="form-control" placeholder="Short description"></textarea>
    </div>
    <div class="form-group">
      <select name="category" class="form-control" required>
        <option value="">-- Select Category --</option>
        <?php while($c = $cats->fetch_assoc()): ?>
          <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['category_name']); ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="form-group">
      <input type="text" name="keywords" class="form-control" placeholder="keywords, comma separated">
    </div>
    <div class="form-group">
      <input type="text" name="lawyer" class="form-control" placeholder="Lawyer / Consultant Name">
    </div>
    <div class="form-group">
      <input type="text" name="mobile" class="form-control" placeholder="Lawyer contact number">
    </div>
    <div class="form-group">
      <input type="file" name="file" class="form-control-file" required>
    </div>
    <button class="btn btn-success" name="upload">Upload</button>
    <a href="dashboard.php" class="btn btn-link">Back</a>
  </form>
</div>
</body>
</html>
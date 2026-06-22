<?php
session_start();
include '../database.php';

// Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// Validate category id
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$categoryId = (int) $_GET['id'];

// Fetch category info
$stmt = $conn->prepare("SELECT category_name FROM categories WHERE id = ?");
if (!$stmt) {
    die("DB error (prepare category): " . $conn->error);
}
$stmt->bind_param("i", $categoryId);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();
$stmt->close();

if (!$category) {
    $_SESSION['flash'] = "Category not found.";
    header('Location: dashboard.php');
    exit;
}

$error = "";
$success = "";

// Handle form submit to add concern details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['concern_title'] ?? "");
    $description  = trim($_POST['concern_description'] ?? "");
    $articleName  = trim($_POST['article_name'] ?? "");
    $department   = trim($_POST['department'] ?? "");

    // Basic validation
    if ($title === "" || $description === "" || $articleName === "" || $department === "") {
        $error = "All fields (title, description, article name, department) are required.";
    } elseif (!isset($_FILES['concern_file']) || $_FILES['concern_file']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please upload a file.";
    } else {
        // File upload handling
        $file      = $_FILES['concern_file'];
        $fileName  = $file['name'];
        $fileTmp   = $file['tmp_name'];

        $uploadDir = '../uploads/'; // Make sure this folder exists and is writable
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed)) {
            $error = "Invalid file type. Allowed: pdf, doc, docx, jpg, jpeg, png.";
        } else {
            // Sanitize and make file name unique
            $safeName = preg_replace('/[^A-Za-z0-9_\.-]/', '_', $fileName);
            $newName  = time() . '_' . $safeName;
            $target   = $uploadDir . $newName;

            if (move_uploaded_file($fileTmp, $target)) {
                // Store relative path for frontend usage
                $relativePath = 'uploads/' . $newName;

                // Insert into laws table as concern detail
                // Make sure 'laws' has these columns:
                // id, category_id, title, description, article_name, department, file_path
                $stmt = $conn->prepare("
                    INSERT INTO laws (category_id, title, description, article_name, department, file_path)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                if (!$stmt) {
                    $error = "Database error (prepare insert): " . $conn->error;
                } else {
                    $stmt->bind_param(
                        "isssss",
                        $categoryId,
                        $title,
                        $description,
                        $articleName,
                        $department,
                        $relativePath
                    );

                    if ($stmt->execute()) {
                        $success = "Concern details added successfully.";
                    } else {
                        $error = "Failed to add concern details: " . $stmt->error;
                    }
                    $stmt->close();
                }
            } else {
                $error = "Failed to upload file.";
            }
        }
    }
}

// Fetch existing concerns for this category
$concernsStmt = $conn->prepare("
    SELECT id, title, description, article_name, department, file_path
    FROM laws
    WHERE category_id = ?
    ORDER BY id DESC
");
if (!$concernsStmt) {
    die("DB error (prepare list): " . $conn->error);
}
$concernsStmt->bind_param("i", $categoryId);
$concernsStmt->execute();
$concernsResult = $concernsStmt->get_result();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Category Concerns - <?php echo htmlspecialchars($category['category_name']); ?></title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Category: <?php echo htmlspecialchars($category['category_name']); ?></h3>
    <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back to Dashboard</a>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
  <?php endif; ?>

  <!-- Form to add concern details -->
  <div class="card mb-4">
    <div class="card-header">
      Add Concern Details
    </div>
    <div class="card-body">
      <form method="post" enctype="multipart/form-data">
        <div class="form-group">
          <label for="concern_title">Title</label>
          <input type="text" name="concern_title" id="concern_title" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="concern_description">Small Description</label>
          <textarea name="concern_description" id="concern_description" rows="3" class="form-control" required></textarea>
        </div>

        <div class="form-group">
          <label for="article_name">Article Name</label>
          <input type="text" name="article_name" id="article_name" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="department">Concerned Department (Government Body)</label>
          <input type="text" name="department" id="department" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="concern_file">Upload File (PDF/DOC/DOCX/JPG/PNG)</label>
          <input type="file" name="concern_file" id="concern_file" class="form-control-file" required>
        </div>

        <button type="submit" class="btn btn-primary">Save Concern</button>
      </form>
    </div>
  </div>

  <!-- List existing concerns -->
  <h5>Existing Concerns in this Category</h5>
  <?php if ($concernsResult->num_rows > 0): ?>
    <table class="table table-bordered table-striped mt-2">
      <thead>
        <tr>
          <th style="width: 60px;">ID</th>
          <th style="width: 180px;">Title</th>
          <th style="width: 180px;">Article</th>
          <th style="width: 200px;">Department</th>
          <th style="width: 140px;">File</th>
          <th>Description</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $concernsResult->fetch_assoc()): ?>
          <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['article_name']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td>
              <?php if (!empty($row['file_path'])): ?>
                <a href="../<?php echo htmlspecialchars($row['file_path']); ?>" target="_blank">View File</a>
              <?php else: ?>
                <span class="text-muted">No file</span>
              <?php endif; ?>
            </td>
            <td><?php echo nl2br(htmlspecialchars($row['description'])); ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p class="text-muted mt-2">No concern details added yet for this category.</p>
  <?php endif; ?>

</div>
</body>
</html>
<?php
$concernsStmt->close();
?>

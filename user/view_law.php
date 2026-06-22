<?php
session_start();
include '../database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: ../index.php');
    exit;
}

// Small helper to log user activity (view law)
function log_activity($conn, $userId, $actionType, $detailArr = [], $documentId = null) {
    if (!$userId) return;
    $ip     = $_SERVER['REMOTE_ADDR'] ?? null;
    $detail = json_encode($detailArr);

    // Make sure you have user_activity table created as discussed earlier
    $stmt = $conn->prepare("
        INSERT INTO user_activity (user_id, action_type, action_detail, document_id, ip_address)
        VALUES (?, ?, ?, ?, ?)
    ");
    if ($stmt) {
        $stmt->bind_param('issis', $userId, $actionType, $detail, $documentId, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

$id  = intval($_GET['id'] ?? 0);
$row = null;

if ($id > 0) {
    // Use prepared statement for safety
    $stmt = $conn->prepare("
        SELECT l.*, c.category_name
        FROM laws l
        LEFT JOIN categories c ON l.category_id = c.id
        WHERE l.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows) {
        $row = $res->fetch_assoc();

        // Log that user viewed this law/document
        $userId = $_SESSION['user_id'] ?? null;
        log_activity($conn, $userId, 'view_law', [
            'law_id'   => $id,
            'title'    => $row['title'] ?? null,
            'category' => $row['category_name'] ?? null
        ], $id);
    }
    $stmt->close();
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>View Document</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet"
      href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<!-- Optional: your custom CSS for consistent styling -->
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="container mt-4">
  <a href="dashboard.php" class="btn btn-link">&larr; Back</a>

  <?php if (!$row): ?>
    <div class="alert alert-danger mt-3">Document not found.</div>

  <?php elseif (!empty($row['is_deleted']) && $row['is_deleted'] == 1): ?>
    <!-- If admin has soft-deleted this law/document -->
    <div class="alert alert-warning mt-3">
      This document has been removed by the admin.
    </div>

  <?php else: ?>
    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <h4 class="card-title">
          <?php echo htmlspecialchars($row['title']); ?>
        </h4>

        <small class="text-muted d-block mb-2">
          Category:
          <?php echo htmlspecialchars($row['category_name'] ?? 'Uncategorized'); ?>
          |
          Uploaded:
          <?php echo htmlspecialchars($row['created_at'] ?? ''); ?>
        </small>

        <p class="mt-3">
          <?php echo nl2br(htmlspecialchars($row['description'] ?? '')); ?>
        </p>

        <p>
          <b>Keywords:</b>
          <?php echo htmlspecialchars($row['keywords'] ?? ''); ?>
        </p>

        <p>
          <b>Lawyer:</b>
          <?php echo htmlspecialchars($row['lawyer_name'] ?? ''); ?>
          (<?php echo htmlspecialchars($row['lawyer_mobile'] ?? ''); ?>)
        </p>

        <?php if (!empty($row['file_path'])): ?>
          <a href="../<?php echo htmlspecialchars($row['file_path']); ?>"
             download
             class="btn btn-success">
            Download Document
          </a>
        <?php else: ?>
          <div class="alert alert-info mt-2">
            No file attached for this document.
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
</body>
</html>

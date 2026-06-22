<?php
session_start();
include '../database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// TEMP (while debugging): show errors – you can remove later
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ---------- HANDLE FEEDBACK STATUS UPDATE (Solved / Rejected) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'], $_POST['action'])) {
    $feedbackId = (int)$_POST['feedback_id'];
    $newStatus = null;

    if ($_POST['action'] === 'resolve') {
        $newStatus = 'resolved';
    } elseif ($_POST['action'] === 'reject') {
        $newStatus = 'ignored'; // stored as 'ignored', shown as "Rejected"
    }

    if ($newStatus !== null) {
        $stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $newStatus, $feedbackId);
            if ($stmt->execute()) {
                $_SESSION['flash'] = "Feedback #{$feedbackId} marked as " . ($newStatus === 'resolved' ? "Solved" : "Rejected") . ".";
            } else {
                $_SESSION['flash'] = "Error updating feedback status.";
            }
            $stmt->close();
        } else {
            $_SESSION['flash'] = "Database error: " . $conn->error;
        }
    }

    header("Location: feedback_list.php");
    exit;
}
/* ---------------------------------------------------------------------- */

// FETCH ALL FEEDBACK WITH USER EMAIL
$sql = "
    SELECT f.*, u.username, u.email 
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    ORDER BY f.submitted_at DESC
";
$feedbackRes = $conn->query($sql);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>All Feedback - Admin</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
  body {
    background-color: #f5f7fb;
  }
  .page-header {
    margin-top: 20px;
    margin-bottom: 15px;
  }
  .badge-status {
    font-size: 11px;
    padding: 4px 7px;
    border-radius: 999px;
  }
  .badge-new {
    background-color: #ffc107;
    color: #212529;
  }
  .badge-resolved {
    background-color: #28a745;
    color: #fff;
  }
  .badge-rejected {
    background-color: #dc3545;
    color: #fff;
  }
</style>
</head>
<body>
<div class="container mt-3">

  <div class="d-flex justify-content-between align-items-center page-header">
    <h3><i class="fas fa-comment-alt"></i> All User Feedback</h3>
    <div>
      <a href="dashboard.php" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
      </a>
    </div>
  </div>

  <?php if (isset($_SESSION['flash'])): ?>
    <div class="alert alert-info">
      <?php 
        echo $_SESSION['flash']; 
        unset($_SESSION['flash']);
      ?>
    </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-body p-0">
      <?php if ($feedbackRes && $feedbackRes->num_rows > 0): ?>
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th style="width:50px;">#</th>
                <th>User</th>
                <th>Email</th>
                <th>Message</th>
                <th>Submitted At</th>
                <th>Status</th>
                <th style="width: 200px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($fb = $feedbackRes->fetch_assoc()): ?>
                <tr>
                  <td><?php echo (int)$fb['id']; ?></td>
                  <td>
                    <?php 
                      $displayName = $fb['username'] ?: ('User ID: '.$fb['user_id']);
                      echo htmlspecialchars($displayName);
                    ?>
                  </td>
                  <td>
                    <?php 
                      if (!empty($fb['email'])) {
                          echo htmlspecialchars($fb['email']);
                      } else {
                          echo '<span class="text-muted">No email</span>';
                      }
                    ?>
                  </td>
                  <td style="max-width: 350px;">
                    <?php echo nl2br(htmlspecialchars($fb['message'])); ?>
                  </td>
                  <td><?php echo htmlspecialchars($fb['submitted_at']); ?></td>
                  <td>
                    <?php
                      $status = $fb['status'];
                      if ($status === 'resolved') {
                          echo '<span class="badge badge-status badge-resolved">Solved</span>';
                      } elseif ($status === 'ignored') {
                          echo '<span class="badge badge-status badge-rejected">Rejected</span>';
                      } else {
                          echo '<span class="badge badge-status badge-new">New</span>';
                      }
                    ?>
                  </td>
                  <td>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="feedback_id" value="<?php echo (int)$fb['id']; ?>">
                      <button type="submit" name="action" value="resolve" class="btn btn-success btn-sm mb-1">
                        <i class="fas fa-check"></i> Solved
                      </button>
                    </form>
                    <form method="post" class="d-inline">
                      <input type="hidden" name="feedback_id" value="<?php echo (int)$fb['id']; ?>">
                      <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm mb-1">
                        <i class="fas fa-times"></i> Rejected
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="p-3 mb-0 text-muted">No feedback submitted yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>

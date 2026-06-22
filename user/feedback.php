<?php
session_start();
include '../database.php';

// Only logged-in user can give feedback
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: ../index.php');
    exit;
}

$userId   = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
$email    = isset($_SESSION['email']) ? $_SESSION['email'] : '';

$feedbackMsg = "";

// When user submits feedback
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['feedback_message'])) {
    $message = trim($_POST['feedback_message']);

    if ($message === "") {
        $feedbackMsg = "Please enter your feedback before submitting.";
    } else {
        // Insert into feedback table
        // feedback table columns: id, user_id, message, status, submitted_at
        $stmt = $conn->prepare("
            INSERT INTO feedback (user_id, message, status, submitted_at)
            VALUES (?, ?, 'new', NOW())
        ");

        if ($stmt) {
            $stmt->bind_param("is", $userId, $message);
            if ($stmt->execute()) {
                $feedbackMsg = "Thank you, your feedback has been submitted.";
            } else {
                // If something is wrong with table/columns you will see it here
                $feedbackMsg = "Error while saving feedback: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $feedbackMsg = "Database error: " . $conn->error;
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Give Feedback</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<!-- Font Awesome for icon (optional) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body style="background-color:#f5f7fb;">

<div class="container mt-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
      <i class="fas fa-comment-dots"></i> Give Feedback
    </h4>
    <a href="dashboard.php" class="btn btn-secondary btn-sm">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>

  <div class="card">
    <div class="card-body">
      <p class="mb-2">
        Logged in as: <strong><?php echo htmlspecialchars($username); ?></strong>
        <?php if ($email): ?>
          <span class="text-muted">(<?php echo htmlspecialchars($email); ?>)</span>
        <?php endif; ?>
      </p>

      <?php if (!empty($feedbackMsg)): ?>
        <div class="alert alert-info">
          <?php echo htmlspecialchars($feedbackMsg); ?>
        </div>
      <?php endif; ?>

      <form method="post">
        <div class="form-group">
          <label for="feedback_message">Your feedback about the website / laws content</label>
          <textarea 
            class="form-control" 
            id="feedback_message" 
            name="feedback_message" 
            rows="4" 
            required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-paper-plane"></i> Submit Feedback
        </button>
      </form>
    </div>
  </div>

</div>
</body>
</html>

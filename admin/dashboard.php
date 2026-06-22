<?php
session_start();
include '../database.php';

// ensure only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// prepare current user info
$currentUser = [
    'id' => null,
    'username' => 'admin',
    'name' => 'Admin',
    'email' => '',
    'role' => $_SESSION['role'] ?? 'admin',
    'avatar' => null,
];

if (!empty($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $uStmt = $conn->prepare("SELECT id, username, name, email, role, avatar FROM users WHERE id = ? LIMIT 1");
    if ($uStmt) {
        $uStmt->bind_param('i', $uid);
        $uStmt->execute();
        $res = $uStmt->get_result();
        if ($res && $res->num_rows === 1) {
            $usr = $res->fetch_assoc();
            $currentUser['id'] = (int)$usr['id'];
            $currentUser['username'] = $usr['username'] ?: $usr['name'] ?: 'admin';
            $currentUser['name'] = $usr['name'] ?: $usr['username'];
            $currentUser['email'] = $usr['email'];
            $currentUser['role'] = $usr['role'] ?? $currentUser['role'];
            // prefer stored avatar, otherwise gravatar fallback
            if (!empty($usr['avatar'])) {
                $currentUser['avatar'] = $usr['avatar'];
            } elseif (!empty($usr['email'])) {
                $hash = md5(strtolower(trim($usr['email'])));
                $currentUser['avatar'] = "https://www.gravatar.com/avatar/{$hash}?s=160&d=identicon";
            }
        }
        $uStmt->close();
    }
}

/* ---------- HANDLE FEEDBACK STATUS UPDATE (Solved / Rejected) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'], $_POST['action'])) {
    $fid = (int)$_POST['feedback_id'];
    $newStatus = null;

    if ($_POST['action'] === 'resolve') {
        $newStatus = 'resolved';
    } elseif ($_POST['action'] === 'reject') {
        $newStatus = 'ignored';
    }

    if ($newStatus !== null) {
        $stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $newStatus, $fid);
            if ($stmt->execute()) {
                $_SESSION['flash'] = "Feedback #{$fid} marked as " . ($newStatus === 'resolved' ? 'Solved' : 'Rejected') . ".";
            } else {
                $_SESSION['flash'] = "Error updating feedback status.";
            }
            $stmt->close();
        } else {
            $_SESSION['flash'] = "DB error: " . $conn->error;
        }
    }

    header('Location: dashboard.php');
    exit;
}
/* ---------------------------------------------------------------------- */

// fetch counts
$cats = (int)$conn->query("SELECT COUNT(*) as c FROM categories")->fetch_assoc()['c'];
$laws = (int)$conn->query("SELECT COUNT(*) as c FROM laws")->fetch_assoc()['c'];

// feedback stats
$feedbackCount = $newFeedbackCount = $resolvedFeedbackCount = 0;
$latestFeedback = $dailyStats = $monthlyStats = [];

// total feedback
$res = $conn->query("SELECT 
                        COUNT(*) AS total,
                        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_count,
                        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count
                     FROM feedback");
if ($res && $row = $res->fetch_assoc()) {
    $feedbackCount = (int)$row['total'];
    $newFeedbackCount = (int)$row['new_count'];
    $resolvedFeedbackCount = (int)$row['resolved_count'];
}

// latest 5 feedback
$fbRes = $conn->query("
    SELECT f.*, u.username 
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    ORDER BY f.submitted_at DESC
    LIMIT 5
");
if ($fbRes && $fbRes->num_rows > 0) {
    while ($fbRow = $fbRes->fetch_assoc()) {
        $latestFeedback[] = $fbRow;
    }
}

// feedback per day (last 7 days)
$dailyRes = $conn->query("
    SELECT DATE(submitted_at) AS d, COUNT(*) AS c
    FROM feedback
    GROUP BY DATE(submitted_at)
    ORDER BY d DESC
    LIMIT 7
");
if ($dailyRes && $dailyRes->num_rows > 0) {
    while ($row = $dailyRes->fetch_assoc()) {
        $dailyStats[] = $row;
    }
}

// feedback per month (last 6 months)
$monthlyRes = $conn->query("
    SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS ym, COUNT(*) AS c
    FROM feedback
    GROUP BY ym
    ORDER BY ym DESC
    LIMIT 6
");
if ($monthlyRes && $monthlyRes->num_rows > 0) {
    while ($row = $monthlyRes->fetch_assoc()) {
        $monthlyStats[] = $row;
    }
}

// fetch category list
$catList = $conn->query("SELECT * FROM categories");
?>
<!doctype html>
<html>
<head>
  <link rel="stylesheet" href="assets/css/global.css">
<script src="assets/js/ai-chat.js" defer></script>
<meta charset="utf-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<style>
  body { background-color: #f5f7fb; }
  .sidebar { min-height: 85vh; border-radius: 12px; padding: 16px; background:#0f1724; color: #e6eef8; box-shadow: 0 6px 18px rgba(0,0,0,0.06); }
  .sidebar a { color: #cfe3ff; text-decoration: none; display:block; padding:6px 0; }
  .sidebar a:hover { color: #fff; text-decoration:none; }
  .profile-avatar { width: 72px; height:72px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,0.12); }
  .cover-section { background: linear-gradient(135deg,#1b3b6f,#2f80ed); color:#fff; border-radius:12px; padding:18px; box-shadow:0 10px 25px rgba(0,0,0,0.08); }
  .stat-card, .category-card, .feedback-card { border-radius:10px; }
  .badge-status { font-size:10px; padding:3px 6px; border-radius:999px; }
  .mini-table th,.mini-table td{font-size:12px;padding:4px 6px;}
</style>
</head>
<body>
<div class="container-fluid mt-4">
  <div class="row">

    <!-- SIDEBAR -->
    <div class="col-lg-3 mb-4">
      <div class="sidebar">
        <!-- PROFILE in SIDEBAR (click opens modal) -->
        <div class="text-center mb-3">
          <a href="#" data-toggle="modal" data-target="#profileModal" style="text-decoration:none; color:inherit;">
            <img src="<?php echo htmlspecialchars($currentUser['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($currentUser['username']).'&background=1D4ED8&color=fff&size=160'); ?>" alt="avatar" class="profile-avatar mb-2" id="sidebarAvatar">
            <h5 class="mb-0"><?php echo htmlspecialchars($currentUser['name'] ?: $currentUser['username']); ?></h5>
            <small class="text-muted d-block" style="color:rgba(255,255,255,0.75)"><?php echo htmlspecialchars(ucfirst($currentUser['role'])); ?></small>
          </a>
        </div>

        <div class="mb-3">
          <?php if (!empty($currentUser['email'])): ?>
            <p class="mb-1" style="color:rgba(255,255,255,0.85);"><i class="fas fa-envelope mr-1"></i> <?php echo htmlspecialchars($currentUser['email']); ?></p>
          <?php endif; ?>
        </div>

        <div class="d-flex justify-content-between mb-2">
          <a href="#" class="btn btn-outline-light btn-sm" data-toggle="modal" data-target="#profileModal">Edit Profile</a>
          <a href="../logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>

        <hr style="border-color: rgba(255,255,255,0.06)">

        <h6 class="mb-2" style="color:rgba(255,255,255,0.9)">Menu</h6>
        <ul class="list-unstyled">
          <li><a href="dashboard.php"><i class="fas fa-home mr-2"></i> Dashboard</a></li>
          <li><a href="add_category.php"><i class="fas fa-plus-circle mr-2"></i> Add Category</a></li>
          <li><a href="manage_laws.php"><i class="fas fa-book mr-2"></i> Manage Laws</a></li>
          <li><a href="manage_users.php"><i class="fas fa-users mr-2"></i> Manage Users</a></li>
          <li><a href="feedback_list.php"><i class="fas fa-comment-dots mr-2"></i> Feedback</a></li>
        </ul>
      </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Admin Dashboard</h3>
        <div>
          <a href="upload_law.php" class="btn btn-success btn-sm">+ Upload Law</a>
          <a href="add_category.php" class="btn btn-primary btn-sm">+ Add Category</a>
          <a href="manage_laws.php" class="btn btn-secondary btn-sm">Manage Laws</a>
          <a href="feedback_list.php" class="btn btn-info btn-sm"><i class="fas fa-comment-alt"></i> Feedback</a>
          <!-- top-right profile removed because profile is now in sidebar -->
        </div>
      </div>

      <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-info mt-1">
          <?php echo $_SESSION['flash']; unset($_SESSION['flash']); ?>
        </div>
      <?php endif; ?>

      <div class="cover-section mb-4">
        <div class="row align-items-center">
          <div class="col-md-8">
            <div style="font-size:20px;font-weight:700">Law & Rights Knowledge Hub – Admin Panel</div>
            <p class="mt-2" style="opacity:0.95">Manage categories, upload legal documents, monitor user feedback and continuously improve your Indian laws & rights platform.</p>
          </div>
          <div class="col-md-4 text-md-right mt-3 mt-md-0">
            <small>Quick Overview</small>
            <div>
              <strong><?php echo $cats; ?></strong> Categories •
              <strong><?php echo $laws; ?></strong> Documents •
              <strong><?php echo $feedbackCount; ?></strong> Feedback
            </div>
          </div>
        </div>
      </div>

      <!-- Stats and rest of dashboard (categories, feedback, etc.) -->
      <div class="row">
        <div class="col-md-4 mb-3">
          <div class="card p-3 text-center stat-card bg-white">
            <h5>Categories</h5>
            <p class="display-4 mb-0"><?php echo $cats; ?></p>
            <small class="text-muted">Total categories configured</small>
          </div>
        </div>
        <div class="col-md-4 mb-3">
          <div class="card p-3 text-center stat-card bg-white">
            <h5>Documents</h5>
            <p class="display-4 mb-0"><?php echo $laws; ?></p>
            <small class="text-muted">Legal documents uploaded</small>
          </div>
        </div>
        <div class="col-md-4 mb-3">
          <div class="card p-3 text-center stat-card bg-white">
            <h5>Feedback</h5>
            <p class="display-4 mb-0"><?php echo $feedbackCount; ?></p>
            <small class="text-muted">New: <?php echo $newFeedbackCount; ?> • Resolved: <?php echo $resolvedFeedbackCount; ?></small><br>
            <a href="feedback_list.php" class="btn btn-sm btn-outline-info mt-2">View all feedback</a>
          </div>
        </div>
      </div>

      <!-- categories, feedback items... (kept same as your code) -->
      <!-- (rest of page unchanged) -->

    </div>
  </div>
</div>

<!-- PROFILE EDIT MODAL (place before closing body) -->
<div class="modal fade" id="profileModal" tabindex="-1" role="dialog" aria-labelledby="profileModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered" role="document">
    <div class="modal-content">
      <form method="post" action="edit_profile.php" enctype="multipart/form-data" id="profileForm">
        <div class="modal-header">
          <h5 class="modal-title" id="profileModalLabel">Your Profile</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <div class="text-center mb-3">
            <img src="<?php echo htmlspecialchars($currentUser['avatar'] ?? 'https://ui-avatars.com/api/?name='.urlencode($currentUser['username']).'&background=1D4ED8&color=fff&size=160'); ?>" id="avatarPreview" style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:2px solid #e6eef8;">
          </div>

          <div class="form-group">
            <label for="name">Full Name</label>
            <input name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($currentUser['name']); ?>" required>
          </div>

          <div class="form-group">
            <label for="email">Email</label>
            <input name="email" id="email" type="email" class="form-control" value="<?php echo htmlspecialchars($currentUser['email']); ?>">
          </div>

          <div class="form-group">
            <label for="avatar">Change photo</label>
            <input type="file" name="avatar" id="avatar" class="form-control-file" accept="image/*">
            <small class="form-text text-muted">Allowed: jpg, jpeg, png, gif. Max 2MB.</small>
          </div>

          <input type="hidden" name="user_id" value="<?php echo (int)$currentUser['id']; ?>">
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary btn-sm">Save changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // preview selected image and update sidebar instantly
  document.getElementById('avatar')?.addEventListener('change', function (ev) {
    const file = ev.target.files[0];
    if (!file) return;
    const allowed = ['image/jpeg','image/png','image/jpg','image/gif'];
    if (allowed.indexOf(file.type) === -1) {
      alert('Only JPG / PNG / GIF images are allowed.');
      ev.target.value = '';
      return;
    }
    if (file.size > 2 * 1024 * 1024) {
      alert('File too large (max 2MB).');
      ev.target.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById('avatarPreview').src = e.target.result;
      document.getElementById('sidebarAvatar').src = e.target.result;
    };
    reader.readAsDataURL(file);
  });
</script>
</body>
</html>

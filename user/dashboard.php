<?php
session_start();
include '../database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: ../index.php');
    exit;
}

// CATEGORY FILTER
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// SEARCH
$search = isset($_GET['search']) ? trim($_GET['search']) : "";

// FETCH ALL CATEGORIES (whatever admin uploaded)
$catRes = $conn->query("SELECT id, category_name FROM categories ORDER BY category_name ASC");

// MAIN LAWS LIST (with optional category + search filters)
$sql = "SELECT l.*, c.category_name 
        FROM laws l 
        LEFT JOIN categories c ON l.category_id = c.id";

$where = [];

if ($categoryId > 0) {
    $where[] = "l.category_id = " . $categoryId;
}

if ($search !== '') {
    $searchSafe = $conn->real_escape_string($search);
    $where[] = "(l.title LIKE '%$searchSafe%' 
              OR l.description LIKE '%$searchSafe%' 
              OR l.keywords LIKE '%$searchSafe%' 
              OR l.lawyer_name LIKE '%$searchSafe%'
              OR c.category_name LIKE '%$searchSafe%')";
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY l.created_at DESC";
$res = $conn->query($sql);

// USER INFO (for sidebar profile)
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
$email    = isset($_SESSION['email']) ? $_SESSION['email'] : 'Not provided';

// USER DOWNLOADS (for sidebar "Downloaded Documents")
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$downloadsRes = null;
if ($userId > 0) {
    $stmt = $conn->prepare("
        SELECT ud.downloaded_at, l.title, l.file_path 
        FROM user_downloads ud
        JOIN laws l ON ud.law_id = l.id
        WHERE ud.user_id = ?
        ORDER BY ud.downloaded_at DESC
        LIMIT 20
    ");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $downloadsRes = $stmt->get_result();
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>User Dashboard</title>
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<style>
/* SIDEBAR STYLES */
#sidebar {
    position: fixed;
    top: 0;
    left: -270px;
    width: 270px;
    height: 100%;
    background-color: #343a40;
    color: #fff;
    padding: 70px 15px 15px;
    transition: left 0.3s ease;
    z-index: 1000;
    overflow-y: auto;
}
#sidebar.open {
    left: 0;
}
#sidebar .section-title {
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    opacity: 0.7;
    margin-top: 1.5rem;
    margin-bottom: 0.5rem;
}
#sidebar a {
    color: #f8f9fa;
}
#sidebar a:hover {
    text-decoration: underline;
}
#sidebar small {
    opacity: 0.9;
}

/* DARK MODE */
body.dark-mode {
    background-color: #121212;
    color: #f8f9fa;
}
body.dark-mode .card {
    background-color: #1e1e1e;
    color: #f8f9fa;
}
body.dark-mode .form-control {
    background-color: #1e1e1e;
    color: #f8f9fa;
    border-color: #555;
}
body.dark-mode .btn-primary {
    background-color: #007bff;
}
body.dark-mode .btn-info,
body.dark-mode .btn-success,
body.dark-mode .btn-danger {
    color: #fff;
}

/* OVERLAY WHEN SIDEBAR OPEN */
#sidebarOverlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.4);
    display: none;
    z-index: 900;
}
#sidebarOverlay.show {
    display: block;
}

/* CATEGORY CARDS */
.category-card {
    cursor: pointer;
    border-radius: 0.75rem;
    border: 1px solid #e0e0e0;
    transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
}
.category-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.12);
    border-color: #007bff;
}
.category-card.active {
    border: 2px solid #007bff;
    box-shadow: 0 6px 16px rgba(0,0,0,0.18);
}
.category-pill {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #6c757d;
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div id="sidebar">
    <!-- User Profile -->
    <div class="mb-3">
        <div class="section-title">User Profile</div>
        <p class="mb-1"><strong><?php echo htmlspecialchars($username); ?></strong></p>
        <small><?php echo htmlspecialchars($email); ?></small><br>
        <small>Role: User</small>
    </div>

    <!-- Theme -->
    <div class="mb-3">
        <div class="section-title">Theme</div>
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="themeToggle">
            <label class="custom-control-label" for="themeToggle">Dark mode</label>
        </div>
    </div>

    <!-- Downloaded Documents -->
    <div class="mb-3">
        <div class="section-title">Downloaded Documents</div>
        <?php if ($downloadsRes && $downloadsRes->num_rows > 0): ?>
            <ul class="list-unstyled">
                <?php while ($d = $downloadsRes->fetch_assoc()): ?>
                    <li class="mb-2">
                        <a href="../<?php echo htmlspecialchars($d['file_path']); ?>" target="_blank">
                            <?php echo htmlspecialchars($d['title']); ?>
                        </a><br>
                        <small class="text-light-50">
                            Downloaded: <?php echo htmlspecialchars($d['downloaded_at']); ?>
                        </small>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <small>No documents downloaded yet.</small>
        <?php endif; ?>
    </div>

    <!-- Language -->
    <div class="mb-3">
        <div class="section-title">Language</div>
        <select id="languageSelect" class="form-control form-control-sm">
            <option value="en">English</option>
            <option value="hi">Hindi</option>
            <option value="kn">Kannada</option>
        </select>
        <small class="d-block mt-1">Language preference will be saved for this browser.</small>
    </div>

    <!-- Feedback -->
    <div class="mb-3">
        <div class="section-title">Feedback</div>
        <p class="mb-1">
            <a href="feedback.php">Give feedback about the website</a>
        </p>
        <small>Your feedback helps us improve this law & rights platform.</small>
    </div>

    <!-- Help & Support -->
    <div class="mb-3">
        <div class="section-title">Help & Support</div>
        <p class="mb-1">
            <a href="help.php">Help & FAQ</a>
        </p>
        <p class="mb-1">
            <a href="mailto:support@example.com">Contact Support (Email)</a>
        </p>
        <small>Replace the email with your real support email.</small>
    </div>
</div>

<div id="sidebarOverlay"></div>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
      <!-- HAMBURGER BUTTON -->
      <button type="button" class="btn btn-outline-secondary mr-2" id="sidebarToggleBtn">
        &#9776;
      </button>
      <h4 class="mb-0">Browse Laws & Rights</h4>
    </div>
    <div>
      <a href="../logout.php" class="btn btn-danger">Logout</a>
    </div>
  </div>

  <!-- CATEGORY CARDS (whatever admin uploaded) -->
  <div class="mt-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Categories</h5>
      <?php if ($categoryId > 0 || $search !== ''): ?>
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
      <?php endif; ?>
    </div>

    <div class="row">
      <?php if ($catRes && $catRes->num_rows > 0): ?>
        <?php while ($cat = $catRes->fetch_assoc()): ?>
          <?php $activeClass = ($categoryId == (int)$cat['id']) ? ' active' : ''; ?>
          <div class="col-md-3 col-sm-6 mb-3">
            <div class="card category-card<?php echo $activeClass; ?>"
                 onclick="window.location.href='dashboard.php?category_id=<?php echo $cat['id']; ?><?php echo ($search !== '' ? '&search='.urlencode($search) : ''); ?>'">
              <div class="card-body py-3 text-center">
                <div class="category-pill mb-1">Category</div>
                <h6 class="mb-0">
                  <?php echo htmlspecialchars($cat['category_name']); ?>
                </h6>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-12">
          <p class="text-muted mb-0">No categories available.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- SEARCH -->
  <form class="form-inline my-3" method="get">
    <?php if ($categoryId > 0): ?>
      <input type="hidden" name="category_id" value="<?php echo $categoryId; ?>">
    <?php endif; ?>
    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control mr-2" placeholder="Search by keyword, title, lawyer, category">
    <button class="btn btn-primary">Search</button>
  </form>

  <!-- LAWS LIST -->
  <?php if ($res && $res->num_rows > 0): ?>
    <?php while ($row = $res->fetch_assoc()): ?>
      <div class="card mb-3 p-3">
        <h5><?php echo htmlspecialchars($row['title']); ?></h5>
        <small class="text-muted">
            Category: <?php echo htmlspecialchars($row['category_name']); ?> 
            | Uploaded: <?php echo htmlspecialchars($row['created_at']); ?>
        </small>
        <p class="mt-2"><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
        <p>
            <b>Lawyer / Consultant:</b> 
            <?php echo htmlspecialchars($row['lawyer_name']); ?> 
            (<?php echo htmlspecialchars($row['lawyer_mobile']); ?>)
        </p>
        <a href="view_law.php?id=<?php echo $row['id']; ?>" class="btn btn-info">View</a>
        <!-- IMPORTANT: route through a download tracker script -->
        <a href="download_law.php?id=<?php echo $row['id']; ?>" class="btn btn-success">Download</a>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="alert alert-info">No results found.</div>
  <?php endif; ?>

</div>

<script>
// SIDEBAR TOGGLE
const sidebar = document.getElementById('sidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');

function openSidebar() {
    sidebar.classList.add('open');
    sidebarOverlay.classList.add('show');
}
function closeSidebar() {
    sidebar.classList.remove('open');
    sidebarOverlay.classList.remove('show');
}

sidebarToggleBtn.addEventListener('click', function () {
    if (sidebar.classList.contains('open')) {
        closeSidebar();
    } else {
        openSidebar();
    }
});

sidebarOverlay.addEventListener('click', closeSidebar);

// THEME TOGGLE (Dark / Light)
const themeToggle = document.getElementById('themeToggle');

function applyTheme(theme) {
    if (theme === 'dark') {
        document.body.classList.add('dark-mode');
        if (themeToggle) themeToggle.checked = true;
    } else {
        document.body.classList.remove('dark-mode');
        if (themeToggle) themeToggle.checked = false;
    }
}

// Load saved theme
const savedTheme = localStorage.getItem('theme') || 'light';
applyTheme(savedTheme);

if (themeToggle) {
    themeToggle.addEventListener('change', function () {
        const theme = themeToggle.checked ? 'dark' : 'light';
        localStorage.setItem('theme', theme);
        applyTheme(theme);
    });
}

// LANGUAGE SELECT
const languageSelect = document.getElementById('languageSelect');
if (languageSelect) {
    const savedLang = localStorage.getItem('language') || 'en';
    languageSelect.value = savedLang;
    languageSelect.addEventListener('change', function () {
        localStorage.setItem('language', languageSelect.value);
        // Add real translation later if needed
    });
}
</script>

</body>
</html>

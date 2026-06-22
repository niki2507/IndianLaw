<?php
// index.php — login; accepts admin password hashed via password_hash() (new) or MD5 (legacy)
session_start();
include "database.php";

$err = '';
$email = '';

function fetch_one($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if ($stmt === false) return false;
    if ($types !== '') $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : false;
    $stmt->close();
    return $row;
}

/**
 * Optional helper: log activity (e.g., logins) into user_activity table.
 * This matches your requirement: "whatever the user has been searched or clicked
 * I have to get stored in my database clearly".
 */
function log_activity($conn, $userId, $actionType, $detailArr = []) {
    if (!$userId) return;
    $ip     = $_SERVER['REMOTE_ADDR'] ?? null;
    $detail = json_encode($detailArr);

    $stmt = $conn->prepare("
        INSERT INTO user_activity (user_id, action_type, action_detail, ip_address)
        VALUES (?, ?, ?, ?)
    ");
    if ($stmt) {
        $stmt->bind_param('isss', $userId, $actionType, $detail, $ip);
        $stmt->execute();
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $role     = isset($_POST['role']) && $_POST['role'] === 'admin' ? 'admin' : 'user';
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $err = "Please enter both email and password.";
    } else {
        if ($role === 'admin') {
            $sql = "SELECT id, name, email, password FROM admin WHERE email = ?";
            $row = fetch_one($conn, $sql, 's', [$email]);
            if ($row) {
                $stored = $row['password'];
                $ok = false;

                // 1) If stored looks like password_hash() (bcrypt/argon) -> password_verify
                if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2b$') === 0 || strpos($stored, '$argon2') === 0) {
                    if (password_verify($password, $stored)) $ok = true;
                } else {
                    // 2) legacy MD5 check (existing DB dumps may have MD5)
                    if (hash_equals($stored, md5($password))) $ok = true;
                    // 3) plaintext fallback (only if DB has plain text) — not recommended
                    if (!$ok && hash_equals($stored, $password)) $ok = true;
                }

                if ($ok) {
                    $_SESSION['role']     = 'admin';
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['email']    = $row['email'];
                    $_SESSION['name']     = $row['name'];

                    // log successful admin login
                    log_activity($conn, $row['id'], 'login_admin', [
                        'email' => $row['email']
                    ]);

                    header("Location: admin/dashboard.php");
                    exit;
                } else {
                    $err = "Invalid admin credentials.";
                }
            } else {
                $err = "Admin account not found. Please register an admin first.";
            }
        } else {
            // user login
            $sql = "SELECT id, name, email, password FROM users WHERE email = ?";
            $row = fetch_one($conn, $sql, 's', [$email]);
            if ($row) {
                $stored = $row['password'];
                $ok = false;

                if (strpos($stored, '$2y$') === 0 || strpos($stored, '$2b$') === 0 || strpos($stored, '$argon2') === 0) {
                    if (password_verify($password, $stored)) $ok = true;
                } else {
                    if (hash_equals($stored, md5($password))) $ok = true;
                    if (!$ok && hash_equals($stored, $password)) $ok = true;
                }

                if ($ok) {
                    $_SESSION['role']    = 'user';
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['email']   = $row['email'];
                    $_SESSION['name']    = $row['name'];

                    // log successful user login
                    log_activity($conn, $row['id'], 'login_user', [
                        'email' => $row['email']
                    ]);

                    header("Location: user/dashboard.php");
                    exit;
                } else {
                    $err = "Invalid user credentials.";
                }
            } else {
                $err = "User account not found. Please register.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login - Indian Law Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Extra CSS for whole app -->
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-light">
<div class="container">
  <div class="row justify-content-center" style="margin-top:6rem;">
    <div class="col-md-6">
      <div class="card shadow-sm rounded-4">
        <div class="card-body">
          <h3 class="card-title mb-3 text-center">Indian Law Portal</h3>
          <p class="text-muted small text-center mb-4">Login to explore laws, rights & articles.</p>

          <?php if ($err): ?>
            <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($err); ?></div>
          <?php endif; ?>

          <form method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Login As</label>
              <select name="role" class="form-select" required>
                <option value="user">User</option>
                <option value="admin">Admin</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" class="form-control" name="email" required
                     value="<?php echo htmlspecialchars($email); ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" class="form-control" name="password" required>
              <div class="form-text">
                Password rules (8 chars, upper, lower, number, special) apply when you <a href="register.php">register</a>.
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
              <button class="btn btn-primary px-4" name="login" type="submit">Login</button>
              <a href="register.php" class="btn btn-link">New user? Register</a>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>

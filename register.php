<?php
// register.php – User/Admin registration with strong password + phone, storing in DB
session_start();
include "database.php";   // must define $conn (mysqli)

// secret admin code – change this to anything you like
$ADMIN_CODE = 'MakeAdmin2025!';

$errors  = [];
$success = '';

// helper: trim + basic HTML-safe
function clean($v) {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $name       = clean($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $phone_raw  = $_POST['phone'] ?? '';
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm'] ?? '';
    $admin_code = trim($_POST['admin_code'] ?? '');

    // 1) basic checks
    if ($name === '')  $errors[] = "Name is required.";
    if ($email === '') $errors[] = "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    // 2) phone: only digits, exactly 10
    $phone = preg_replace('/\D/', '', $phone_raw);  // keep only numbers
    if ($phone === '') {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
    }

    // 3) password checks
    if ($password === '') {
        $errors[] = "Password is required.";
    }
    if ($password !== $confirm) {
        $errors[] = "Password and Confirm Password do not match.";
    }

    // strong rules (only if something is typed)
    if ($password !== '') {
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter (A-Z).";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter (a-z).";
        }
        if (!preg_match('/\d/', $password)) {
            $errors[] = "Password must contain at least one number (0-9).";
        }
        if (!preg_match('/[@$!%*?&]/', $password)) {
            $errors[] = "Password must contain at least one special character (@ $ ! % * ? &).";
        }
    }

    // 4) check if email already exists in users or admin
    if (empty($errors)) {
        // in users
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        if (!$stmt) {
            $errors[] = "DB error (users select): " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered as a user.";
            }
            $stmt->close();
        }
    }

    if (empty($errors)) {
        // in admin
        $stmt = $conn->prepare("SELECT id FROM admin WHERE email = ?");
        if (!$stmt) {
            $errors[] = "DB error (admin select): " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors[] = "Email already registered as an admin.";
            }
            $stmt->close();
        }
    }

    // 5) finally insert
    if (empty($errors)) {
        // HASH the password – THIS is what gets stored in DB
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($admin_code !== '' && hash_equals($ADMIN_CODE, $admin_code)) {
            // register as ADMIN
            $stmt = $conn->prepare("
                INSERT INTO admin (name, email, phone, password, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            if (!$stmt) {
                $errors[] = "DB error (admin insert): " . $conn->error;
            } else {
                $stmt->bind_param("ssss", $name, $email, $phone, $hash);
                if ($stmt->execute()) {
                    $success = "Admin account created successfully. You can now login as admin.";
                } else {
                    $errors[] = "Failed to create admin: " . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            // register as normal USER
            $stmt = $conn->prepare("
                INSERT INTO users (name, email, phone, password, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            if (!$stmt) {
                $errors[] = "DB error (user insert): " . $conn->error;
            } else {
                $stmt->bind_param("ssss", $name, $email, $phone, $hash);
                if ($stmt->execute()) {
                    $success = "User account created successfully. You can now login.";
                } else {
                    $errors[] = "Failed to create user: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Register - Indian Law Portal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- your extra CSS -->
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-light">
<div class="container">
  <div class="row justify-content-center" style="margin-top:4rem;">
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <h3 class="card-title mb-3">Register</h3>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                  <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php if ($success): ?>
            <div class="alert alert-success">
              <?php echo htmlspecialchars($success); ?>
            </div>
          <?php endif; ?>

          <form method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Full Name</label>
              <input type="text"
                     class="form-control"
                     name="name"
                     required
                     value="<?php echo $_POST['name'] ?? ''; ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email"
                     class="form-control"
                     name="email"
                     required
                     value="<?php echo $_POST['email'] ?? ''; ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">Phone (10 digits)</label>
              <input type="tel"
                     class="form-control"
                     name="phone"
                     required
                     maxlength="10"
                     pattern="[0-9]{10}"
                     title="Phone number must be exactly 10 digits."
                     value="<?php echo $_POST['phone'] ?? ''; ?>">
            </div>

            <div class="mb-3">
              <label class="form-label">
                Password
                <small class="text-muted d-block">
                  Min 8 characters, must include uppercase, lowercase, number & special (@ $ ! % * ? &).
                </small>
              </label>
              <input type="password"
                     class="form-control"
                     name="password"
                     required
                     minlength="8"
                     pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&]).{8,}">
            </div>

            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <input type="password" class="form-control" name="confirm" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Admin Code (optional)</label>
              <input type="text"
                     class="form-control"
                     name="admin_code"
                     placeholder="Fill only if you are creating an admin">
              <div class="form-text">Leave blank to register as a normal user.</div>
            </div>

            <div class="d-flex justify-content-between">
              <button class="btn btn-success" name="register" type="submit">Register</button>
              <a href="index.php" class="btn btn-link">Back to Login</a>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>
</body>
</html>

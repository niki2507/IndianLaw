<?php
session_start();
include '../database.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = "You must be logged in.";
    header('Location: dashboard.php'); exit;
}

$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = "Invalid request.";
    header('Location: dashboard.php'); exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($name === '') {
    $_SESSION['flash'] = "Name is required.";
    header('Location: dashboard.php'); exit;
}

// Default: do not update avatar
$doUpdateAvatar = false;
$avatarPath = null;

if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['avatar'];

    // basic upload error handling
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['flash'] = "Upload error code: " . $file['error'];
        header('Location: dashboard.php'); exit;
    }

    // validate mime
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $allowed = ['image/jpeg','image/png','image/gif'];
    if (!in_array($mime, $allowed)) {
        $_SESSION['flash'] = "Invalid image type. Allowed: JPG, PNG, GIF.";
        header('Location: dashboard.php'); exit;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $_SESSION['flash'] = "Image too large (max 2MB).";
        header('Location: dashboard.php'); exit;
    }

    // ensure uploads dir exists (project-root/uploads/avatars)
    $uploadDir = __DIR__ . '/../uploads/avatars/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $_SESSION['flash'] = "Failed to create uploads folder. Check permissions.";
        header('Location: dashboard.php'); exit;
    }

    // generate sanitized filename
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $ext = preg_replace('/[^a-z0-9]/', '', $ext);
    if ($ext === '') $ext = ($mime === 'image/png' ? 'png' : ($mime === 'image/gif' ? 'gif' : 'jpg'));
    $filename = 'avatar_' . $uid . '_' . time() . '.' . $ext;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $_SESSION['flash'] = "Failed to move uploaded file. Check folder permissions.";
        header('Location: dashboard.php'); exit;
    }

    // set relative web path (no leading slash)
    $avatarPath = 'uploads/avatars/' . $filename;
    $doUpdateAvatar = true;
}

// prepare query
if ($doUpdateAvatar) {
    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, avatar = ? WHERE id = ?");
    $stmt->bind_param('sssi', $name, $email, $avatarPath, $uid);
} else {
    $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
    $stmt->bind_param('ssi', $name, $email, $uid);
}

if (!$stmt) {
    $_SESSION['flash'] = "DB prepare failed: " . $conn->error;
    header('Location: dashboard.php'); exit;
}

if ($stmt->execute()) {
    $_SESSION['flash'] = "Profile updated successfully.";
    $_SESSION['name'] = $name; // keep session name in sync
} else {
    $_SESSION['flash'] = "DB execute failed: " . $stmt->error;
}
$stmt->close();

header('Location: dashboard.php');
exit;

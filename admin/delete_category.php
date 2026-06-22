<?php
session_start();
include '../database.php';

// Only admins allowed
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

// Check if id is present
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    // invalid / missing id
    header('Location: dashboard.php');
    exit;
}

$catId = (int) $_GET['id'];

// Soft delete instead of hard delete
$stmt = $conn->prepare("UPDATE categories SET is_deleted = 1, deleted_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $catId);

if ($stmt->execute()) {
    $_SESSION['flash'] = "Category deleted (soft delete) successfully.";

    // Optional: create notifications for all users that something was removed
    // (You can customize the message or link it with user_activity later)
    $msg = "An item/category you might have used has been deleted by admin.";
    $notify = $conn->prepare("INSERT INTO notifications (user_id, message)
                              SELECT id, ? FROM users");
    if ($notify) {
        $notify->bind_param("s", $msg);
        $notify->execute();
        $notify->close();
    }
} else {
    $_SESSION['flash'] = "Failed to delete category.";
}

$stmt->close();

header('Location: dashboard.php');
exit;

<?php
session_start();
require_once "config.php";

// Only admins can delete users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $target_user_id = intval($_GET['id']);

    // Check if the user is trying to delete themselves
    if ($target_user_id == $_SESSION['user_id']) {
        header("Location: dashboard_admin.php?msg=self_delete_err");
        exit();
    }

    // Prepare statement to delete the user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $target_user_id);

    if ($stmt->execute()) {
        $msg = "user_deleted";
    }
    else {
        $msg = "delete_err";
    }
}
else {
    $msg = "invalid_id";
}

header("Location: dashboard_admin.php?msg=$msg");
exit();
?>

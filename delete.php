<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'staff' && $_SESSION['role'] != 'admin')) {
    header("Location: index.php");
    exit();
}

$back_url = ($_SESSION['role'] == 'admin') ? "dashboard_admin.php" : "dashboard_staff.php";

if (isset($_GET['id'])) {
    $material_id = intval($_GET['id']);

    // Admins can delete anything, staff only their own
    if ($_SESSION['role'] == 'admin') {
        $stmt = $conn->prepare("SELECT file_path, qr_code_path FROM materials WHERE id = ?");
        $stmt->bind_param("i", $material_id);
    }
    else {
        $staff_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT file_path, qr_code_path FROM materials WHERE id = ? AND staff_id = ?");
        $stmt->bind_param("ii", $material_id, $staff_id);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $material = $result->fetch_assoc();

        // Remove files if they exist
        if (!empty($material['file_path']) && file_exists($material['file_path'])) {
            unlink($material['file_path']);
        }
        if (!empty($material['qr_code_path']) && file_exists($material['qr_code_path'])) {
            unlink($material['qr_code_path']);
        }

        // Remove from db
        $del_stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
        $del_stmt->bind_param("i", $material_id);
        $del_stmt->execute();

        $msg = "deleted";
    }
    else {
        $msg = "notfound";
    }
}

header("Location: $back_url?msg=$msg");
exit();
?>

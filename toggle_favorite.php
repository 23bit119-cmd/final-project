<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $material_id = intval($data['material_id']);
    $student_id = $_SESSION['user_id'];

    // Check if already favorited
    $check = $conn->prepare("SELECT id FROM favorites WHERE student_id = ? AND material_id = ?");
    $check->bind_param("ii", $student_id, $material_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // Remove from favorites
        $del = $conn->prepare("DELETE FROM favorites WHERE student_id = ? AND material_id = ?");
        $del->bind_param("ii", $student_id, $material_id);
        $del->execute();
        echo json_encode(['success' => true, 'action' => 'removed']);
    }
    else {
        // Add to favorites
        $ins = $conn->prepare("INSERT INTO favorites (student_id, material_id) VALUES (?, ?)");
        $ins->bind_param("ii", $student_id, $material_id);
        $ins->execute();
        echo json_encode(['success' => true, 'action' => 'added']);
    }
}
?>

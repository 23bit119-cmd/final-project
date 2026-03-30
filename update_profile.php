<?php
session_start();
require_once "config.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$new_name = isset($data['name']) ? trim(strip_tags($data['name'])) : '';

if (empty($new_name) || strlen($new_name) < 2) {
    echo json_encode(['success' => false, 'message' => 'Name must be at least 2 characters.']);
    exit();
}

if (strlen($new_name) > 100) {
    echo json_encode(['success' => false, 'message' => 'Name is too long (max 100 characters).']);
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
$stmt->bind_param("si", $new_name, $user_id);

if ($stmt->execute()) {
    $_SESSION['user_name'] = $new_name;
    echo json_encode(['success' => true, 'new_name' => htmlspecialchars($new_name)]);
}
else {
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}
?>

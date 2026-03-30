<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

if (isset($_GET['material_id'])) {
    $material_id = intval($_GET['material_id']);
    $staff_id = $_SESSION['user_id'];

    // Verify staff owns this material or is admin
    $check = $conn->prepare("SELECT id FROM materials WHERE id = ? AND staff_id = ?");
    $check->bind_param("ii", $material_id, $staff_id);
    $check->execute();
    if ($check->get_result()->num_rows === 0 && $_SESSION['role'] !== 'admin') {
        die("Unauthorized access to material logs.");
    }

    $query = "SELECT u.name, am.accessed_at 
              FROM accessed_materials am 
              JOIN users u ON am.student_id = u.id 
              WHERE am.material_id = ? 
              ORDER BY am.accessed_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $material_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo '<table class="premium-table">';
        echo '<thead><tr><th>Student Name</th><th>Access Time</th></tr></thead>';
        echo '<tbody>';
        while ($row = $result->fetch_assoc()) {
            echo '<tr>';
            echo '<td><strong>' . htmlspecialchars($row['name']) . '</strong></td>';
            echo '<td><span class="time-badge">🕒 ' . date('M d, Y - H:i', strtotime($row['accessed_at'])) . '</span></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }
    else {
        echo '<div style="text-align:center; padding: 2rem; color: #64748b;">No scans recorded yet for this material.</div>';
    }
}
?>

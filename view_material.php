<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    $redirect_url = basename($_SERVER['PHP_SELF']) . "?" . $_SERVER['QUERY_STRING'];
    header("Location: login.php?redirect=" . urlencode($redirect_url));
    exit();
}

if (!isset($_GET['hash'])) {
    die("Invalid request. Missing Material Hash.");
}

$hash = sanitize($conn, $_GET['hash']);

// Fetch Material
$stmt = $conn->prepare("SELECT m.*, u.name as staff_name FROM materials m JOIN users u ON m.staff_id = u.id WHERE m.material_hash=?");
$stmt->bind_param("s", $hash);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Material not found or access revoked.");
}

$material = $result->fetch_assoc();

// Log access if student
if ($_SESSION['role'] == 'student') {
    $student_id = $_SESSION['user_id'];
    $material_id = $material['id'];

    // Insert Ignore to maintain unique records, or ON DUPLICATE KEY UPDATE to update timestamp
    $log_stmt = $conn->prepare("INSERT INTO accessed_materials (student_id, material_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE accessed_at=CURRENT_TIMESTAMP");
    $log_stmt->bind_param("ii", $student_id, $material_id);
    $log_stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($material['title']); ?> | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="bg-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
    </div>

    <nav class="nav-glass">
        <div class="brand-logo">
            <div class="logo-qr">
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
            </div>
            Scan & Learn
        </div>
        <div class="nav-links">
            <?php if ($_SESSION['role'] == 'staff'): ?>
                <a href="dashboard_staff.php" class="btn btn-primary" style="background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border);">Back to Hub</a>
            <?php
else: ?>
                <a href="dashboard_student.php" class="btn btn-primary" style="background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border);">Back to Library</a>
            <?php
endif; ?>
        </div>
    </nav>

    <div class="container" style="max-width: 900px;">
        <div class="card" style="padding: 4rem; text-align: center;">
            <span class="badge" style="margin-bottom: 2rem; font-size: 0.9rem; padding: 0.5rem 1.25rem;">
                📚 <?php echo htmlspecialchars($material['subject']); ?>
            </span>
            
            <h1 style="font-size: clamp(2rem, 4vw, 3.5rem); font-weight: 800; line-height: 1.1; margin-bottom: 1.5rem; letter-spacing: -0.04em;">
                <?php echo htmlspecialchars($material['title']); ?>
            </h1>
            
            <p style="color: #94a3b8; font-size: 1.1rem; margin-bottom: 3rem;">
                Provided by <span style="color: white; font-weight: 600;"><?php echo htmlspecialchars($material['staff_name']); ?></span> 
                on <?php echo date('F d, Y', strtotime($material['created_at'])); ?>
            </p>
            
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--border); padding: 2.5rem; border-radius: 1.5rem; margin-bottom: 3rem; text-align: left; font-size: 1.1rem; line-height: 1.8; color: #cbd5e1;">
                <p style="font-weight: 700; color: white; margin-bottom: 1rem; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.6;">Overview</p>
                <?php echo nl2br(htmlspecialchars($material['description'])); ?>
            </div>
            
            <div style="display: flex; flex-direction: column; align-items: center; gap: 1.5rem;">
                <a href="<?php echo htmlspecialchars($material['file_path']); ?>" download class="btn btn-primary" style="padding: 1.25rem 3.5rem; font-size: 1.2rem; gap: 1rem;">
                    📄 Download Material
                </a>
                <p style="font-size: 0.9rem; color: #64748b;">File format: <?php echo strtoupper(pathinfo($material['file_path'], PATHINFO_EXTENSION)); ?></p>
            </div>
        </div>
    </div>

</body>
</html>

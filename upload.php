<?php
session_start();
require_once "config.php";
require_once "qrlib.php"; // Using our phpqrcode stub wrapper

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';
$generated_qr = '';
$generated_title = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $staff_id = $_SESSION['user_id'];
    $subject = sanitize($conn, $_POST['subject']);
    $title = sanitize($conn, $_POST['title']);
    $description = sanitize($conn, $_POST['description']);

    // File Upload handling
    $target_dir = "uploads/";
    if (!is_dir($target_dir))
        mkdir($target_dir, 0777, true);
    if (!is_dir("qrcodes/"))
        mkdir("qrcodes/", 0777, true);

    $file_extension = strtolower(pathinfo($_FILES["material_file"]["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid('mat_') . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;

    $allowed_extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
    $max_size = 50 * 1024 * 1024; // 50 MB in bytes

    if ($_FILES["material_file"]["size"] > $max_size) {
        $error = "File is too large. Maximum size allowed is 50 MB.";
    } else if (in_array($file_extension, $allowed_extensions)) {
        if (move_uploaded_file($_FILES["material_file"]["tmp_name"], $target_file)) {

            // Unique Material Hash
            $material_hash = bin2hex(random_bytes(16));

            // Construct full access URL
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $domain = $_SERVER['HTTP_HOST'];
            $script_dir = dirname($_SERVER['PHP_SELF']);
            $access_url = "{$protocol}://{$domain}{$script_dir}/view_material.php?hash={$material_hash}";

            // Generate QR Code
            $qr_path = "qrcodes/" . $material_hash . ".png";
            QRcode::png($access_url, $qr_path);

            // Database insert
            $stmt = $conn->prepare("INSERT INTO materials (staff_id, subject, title, description, file_path, qr_code_path, material_hash) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssss", $staff_id, $subject, $title, $description, $target_file, $qr_path, $material_hash);

            if ($stmt->execute()) {
                $success = "Material uploaded and QR Code generated successfully!";
                $generated_qr = $qr_path;
                $generated_title = $title;
            }
            else {
                $error = "Database insertion failed.";
            }

        }
        else {
            $error = "Sorry, there was an error uploading your file.";
        }
    }
    else {
        $error = "Invalid file type. Allowed types: PDF, DOC, PPT, Images.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Material | Scan & Learn</title>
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
            <span class="nav-item">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="dashboard_staff.php" class="btn btn-primary" style="background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border);">Back to Hub</a>
            <a href="logout.php" class="btn btn-danger">Log Out</a>
        </div>
    </nav>

    <div class="container" style="max-width: 700px;">
        <div class="header-section" style="text-align: center;">
            <h2>Upload Content</h2>
            <p style="color: #94a3b8;">Create a new QR access point for your study materials.</p>
        </div>

        <div class="card">
            <?php if ($error): ?>
                <div class="alert alert-error"><span>⚠️</span> <?php echo $error; ?></div>
            <?php
endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><span>✅</span> <?php echo $success; ?></div>
                <div class="card" style="background: rgba(16, 185, 129, 0.05); border-color: rgba(16, 185, 129, 0.2); text-align: center; margin-bottom: 2rem; padding: 2.5rem;">
                    <p style="font-weight: 700; margin-bottom: 1.5rem; color: #6ee7b7;">Generated QR Access Key:</p>
                    <div style="background: white; padding: 1.5rem; display: inline-block; border-radius: 1.5rem; margin-bottom: 1.5rem;">
                        <img src="<?php echo htmlspecialchars($generated_qr); ?>" alt="QR Code" style="width: 180px; display: block;">
                    </div>
                    <br>
                    <a href="<?php echo htmlspecialchars($generated_qr); ?>" download="QRCode_<?php echo htmlspecialchars($generated_title); ?>.png" class="btn btn-primary">
                        ⬇ Download High-Res QR
                    </a>
                </div>
            <?php
endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="subject">Subject / Course</label>
                    <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. Advanced Physics" required>
                </div>
                <div class="form-group">
                    <label for="title">Material Title</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Week 4: Quantum Mechanics Notes" required>
                </div>
                <div class="form-group">
                    <label for="description">Short Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" placeholder="Mention key topics covered..."></textarea>
                </div>
                <div class="form-group">
                    <label for="material_file">Select File (PDF, DOC, PPT, Images) - Max 50 MB</label>
                    <div style="position: relative;">
                        <input type="file" id="material_file" name="material_file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png" required style="padding-top: 2.5rem; padding-bottom: 2.5rem; text-align: center; cursor: pointer;">
                        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); pointer-events: none; opacity: 0.5;">
                            📁 Click to browse or drag and drop
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary mt-3" style="width: 100%; padding: 1.2rem;">
                    Create & Generate QR Key
                </button>
            </form>
        </div>
    </div>
    
    <script>
        document.getElementById('material_file').addEventListener('change', function() {
            var maxSize = 50 * 1024 * 1024; // 50 MB
            if (this.files[0] && this.files[0].size > maxSize) {
                alert('File is too large. Maximum size allowed is 50 MB.');
                this.value = ''; // Reset the file input
            }
        });
    </script>
</body>
</html>

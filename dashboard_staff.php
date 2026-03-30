<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'staff') {
    header("Location: index.php");
    exit();
}

$staff_id = $_SESSION['user_id'];

// Create directories if they don't exist
if (!is_dir('uploads'))
    mkdir('uploads', 0777, true);
if (!is_dir('qrcodes'))
    mkdir('qrcodes', 0777, true);

// Use prepared statement for security
$stmt = $conn->prepare("SELECT * FROM materials WHERE staff_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$materials = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | Scan & Learn</title>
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
            <a href="profile.php" class="nav-item" style="display:flex; align-items:center; gap:8px; color: var(--light); opacity:0.85;">
                <span style="width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg, var(--primary), var(--accent)); display:flex; align-items:center; justify-content:center; font-weight:800; color:var(--dark); font-size:0.85rem; flex-shrink:0;">
                    <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                </span>
                <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </a>
            <a href="upload.php" class="btn btn-primary">Upload New</a>
            <a href="logout.php" class="btn btn-danger">Log Out</a>
        </div>
    </nav>

    <div class="container">
        <div class="header-section">
            <h2>Your Teaching Hub</h2>
            <p style="color: var(--light); opacity: 0.7;">Manage and share your academic materials with students.</p>
        </div>

        <!-- Search and Filter Bar -->
        <div class="search-container">
            <div class="search-input-wrapper">
                <i>🔍</i>
                <input type="text" id="librarySearch" class="form-control" placeholder="Search by title, subject or description...">
            </div>
            <select id="subjectFilter" class="form-control" style="max-width: 200px;">
                <option value="">All Subjects</option>
                <?php
$subjects_query = $conn->prepare("SELECT DISTINCT subject FROM materials WHERE staff_id = ?");
$subjects_query->bind_param("i", $staff_id);
$subjects_query->execute();
$subs = $subjects_query->get_result();
while ($s = $subs->fetch_assoc()) {
    echo '<option value="' . htmlspecialchars($s['subject']) . '">' . htmlspecialchars($s['subject']) . '</option>';
}
?>
            </select>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <div class="alert alert-success"><span>✅</span> Material deleted successfully.</div>
        <?php
endif; ?>

        <div class="grid" id="materialsGrid">
            <?php if ($materials->num_rows > 0): ?>
                <?php while ($row = $materials->fetch_assoc()):
        $ext = pathinfo($row['file_path'], PATHINFO_EXTENSION);
        $icon_class = "file-generic";
        $icon_text = "📄";
        if (in_array($ext, ['pdf'])) {
            $icon_class = "file-pdf";
            $icon_text = "📕";
        }
        if (in_array($ext, ['doc', 'docx'])) {
            $icon_class = "file-doc";
            $icon_text = "📘";
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'svg'])) {
            $icon_class = "file-img";
            $icon_text = "🖼️";
        }
?>
                    <div class="card material-card" data-title="<?php echo strtolower($row['title']); ?>" data-subject="<?php echo strtolower($row['subject']); ?>" data-desc="<?php echo strtolower($row['description']); ?>">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <span class="badge"><?php echo htmlspecialchars($row['subject']); ?></span>
                                <span class="file-icon <?php echo $icon_class; ?>" title="<?php echo strtoupper($ext); ?> File"><?php echo $icon_text; ?></span>
                            </div>
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
                            <div class="time-badge" style="margin-bottom: 2rem;">
                                📅 Added: <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="actions" style="margin-top: auto; padding-top: 2rem; border-top: 1px solid var(--border);">
                            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem;">
                                <img src="<?php echo htmlspecialchars($row['qr_code_path']); ?>" alt="QR Code" class="qr-preview" style="width: 70px; height: 70px; padding: 5px; background: white; border-radius: 12px; cursor: pointer;" onclick="window.open('<?php echo $row['qr_code_path']; ?>', '_blank')">
                                <div style="flex: 1;">
                                    <button class="btn btn-secondary" style="width: 100%; font-size: 0.85rem;" onclick="viewScans(<?php echo $row['id']; ?>, '<?php echo addslashes($row['title']); ?>')">📈 View Scans</button>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                <a href="<?php echo htmlspecialchars($row['qr_code_path']); ?>" download="QRCode_<?php echo htmlspecialchars($row['title']); ?>.png" class="btn btn-primary" style="font-size: 0.85rem; padding: 0.6rem;">⬇ QR</a>
                                <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-danger" style="font-size: 0.85rem; padding: 0.6rem;" onclick="return confirm('Are you sure you want to delete this material?');">Delete</a>
                            </div>
                        </div>
                    </div>
                <?php
    endwhile; ?>
            <?php
else: ?>
                <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 4rem;">
                    <p style="color: var(--light); opacity: 0.7; font-size: 1.1rem; margin-bottom: 2rem;">You haven't uploaded any materials yet.</p>
                    <a href="upload.php" class="btn btn-primary">Start Your First Upload</a>
                </div>
            <?php
endif; ?>
        </div>
    </div>

    <!-- Analytics Modal -->
    <div id="scansModal" class="modal-overlay">
        <div class="modal-content">
            <button class="close-modal" onclick="closeModal()">✕</button>
            <h2 id="modalTitle" style="margin-bottom: 0.5rem;">Material Scans</h2>
            <p id="modalSub" style="color: #64748b; margin-bottom: 2.5rem;"></p>
            <div id="modalBody">
                <div style="text-align: center; padding: 3rem;">
                    <div class="loading-spinner"></div>
                    <p>Fetching scan history...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Library Search & Filter Logic
        const searchInput = document.getElementById('librarySearch');
        const subjectFilter = document.getElementById('subjectFilter');
        const cards = document.querySelectorAll('.material-card');

        function filterMaterials() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedSubject = subjectFilter.value.toLowerCase();

            cards.forEach(card => {
                const title = card.getAttribute('data-title');
                const subject = card.getAttribute('data-subject');
                const desc = card.getAttribute('data-desc');

                const matchesSearch = title.includes(searchTerm) || subject.includes(searchTerm) || desc.includes(searchTerm);
                const matchesSubject = selectedSubject === "" || subject === selectedSubject;

                if (matchesSearch && matchesSubject) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        searchInput.addEventListener('input', filterMaterials);
        subjectFilter.addEventListener('change', filterMaterials);

        // Modal Logic
        function viewScans(materialId, title) {
            const modal = document.getElementById('scansModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalSub = document.getElementById('modalSub');
            const modalBody = document.getElementById('modalBody');

            modalTitle.innerText = "Access History";
            modalSub.innerText = "Tracking scans for: " + title;
            modal.style.display = 'flex';
            modalBody.innerHTML = '<div style="text-align: center; padding: 3rem;">Loading...</div>';

            fetch('get_scans.php?material_id=' + materialId)
                .then(response => response.text())
                .then(data => {
                    modalBody.innerHTML = data;
                })
                .catch(err => {
                    modalBody.innerHTML = '<div class="alert alert-error">Error loading data.</div>';
                });
        }

        function closeModal() {
            document.getElementById('scansModal').style.display = 'none';
        }

        // Close on overlay click
        window.onclick = function(event) {
            const modal = document.getElementById('scansModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>

</body>
</html>


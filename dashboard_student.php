<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch accessed materials for the list
$query = "SELECT m.*, am.accessed_at FROM accessed_materials am 
          JOIN materials m ON am.material_id = m.id 
          WHERE am.student_id = ? 
          ORDER BY am.accessed_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$accessed_materials = $stmt->get_result();


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Scan & Learn</title>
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
            <a href="scanner.php" class="btn btn-primary">📷 Scan QR</a>
            <a href="logout.php" class="btn btn-danger">Log Out</a>
        </div>
    </nav>

    <div class="container">
        
        <div class="grid" style="grid-template-columns: 1fr; gap: 2rem; align-items: start;">
            <!-- Left Side: Header & Library -->
            <div>
                <div class="header-section" style="margin-bottom: 2rem;">
                    <h2>Your Study Library</h2>
                    <p style="color: var(--light); opacity: 0.7;">Access and review all the academic materials you've scanned.</p>
                </div>

                <!-- Search and Filter Bar -->
                <div class="search-container">
                    <div class="search-input-wrapper">
                        <i>🔍</i>
                        <input type="text" id="librarySearch" class="form-control" placeholder="Search your library...">
                    </div>
                    <button id="favToggleFilter" class="btn btn-secondary" style="min-width: 140px;" onclick="toggleFavFilter()">
                        ⭐ Show Starred
                    </button>
                </div>

                <div class="grid" id="materialsGrid" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));">
                    <?php if ($accessed_materials->num_rows > 0): ?>
                        <?php
    $accessed_materials->data_seek(0);
    while ($row = $accessed_materials->fetch_assoc()):
        // Check if favorited
        $fav_check = $conn->prepare("SELECT id FROM favorites WHERE student_id = ? AND material_id = ?");
        $fav_check->bind_param("ii", $student_id, $row['id']);
        $fav_check->execute();
        $is_fav = $fav_check->get_result()->num_rows > 0;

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
                            <div class="card material-card" 
                                 data-title="<?php echo strtolower($row['title']); ?>" 
                                 data-subject="<?php echo strtolower($row['subject']); ?>" 
                                 data-desc="<?php echo strtolower($row['description']); ?>"
                                 data-fav="<?php echo $is_fav ? 'true' : 'false'; ?>">
                                
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                    <span class="badge"><?php echo htmlspecialchars($row['subject']); ?></span>
                                    <button class="fav-btn <?php echo $is_fav ? 'active' : ''; ?>" onclick="toggleFavorite(this, <?php echo $row['id']; ?>)">
                                        ⭐
                                    </button>
                                </div>

                                <div>
                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 0.5rem;">
                                        <span class="file-icon <?php echo $icon_class; ?>" style="font-size: 1.5rem; margin: 0;"><?php echo $icon_text; ?></span>
                                        <h3 style="margin: 0; font-size: 1.25rem;"><?php echo htmlspecialchars($row['title']); ?></h3>
                                    </div>
                                    <p style="font-size: 0.9rem; margin-bottom: 1.5rem;"><?php echo nl2br(htmlspecialchars($row['description'])); ?></p>
                                    
                                    <div class="time-badge">
                                        📅 Scanned: <?php echo date('M d, Y', strtotime($row['accessed_at'])); ?>
                                    </div>
                                </div>

                                <div class="actions" style="margin-top: auto; padding-top: 1.5rem; border-top: 1px solid var(--border); margin-top: 1.5rem;">
                                    <a href="view_material.php?hash=<?php echo htmlspecialchars($row['material_hash']); ?>" class="btn btn-primary" style="width: 100%;">View / Download</a>
                                </div>
                            </div>
                        <?php
    endwhile; ?>
                    <?php
else: ?>
                        <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 4rem;">
                            <p style="color: #94a3b8; font-size: 1.1rem; margin-bottom: 2rem;">Your library is empty. Start scanning materials!</p>
                            <a href="scanner.php" class="btn btn-primary">Open Scanner</a>
                        </div>
                    <?php
endif; ?>
                </div>
            </div>


        </div>

    </div>

    <script>
        // Library Search & Filter Logic
        const searchInput = document.getElementById('librarySearch');
        const cards = document.querySelectorAll('.material-card');
        let showingOnlyFavs = false;

        function filterMaterials() {
            const searchTerm = searchInput.value.toLowerCase();

            cards.forEach(card => {
                const title = card.getAttribute('data-title');
                const subject = card.getAttribute('data-subject');
                const desc = card.getAttribute('data-desc');
                const isFav = card.getAttribute('data-fav') === 'true';

                const matchesSearch = title.includes(searchTerm) || subject.includes(searchTerm) || desc.includes(searchTerm);
                const matchesFav = !showingOnlyFavs || isFav;

                if (matchesSearch && matchesFav) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function toggleFavFilter() {
            showingOnlyFavs = !showingOnlyFavs;
            const btn = document.getElementById('favToggleFilter');
            btn.innerText = showingOnlyFavs ? '🌟 Showing Starred' : '⭐ Show Starred';
            btn.classList.toggle('btn-primary', showingOnlyFavs);
            btn.classList.toggle('btn-secondary', !showingOnlyFavs);
            filterMaterials();
        }

        searchInput.addEventListener('input', filterMaterials);

        // Favorite Toggle Logic
        function toggleFavorite(btn, materialId) {
            fetch('toggle_favorite.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ material_id: materialId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    btn.classList.toggle('active');
                    const card = btn.closest('.material-card');
                    card.setAttribute('data-fav', data.action === 'added' ? 'true' : 'false');
                    
                    // If we are in "only favs" mode and just unfavorited, hide it
                    if (showingOnlyFavs && data.action === 'removed') {
                        card.style.display = 'none';
                    }
                }
            });
        }


    </script>

</body>
</html>

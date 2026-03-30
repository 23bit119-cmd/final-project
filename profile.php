<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];
if ($role === 'admin') {
    header("Location: dashboard_admin.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch fresh user data from DB
$stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Fetch history based on role
$history = [];
$total_items = 0;

if ($role === 'student') {
    $h_stmt = $conn->prepare(
        "SELECT m.title, m.subject, m.description, am.accessed_at,
                LEFT(m.file_path, 5) as file_ext_hint,
                SUBSTRING_INDEX(m.file_path, '.', -1) as ext
         FROM accessed_materials am
         JOIN materials m ON am.material_id = m.id
         WHERE am.student_id = ?
         ORDER BY am.accessed_at DESC
         LIMIT 20"
    );
    $h_stmt->bind_param("i", $user_id);
    $h_stmt->execute();
    $history = $h_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Stats for student
    $stats_stmt = $conn->prepare(
        "SELECT COUNT(*) as total_scans,
                COUNT(DISTINCT m.subject) as unique_subjects
         FROM accessed_materials am
         JOIN materials m ON am.material_id = m.id
         WHERE am.student_id = ?"
    );
    $stats_stmt->bind_param("i", $user_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
    $total_items = $stats['total_scans'];

}
elseif ($role === 'staff') {
    $h_stmt = $conn->prepare(
        "SELECT m.title, m.subject, m.description, m.created_at,
                SUBSTRING_INDEX(m.file_path, '.', -1) as ext,
                COUNT(am.id) as scan_count
         FROM materials m
         LEFT JOIN accessed_materials am ON m.id = am.material_id
         WHERE m.staff_id = ?
         GROUP BY m.id
         ORDER BY m.created_at DESC
         LIMIT 20"
    );
    $h_stmt->bind_param("i", $user_id);
    $h_stmt->execute();
    $history = $h_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Stats for staff
    $stats_stmt = $conn->prepare(
        "SELECT COUNT(DISTINCT m.id) as total_uploads,
                COUNT(am.id) as total_scans,
                COUNT(DISTINCT m.subject) as unique_subjects
         FROM materials m
         LEFT JOIN accessed_materials am ON m.id = am.material_id
         WHERE m.staff_id = ?"
    );
    $stats_stmt->bind_param("i", $user_id);
    $stats_stmt->execute();
    $stats = $stats_stmt->get_result()->fetch_assoc();
    $total_items = $stats['total_uploads'];
}

$dashboard_link = ($role === 'staff') ? 'dashboard_staff.php' : 'dashboard_student.php';
$initials = strtoupper(substr($user['name'], 0, 1));
$member_since = date('F Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .profile-layout {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 2.5rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 5rem 2rem 4rem;
        }

        /* Left Panel – Profile Card */
        .profile-card {
            position: sticky;
            top: 100px;
            height: fit-content;
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 2rem;
            padding: 2.5rem;
            text-align: center;
            box-shadow: var(--shadow-premium);
        }

        .avatar-ring {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark);
            margin: 0 auto 1.5rem;
            box-shadow: 0 0 0 4px var(--dark), 0 0 0 6px var(--border), 0 0 30px rgba(197, 160, 89, 0.25);
            font-family: 'Playfair Display', serif;
        }

        .profile-name {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 0.4rem;
        }

        .profile-email {
            font-size: 0.875rem;
            color: var(--light);
            opacity: 0.6;
            margin-bottom: 0.75rem;
            word-break: break-all;
        }

        .role-pill {
            display: inline-block;
            padding: 0.35rem 1rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            background: rgba(197, 160, 89, 0.1);
            color: var(--primary);
            border: 1px solid rgba(197, 160, 89, 0.2);
            margin-bottom: 2rem;
        }

        .profile-divider {
            height: 1px;
            background: var(--border);
            margin: 1.5rem 0;
        }

        .stat-mini-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-mini {
            background: rgba(197, 160, 89, 0.05);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1rem 0.75rem;
        }

        .stat-mini-val {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--white);
            display: block;
            line-height: 1;
            margin-bottom: 0.3rem;
        }

        .stat-mini-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--light);
            opacity: 0.55;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .member-since {
            font-size: 0.8rem;
            color: var(--light);
            opacity: 0.5;
        }

        /* Right Panel – Edit & History */
        .profile-right {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }

        .section-card {
            background: var(--glass);
            border: 1px solid var(--border);
            border-radius: 1.75rem;
            padding: 2rem 2.5rem;
            box-shadow: var(--shadow-premium);
        }

        .section-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1.75rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--border);
        }

        .section-card-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--white);
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: rgba(197, 160, 89, 0.1);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        /* Edit Name form */
        .edit-name-row {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        .edit-name-row .form-control {
            flex: 1;
        }

        #editNameStatus {
            font-size: 0.875rem;
            font-weight: 600;
            padding-top: 0.5rem;
            min-height: 1.4rem;
        }

        .status-success { color: #6ee7b7; }
        .status-error   { color: #fca5a5; }

        /* History list */
        .history-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .history-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.1rem 1.25rem;
            background: rgba(197, 160, 89, 0.03);
            border: 1px solid var(--border);
            border-radius: 1rem;
            transition: var(--transition);
        }

        .history-item:hover {
            border-color: var(--primary);
            background: rgba(197, 160, 89, 0.06);
            transform: translateX(4px);
        }

        .history-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .history-icon.pdf   { background: rgba(239, 68, 68, 0.1); }
        .history-icon.doc,
        .history-icon.docx  { background: rgba(59, 130, 246, 0.1); }
        .history-icon.img   { background: rgba(16, 185, 129, 0.1); }
        .history-icon.other { background: rgba(197, 160, 89, 0.08); }

        .history-body { flex: 1; min-width: 0; }

        .history-title {
            font-weight: 700;
            color: var(--white);
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .history-sub {
            font-size: 0.78rem;
            color: var(--light);
            opacity: 0.6;
            margin-top: 2px;
        }

        .history-meta {
            font-size: 0.75rem;
            color: var(--light);
            opacity: 0.5;
            text-align: right;
            flex-shrink: 0;
        }

        .history-scan-badge {
            display: inline-block;
            padding: 0.2rem 0.6rem;
            background: rgba(197, 160, 89, 0.1);
            color: var(--primary);
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            margin-top: 4px;
        }

        .empty-history {
            text-align: center;
            padding: 3rem;
            color: var(--light);
            opacity: 0.5;
            font-style: italic;
        }

        @media (max-width: 960px) {
            .profile-layout {
                grid-template-columns: 1fr;
                padding: 2rem 1rem;
            }
            .profile-card { position: static; }
            .edit-name-row { flex-direction: column; }
            .edit-name-row .btn { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="bg-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
    </div>

    <!-- Navbar -->
    <nav class="nav-glass">
        <div class="brand-logo">
            <div class="logo-qr">
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
                <div class="qr-dot"></div>
            </div>
            Scan &amp; Learn
        </div>
        <div class="nav-links">
            <a href="<?php echo $dashboard_link; ?>" class="nav-item" style="color: var(--light); opacity: 0.8; margin-right: 1.5rem;">← Back to Dashboard</a>
            <a href="logout.php" class="btn btn-danger" style="padding: 0.5rem 1.2rem;">Log Out</a>
        </div>
    </nav>

    <div class="profile-layout">

        <!-- ===== LEFT – Profile Card ===== -->
        <aside>
            <div class="profile-card">
                <div class="avatar-ring" id="avatarInitial"><?php echo $initials; ?></div>
                <div class="profile-name" id="displayName"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <span class="role-pill"><?php echo ucfirst($role); ?></span>

                <div class="profile-divider"></div>

                <div class="stat-mini-grid">
                    <?php if ($role === 'student'): ?>
                        <div class="stat-mini">
                            <span class="stat-mini-val"><?php echo $stats['total_scans'] ?? 0; ?></span>
                            <span class="stat-mini-label">Scans</span>
                        </div>
                        <div class="stat-mini">
                            <span class="stat-mini-val"><?php echo $stats['unique_subjects'] ?? 0; ?></span>
                            <span class="stat-mini-label">Subjects</span>
                        </div>
                    <?php
elseif ($role === 'staff'): ?>
                        <div class="stat-mini">
                            <span class="stat-mini-val"><?php echo $stats['total_uploads'] ?? 0; ?></span>
                            <span class="stat-mini-label">Uploads</span>
                        </div>
                        <div class="stat-mini">
                            <span class="stat-mini-val"><?php echo $stats['total_scans'] ?? 0; ?></span>
                            <span class="stat-mini-label">Scans by Students</span>
                        </div>
                        <div class="stat-mini" style="grid-column: 1 / -1;">
                            <span class="stat-mini-val"><?php echo $stats['unique_subjects'] ?? 0; ?></span>
                            <span class="stat-mini-label">Subject Areas</span>
                        </div>
                    <?php
endif; ?>
                </div>

                <div class="profile-divider"></div>
                <div class="member-since">📅 Member since <?php echo $member_since; ?></div>
            </div>
        </aside>

        <!-- ===== RIGHT – Edit + History ===== -->
        <div class="profile-right">

            <!-- Edit Name -->
            <div class="section-card">
                <div class="section-card-header">
                    <div class="section-icon">✏️</div>
                    <h3>Edit Profile</h3>
                </div>

                <div class="form-group" style="margin-bottom: 0.75rem;">
                    <label for="editEmail" style="color: var(--light); opacity: 0.7; font-size: 0.85rem;">Email Address (Read-only)</label>
                    <input type="email" id="editEmail" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="opacity: 0.5; cursor: not-allowed;">
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="editNameInput" style="color: var(--light); opacity: 0.7; font-size: 0.85rem;">Display Name</label>
                    <div class="edit-name-row">
                        <input
                            type="text"
                            id="editNameInput"
                            class="form-control"
                            value="<?php echo htmlspecialchars($user['name']); ?>"
                            placeholder="Enter your full name"
                            maxlength="100"
                        >
                        <button id="saveNameBtn" class="btn btn-primary" onclick="saveName()" style="min-width: 120px;">
                            Save Name
                        </button>
                    </div>
                    <div id="editNameStatus"></div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label style="color: var(--light); opacity: 0.7; font-size: 0.85rem;">Role</label>
                    <input type="text" class="form-control" value="<?php echo ucfirst($role); ?>" disabled style="opacity: 0.5; cursor: not-allowed; text-transform: capitalize;">
                </div>
            </div>

            <!-- Activity History -->
            <div class="section-card">
                <div class="section-card-header">
                    <div class="section-icon"><?php echo($role === 'student') ? '📖' : '📤'; ?></div>
                    <div>
                        <h3><?php echo($role === 'student') ? 'Scan History' : 'Upload History'; ?></h3>
                    </div>
                    <span class="badge" style="margin-left: auto; font-size: 0.75rem;"><?php echo count($history); ?> items</span>
                </div>

                <?php if (empty($history)): ?>
                    <div class="empty-history">
                        <?php if ($role === 'student'): ?>
                            <p>No materials scanned yet.<br>Start by scanning a QR code!</p>
                        <?php
    else: ?>
                            <p>No materials uploaded yet.<br>Upload your first study material!</p>
                        <?php
    endif; ?>
                    </div>
                <?php
else: ?>
                    <div class="history-list">
                        <?php foreach ($history as $item):
        $ext = strtolower($item['ext'] ?? '');
        if ($ext === 'pdf') {
            $icon = '📕';
            $icon_class = 'pdf';
        }
        elseif (in_array($ext, ['doc', 'docx'])) {
            $icon = '📘';
            $icon_class = 'doc';
        }
        elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'svg', 'gif'])) {
            $icon = '🖼️';
            $icon_class = 'img';
        }
        else {
            $icon = '📄';
            $icon_class = 'other';
        }

        $date_field = ($role === 'student') ? $item['accessed_at'] : $item['created_at'];
        $date_label = ($role === 'student') ? 'Scanned' : 'Uploaded';
        $date_str = date('M d, Y', strtotime($date_field));
        $time_str = date('h:i A', strtotime($date_field));
?>
                        <div class="history-item">
                            <div class="history-icon <?php echo $icon_class; ?>"><?php echo $icon; ?></div>
                            <div class="history-body">
                                <div class="history-title"><?php echo htmlspecialchars($item['title']); ?></div>
                                <div class="history-sub"><?php echo htmlspecialchars($item['subject']); ?></div>
                                <?php if ($role === 'staff'): ?>
                                    <span class="history-scan-badge">⚡ <?php echo (int)$item['scan_count']; ?> scan<?php echo $item['scan_count'] != 1 ? 's' : ''; ?></span>
                                <?php
        endif; ?>
                            </div>
                            <div class="history-meta">
                                <div><?php echo $date_label; ?></div>
                                <div style="color: var(--primary); font-weight: 600;"><?php echo $date_str; ?></div>
                                <div><?php echo $time_str; ?></div>
                            </div>
                        </div>
                        <?php
    endforeach; ?>
                    </div>
                <?php
endif; ?>
            </div>

        </div>
    </div>

    <script>
        async function saveName() {
            const input   = document.getElementById('editNameInput');
            const btn     = document.getElementById('saveNameBtn');
            const status  = document.getElementById('editNameStatus');
            const newName = input.value.trim();

            status.textContent = '';
            status.className   = '';

            if (newName.length < 2) {
                status.textContent = '⚠️ Name must be at least 2 characters.';
                status.className   = 'status-error';
                input.focus();
                return;
            }

            btn.disabled    = true;
            btn.textContent = 'Saving…';

            try {
                const res  = await fetch('update_profile.php', {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body:    JSON.stringify({ name: newName })
                });
                const data = await res.json();

                if (data.success) {
                    status.textContent = '✅ Name updated successfully!';
                    status.className   = 'status-success';

                    // Update the sidebar display & avatar initial
                    document.getElementById('displayName').textContent    = data.new_name;
                    document.getElementById('avatarInitial').textContent  = data.new_name.charAt(0).toUpperCase();
                } else {
                    status.textContent = '⚠️ ' + (data.message || 'Update failed.');
                    status.className   = 'status-error';
                }
            } catch (err) {
                status.textContent = '⚠️ Network error. Please try again.';
                status.className   = 'status-error';
            } finally {
                btn.disabled    = false;
                btn.textContent = 'Save Name';
            }
        }

        // Allow Enter key to save
        document.getElementById('editNameInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') saveName();
        });
    </script>

</body>
</html>

<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Stats Queries
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_materials = $conn->query("SELECT COUNT(*) as count FROM materials")->fetch_assoc()['count'];
$total_scans = $conn->query("SELECT COUNT(*) as count FROM accessed_materials")->fetch_assoc()['count'];
$total_staff = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='staff'")->fetch_assoc()['count'];

// Recent Scans
$recent_scans = $conn->query("SELECT am.accessed_at, u.name as student_name, m.title as material_title, m.subject 
                             FROM accessed_materials am 
                             JOIN users u ON am.student_id = u.id 
                             JOIN materials m ON am.material_id = m.id 
                             ORDER BY am.accessed_at DESC LIMIT 6");


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Command Center | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="background: var(--dark);">

    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="logo-qr">
                    <div class="qr-dot"></div><div class="qr-dot"></div><div class="qr-dot"></div><div class="qr-dot"></div>
                </div>
                <span>Scan & Learn</span>
            </div>
            
            <ul class="sidebar-nav">
                <li><a href="#" class="nav-link active"><i>🏠</i> <span>Dashboard</span></a></li>
                <li><a href="#users" class="nav-link"><i>👥</i> <span>User Management</span></a></li>
                <li><a href="#materials" class="nav-link"><i>📚</i> <span>All Materials</span></a></li>
                <li><a href="#analytics" class="nav-link"><i>📊</i> <span>System Reports</span></a></li>
            </ul>

            <div class="sidebar-footer">
                <a href="logout.php" class="nav-link" style="color: var(--danger);"><i>🚪</i> <span>Log Out</span></a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-bar">
                <div>
                    <h1 style="font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 700; color: var(--white); letter-spacing: -0.02em;">Command Center</h1>
                    <p style="color: var(--light); opacity: 0.6; font-size: 0.875rem;">Welcome back, Administrator.</p>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button class="btn btn-secondary"><i>🔔</i></button>
                    <div style="display: flex; align-items: center; gap: 12px; background: var(--glass); padding: 0.5rem 1rem; border-radius: 99px; border: 1px solid var(--border);">
                        <div style="width: 32px; height: 32px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800;">A</div>
                        <span style="font-weight: 600; font-size: 0.875rem;">Admin</span>
                    </div>
                </div>
            </header>

            <!-- Message Handling -->
            <?php if (isset($_GET['msg'])): ?>
                <?php if ($_GET['msg'] == 'user_deleted'): ?>
                    <div class="alert alert-success" style="margin-bottom: 2rem;"><span>✅</span> User has been removed from the system.</div>
                <?php
    elseif ($_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-success" style="margin-bottom: 2rem;"><span>✅</span> Material has been deleted successfully.</div>
                <?php
    elseif ($_GET['msg'] == 'self_delete_err'): ?>
                    <div class="alert alert-danger" style="margin-bottom: 2rem;"><span>⚠️</span> Error: You cannot delete your own admin account.</div>
                <?php
    elseif ($_GET['msg'] == 'delete_err'): ?>
                    <div class="alert alert-danger" style="margin-bottom: 2rem;"><span>⚠️</span> Error occurred while trying to delete.</div>
                <?php
    endif; ?>
            <?php
endif; ?>

            <!-- KPI Cards -->
            <div class="stats-grid-v3">
                <div class="stat-card-v3">
                    <i>👥</i>
                    <span class="stat-label">Total Users</span>
                    <span class="stat-val"><?php echo $total_users; ?></span>
                    <div style="font-size: 0.75rem; color: #22c55e;">+4.5% from last week</div>
                </div>
                <div class="stat-card-v3">
                    <i>👨‍🏫</i>
                    <span class="stat-label">Active Staff</span>
                    <span class="stat-val"><?php echo $total_staff; ?></span>
                    <div style="font-size: 0.75rem; color: var(--primary);">Verified Educators</div>
                </div>
                <div class="stat-card-v3">
                    <i>📑</i>
                    <span class="stat-label">Materials</span>
                    <span class="stat-val"><?php echo $total_materials; ?></span>
                    <div style="font-size: 0.75rem; color: #64748b;">Shared resources</div>
                </div>
                <div class="stat-card-v3">
                    <i>⚡</i>
                    <span class="stat-label">Total Scans</span>
                    <span class="stat-val"><?php echo $total_scans; ?></span>
                    <div style="font-size: 0.75rem; color: var(--accent);">Active engagement</div>
                </div>
            </div>

            <!-- Real-time Activity Section -->
            <div class="grid" style="margin-bottom: 3rem;">
                <div class="data-card" style="width: 100%;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <h3>Real-time Activity</h3>
                        <span class="badge" style="background: rgba(34, 197, 94, 0.1); color: #22c55e;">Live</span>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <?php while ($scan = $recent_scans->fetch_assoc()): ?>
                        <div style="display: flex; align-items: center; gap: 15px; padding: 1rem; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px solid rgba(255,255,255,0.03);">
                             <div style="width: 40px; height: 40px; background: rgba(197, 160, 89, 0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: 1.2rem;">📱</div>
                             <div style="flex: 1;">
                                 <p style="font-weight: 700; margin: 0; font-size: 0.9rem;"><?php echo htmlspecialchars($scan['student_name']); ?></p>
                                 <p style="margin: 0; font-size: 0.8rem; color: #64748b;">scanned <span style="color: var(--white);"><?php echo htmlspecialchars($scan['material_title']); ?></span></p>
                             </div>
                             <div class="time-badge"><?php echo date('H:i', strtotime($scan['accessed_at'])); ?></div>
                        </div>
                        <?php
endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Management Section -->
            <div id="users" class="data-card" style="margin-bottom: 3rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h3>System User Directory</h3>
                    <div class="search-input-wrapper" style="width: 300px; margin: 0;">
                        <i>🔍</i>
                        <input type="text" id="userAdminSearch" class="form-control" placeholder="Filter by Name, Email or Role..." style="padding: 0.75rem 1rem 0.75rem 3rem;">
                    </div>
                </div>
                <div style="overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminUserTable">
                            <?php
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
while ($u = $users->fetch_assoc()):
?>
                            <tr data-search="<?php echo strtolower($u['name'] . ' ' . $u['email'] . ' ' . $u['role']); ?>">
                                <td>
                                    <div style="font-weight: 700; color: white;"><?php echo htmlspecialchars($u['name']); ?></div>
                                    <div style="font-size: 0.8rem; color: #64748b;"><?php echo htmlspecialchars($u['email']); ?></div>
                                </td>
                                <td>
                                    <span class="badge" style="font-size: 0.7rem; <?php echo($u['role'] == 'staff' ? 'background: rgba(168, 85, 247, 0.1); color: var(--secondary);' : ($u['role'] == 'admin' ? 'background: rgba(236, 72, 153, 0.1); color: var(--accent);' : '')); ?>">
                                        <?php echo ucfirst($u['role']); ?>
                                    </span>
                                </td>
                                <td><span style="font-size: 0.85rem; color: #64748b;"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></span></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <button class="btn btn-secondary" style="padding: 0.5rem; font-size: 0.8rem;" onclick="alert('User ID: <?php echo $u['id']; ?>\nName: <?php echo addslashes($u['name']); ?>\nEmail: <?php echo addslashes($u['email']); ?>')">View</button>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="delete_user.php?id=<?php echo $u['id']; ?>" class="btn btn-danger" style="padding: 0.5rem; font-size: 0.8rem; text-decoration: none;" onclick="return confirm('Are you sure you want to PERMANENTLY delete this user? This cannot be undone.')">Delete</a>
                                        <?php
    endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php
endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <!-- Materials Management Section -->
            <div id="materials" class="data-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h3>Academic Materials Repository</h3>
                    <div class="search-input-wrapper" style="width: 300px; margin: 0;">
                        <i>🔍</i>
                        <input type="text" id="materialAdminSearch" class="form-control" placeholder="Filter materials..." style="padding: 0.75rem 1rem 0.75rem 3rem;">
                    </div>
                </div>
                <div style="overflow-x: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Material info</th>
                                <th>Subject</th>
                                <th>Uploaded By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="adminMaterialTable">
                            <?php
$materials_list = $conn->query("SELECT m.*, u.name as staff_name FROM materials m JOIN users u ON m.staff_id = u.id ORDER BY m.created_at DESC");
while ($m = $materials_list->fetch_assoc()):
?>
                            <tr data-search="<?php echo strtolower($m['title'] . ' ' . $m['subject'] . ' ' . $m['staff_name']); ?>">
                                <td>
                                    <div style="font-weight: 700; color: white;"><?php echo htmlspecialchars($m['title']); ?></div>
                                    <div style="font-size: 0.8rem; color: #64748b;"><?php echo date('M d, Y', strtotime($m['created_at'])); ?></div>
                                </td>
                                <td><span class="badge" style="background: rgba(99, 102, 241, 0.1); color: var(--primary); font-size: 0.7rem;"><?php echo htmlspecialchars($m['subject']); ?></span></td>
                                <td>
                                    <div style="font-size: 0.9rem; color: #e2e8f0;"><?php echo htmlspecialchars($m['staff_name']); ?></div>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="view_material.php?id=<?php echo $m['id']; ?>" class="btn btn-secondary" style="padding: 0.5rem; font-size: 0.8rem; text-decoration: none;" target="_blank">View</a>
                                        <a href="delete.php?id=<?php echo $m['id']; ?>" class="btn btn-danger" style="padding: 0.5rem; font-size: 0.8rem; text-decoration: none;" onclick="return confirm('Delete this material?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php
endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>


    <script>
        // User Search Filtering Logic
        document.getElementById('userAdminSearch').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#adminUserTable tr');
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                row.style.display = searchData.includes(term) ? '' : 'none';
            });
        });

        // Material Search Filtering Logic
        document.getElementById('materialAdminSearch').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#adminMaterialTable tr');
            rows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                row.style.display = searchData.includes(term) ? '' : 'none';
            });
        });
    </script>

</body>
</html>

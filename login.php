<?php
session_start();
require_once "config.php";

if (isset($_SESSION['user_id'])) {
    if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
        header("Location: " . $_GET['redirect']);
        exit();
    }
    else {
        if ($_SESSION['role'] == 'admin')
            header("Location: dashboard_admin.php");
        else if ($_SESSION['role'] == 'staff')
            header("Location: dashboard_staff.php");
        else
            header("Location: dashboard_student.php");
    }
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];
    $selected_role = isset($_POST['role']) ? $_POST['role'] : 'student';

    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Check if the selected role matches (allowing staff to log in as staff regardless of toggle)
            if ($selected_role === 'admin' && $user['role'] !== 'admin') {
                $error = 'You do not have administrator privileges.';
            }
            else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = $user['role'];

                if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                    header("Location: " . $_GET['redirect']);
                    exit();
                }
                else {
                    if ($user['role'] == 'admin')
                        header("Location: dashboard_admin.php");
                    else if ($user['role'] == 'staff')
                        header("Location: dashboard_staff.php");
                    else
                        header("Location: dashboard_student.php");
                    exit();
                }
            }
        }
        else {
            $error = 'Invalid password.';
        }
    }
    else {
        $error = 'No user found with that email.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .role-selector {
            display: flex;
            background: rgba(10, 11, 14, 0.5);
            padding: 0.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 1px solid var(--border);
        }
        .role-option {
            flex: 1;
            text-align: center;
            padding: 0.75rem;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            color: #94a3b8;
            transition: var(--transition);
        }
        .role-option.active {
            background: var(--primary);
            color: var(--dark);
            box-shadow: 0 4px 12px rgba(197, 160, 89, 0.3);
        }
        .role-option input {
            display: none;
        }
    </style>
</head>
<body>

    <div class="bg-glow">
        <div class="glow-1"></div>
        <div class="glow-2"></div>
    </div>

    <div class="auth-container">
        <div class="card auth-card">
            <div class="brand-logo" style="margin-bottom: 2rem; justify-content: center;">
                <div class="logo-qr">
                    <div class="qr-dot"></div>
                    <div class="qr-dot"></div>
                    <div class="qr-dot"></div>
                    <div class="qr-dot"></div>
                </div>
                Scan & Learn
            </div>
            <h2 class="text-center">Welcome Back</h2>
            <p class="text-center mb-4">Select your login type and enter credentials.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <span>⚠️</span> <?php echo $error; ?>
                </div>
            <?php
endif; ?>

            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-info" style="background: rgba(59, 130, 246, 0.1); border: 1px solid rgba(59, 130, 246, 0.2); color: #60a5fa; padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                    <span>ℹ️</span> <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php
endif; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" id="loginForm">
                <div class="role-selector">
                    <label class="role-option active" id="studentLabel">
                        <input type="radio" name="role" value="student" checked onchange="updateRoleUI('student')">
                        Student
                    </label>
                    <label class="role-option" id="adminLabel">
                        <input type="radio" name="role" value="admin" onchange="updateRoleUI('admin')">
                        Administrator
                    </label>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary mt-2" style="width: 100%;">Sign In</button>
            </form>
            
            <p class="text-center mt-4" style="font-size: 0.95rem; color: var(--light); opacity: 0.6;">
                New here? <a href="register.php" style="font-weight: 700; color: var(--primary);">Create Account</a>
            </p>
        </div>
    </div>

    <script>
        function updateRoleUI(role) {
            const studentLabel = document.getElementById('studentLabel');
            const adminLabel = document.getElementById('adminLabel');
            
            if (role === 'student') {
                studentLabel.classList.add('active');
                adminLabel.classList.remove('active');
            } else {
                adminLabel.classList.add('active');
                studentLabel.classList.remove('active');
            }
        }
    </script>

</body>
</html>

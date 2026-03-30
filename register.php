<?php
session_start();
require_once "config.php";

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($conn, $_POST['name']);
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Hash the password securely
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $check_email = $conn->prepare("SELECT id FROM users WHERE email=?");
    $check_email->bind_param("s", $email);
    $check_email->execute();

    if ($check_email->get_result()->num_rows > 0) {
        $error = 'Email is already registered.';
    }
    else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

        if ($stmt->execute()) {
            $success = 'Registration successful! You can now login.';
        }
        else {
            $error = 'Failed to register. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="overflow-y: auto;">

    <!-- Ambient Shapes -->
    <div class="bg-shape shape-1"></div>
    <div class="bg-shape shape-2"></div>
    <div class="bg-shape shape-3"></div>

    <div class="auth-container" style="padding: 4rem 2rem;">
        <div class="register-container" style="max-width: 1100px; min-height: 700px; background: rgba(10, 11, 14, 0.6); backdrop-filter: blur(40px); border: 1px solid var(--border); box-shadow: 0 50px 100px -20px rgba(0,0,0,0.5);">
            
            <!-- Left Banner with Interactive Feel -->
            <div class="brand-panel" style="padding: 4rem; background: linear-gradient(165deg, rgba(197, 160, 89, 0.15), rgba(166, 124, 82, 0.05)); overflow: hidden; position: relative;">
                
                <div style="position: relative; z-index: 2;">
                    <div class="brand-logo" style="margin-bottom: 3rem;">
                        <div class="logo-qr">
                            <div class="qr-dot"></div>
                            <div class="qr-dot"></div>
                            <div class="qr-dot"></div>
                            <div class="qr-dot"></div>
                        </div>
                        Scan & Learn
                    </div>
                    
                    <div class="hero-text">
                        <h1 style="font-family: 'Playfair Display', serif; font-size: 3.5rem; letter-spacing: -0.05em; line-height: 1; margin-bottom: 2rem; background: linear-gradient(to bottom, var(--white), var(--primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Start Your Academic Journey.</h1>
                        <p style="font-size: 1.15rem; line-height: 1.6; color: var(--light); opacity: 0.7; margin-bottom: 3rem;">Join thousands of students and educators bridging the gap through digital resource sharing.</p>
                    </div>

                    <!-- Floating Visual -->
                    <div class="qr-card-mockup" style="transform: rotate3d(1, 1, 1, 15deg); width: 220px; margin: 0 auto; animation: floatingMockup 5s ease-in-out infinite;">
                        <div class="qr-placeholder" style="aspect-ratio: 1; background: white; padding: 1.5rem; border-radius: 1.5rem;">
                            <!-- Minified QR visual -->
                            <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                                <line x1="7" y1="7" x2="7.01" y2="7"></line>
                                <line x1="17" y1="17" x2="17.01" y2="17"></line>
                            </svg>
                        </div>
                        <div class="mockup-text" style="width: 70%; margin-top: 15px;"></div>
                        <div class="mockup-text" style="width: 40%; background: var(--primary);"></div>
                    </div>
                </div>

                <!-- Decorative blur background on panel -->
                <div style="position: absolute; bottom: -50px; left: -50px; width: 250px; height: 250px; background: var(--primary); filter: blur(100px); opacity: 0.1;"></div>
            </div>

            <!-- Right Form Area -->
            <div class="form-panel" style="padding: 4rem 5rem;">
                <div style="max-width: 450px;">
                    <h2 style="font-size: 2.5rem; font-weight: 800; margin-bottom: 0.75rem; letter-spacing: -0.02em;">Create Account</h2>
                    <p class="sub-heading" style="color: #64748b; font-size: 1.1rem; margin-bottom: 3rem;">Fast, secure, and always digital.</p>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error" style="margin-bottom: 2rem;">
                            <span style="font-size: 1.2rem;">⚠️</span> <?php echo $error; ?>
                        </div>
                    <?php
endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success" style="margin-bottom: 2rem;">
                            <span style="font-size: 1.2rem;">✅</span> <?php echo $success; ?>
                        </div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="">
                        <div class="input-group-auth" style="margin-bottom: 1.75rem;">
                            <span class="input-icon-auth" style="top: 50%; left: 1.5rem; transform: translateY(-50%); font-size: 1.3rem;">👤</span>
                            <input type="text" name="name" class="form-control" placeholder="Full Name" required style="padding: 1.25rem 1.5rem 1.25rem 3.8rem; background: rgba(15, 23, 42, 0.4); border-color: rgba(255,255,255,0.1);">
                        </div>
                        
                        <div class="input-group-auth" style="margin-bottom: 1.75rem;">
                            <span class="input-icon-auth" style="top: 50%; left: 1.5rem; transform: translateY(-50%); font-size: 1.3rem;">✉️</span>
                            <input type="email" name="email" class="form-control" placeholder="Email Address" required style="padding: 1.25rem 1.5rem 1.25rem 3.8rem; background: rgba(15, 23, 42, 0.4); border-color: rgba(255,255,255,0.1);">
                        </div>
                        
                        <div class="input-group-auth" style="margin-bottom: 1.75rem;">
                            <span class="input-icon-auth" style="top: 50%; left: 1.5rem; transform: translateY(-50%); font-size: 1.3rem;">🎯</span>
                            <select name="role" class="form-control" required style="padding: 1.25rem 1.5rem 1.25rem 3.8rem; background: rgba(15, 23, 42, 0.4); border-color: rgba(255,255,255,0.1); appearance: none;">
                                <option value="" disabled selected>Select Your Role</option>
                                <option value="student">Student</option>
                                <option value="staff">Staff Member</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        
                        <div class="input-group-auth" style="margin-bottom: 2.5rem;">
                            <span class="input-icon-auth" style="top: 50%; left: 1.5rem; transform: translateY(-50%); font-size: 1.3rem;">🔑</span>
                            <input type="password" name="password" class="form-control" placeholder="Create Password" required style="padding: 1.25rem 1.5rem 1.25rem 3.8rem; background: rgba(10, 11, 14, 0.4); border-color: rgba(255,255,255,0.1);">
                        </div>
                        
                        <button type="submit" class="btn btn-premium btn-primary-v2" style="width: 100%; padding: 1.25rem; font-size: 1.1rem; box-shadow: 0 15px 30px -10px var(--primary);">Complete Registration</button>
                    </form>
                    
                    <div class="auth-footer" style="margin-top: 3rem; text-align: left; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.05); color: #64748b;">
                        Already have an account? <a href="login.php" style="color: white; font-weight: 700; margin-left: 5px; border-bottom: 2px solid var(--primary);">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

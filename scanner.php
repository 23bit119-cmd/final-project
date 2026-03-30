<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner | Scan & Learn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        #reader {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            border-radius: 2rem;
            overflow: hidden;
            border: 1px solid var(--border);
            box-shadow: var(--shadow-premium);
            background: var(--glass-heavy);
        }
        #reader__dashboard_section_csr button {
            background: var(--primary) !important;
            color: white !important;
            border: none !important;
            padding: 0.75rem 1.5rem !important;
            border-radius: 12px !important;
            margin: 10px !important;
            font-weight: 700 !important;
            cursor: pointer !important;
            transition: var(--transition) !important;
        }
        #reader__dashboard_section_csr button:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3) !important;
        }
        video {
            border-radius: 1.5rem !important;
        }
    </style>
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
            <a href="dashboard_student.php" class="btn btn-primary" style="background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border);">Back to Dashboard</a>
        </div>
    </nav>

    <div class="container text-center">
        <div class="header-section">
            <h2>Scan Access Key</h2>
            <p style="color: #94a3b8;">Align the material's QR code within the frame to gain access.</p>
        </div>

        <div class="card" style="padding: 2rem; display: inline-block; width: 100%; max-width: 600px;">
            <div id="reader"></div>
            <div id="result" class="mt-3" style="font-weight:700; color:var(--primary); font-size: 1.1rem; min-height: 1.5rem;"></div>
        </div>

        <div class="mt-3" style="color: #64748b; font-size: 0.9rem;">
            🛡️ Your access is secure and verified automatically.
        </div>
    </div>

    <script>
        function onScanSuccess(decodedText, decodedResult) {
            html5QrcodeScanner.clear().then(_ => {
                document.getElementById('result').innerText = "✨ Access Key Verified! Redirecting...";
                
                if(decodedText.startsWith("http://") || decodedText.startsWith("https://")) {
                    window.location.href = decodedText;
                } else {
                    alert("Invalid QR Content detected. Content: " + decodedText);
                    location.reload();
                }
            }).catch(error => {
                console.error("Scanner clearing failed:", error);
            });
        }

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "reader",
            { fps: 15, qrbox: {width: 280, height: 280} },
            false);
        
        html5QrcodeScanner.render(onScanSuccess);
    </script>

</body>
</html>

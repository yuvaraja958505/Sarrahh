<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sarrahh Boutique & Tailors</title>
    <style>
        .header {
            background-color: #fff;
            padding: 25px 20px 20px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            border-bottom: none;
            box-shadow: none;
            z-index: 10;
        }
        .header-logo-title {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .logo-img {
            height: 60px;
            width: auto;
        }
        .logo-title {
            font-size: 36px;
            font-weight: bold;
            background: linear-gradient(90deg, #ff5ec3 0%, #a259e6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-fill-color: transparent;
            letter-spacing: 1px;
        }
        .nav-links {
            display: flex;
            gap: 18px;
        }
        .nav-links a {
            text-decoration: none;
            color: #a259e6;
            font-weight: 600;
            padding: 8px 22px;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            background: #fff;
            transition: all 0.2s;
            font-size: 16px;
            letter-spacing: 1px;
            background-clip: text;
            -webkit-background-clip: text;
            background-image: linear-gradient(90deg, #ff5ec3 0%, #a259e6 100%);
            -webkit-text-fill-color: transparent;
            text-fill-color: transparent;
        }
        .nav-links a:hover {
            background: linear-gradient(90deg, #ff5ec3 0%, #a259e6 100%);
            color: #fff;
            -webkit-text-fill-color: #fff;
            text-fill-color: #fff;
            border-color: #a259e6;
        }
        .header-gradient-bar {
            width: 100vw;
            margin-left: calc(-50vw + 50%);
            height: 6px;
            background: linear-gradient(90deg, #ff5ec3 0%, #a259e6 100%);
            border-radius: 0 0 6px 6px;
            z-index: 10;
        }
        .mobile-nav-btn {
            display: none;
            background: none;
            border: none;
            font-size: 32px;
            cursor: pointer;
            margin-left: 10px;
        }
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                padding: 18px 8px 18px 8px;
            }
            .logo-title {
                font-size: 20px;
            }
            .nav-links {
                display: none;
                flex-direction: column;
                width: 100%;
                margin-top: 10px;
                gap: 0;
                background: #fff;
                border-radius: 0 0 8px 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.04);
                position: absolute;
                top: 100%;
                left: 0;
                z-index: 99;
            }
            .nav-links.show {
                display: flex;
            }
            .nav-links a {
                border: none;
                border-bottom: 1px solid #eee;
                padding: 12px 18px;
                font-size: 14px;
                border-radius: 0;
                background: none;
                text-align: left;
                color: #a259e6 !important;
                background-image: none !important;
                -webkit-background-clip: initial !important;
                -webkit-text-fill-color: initial !important;
                background-clip: initial !important;
                text-fill-color: initial !important;
            }
            .mobile-nav-btn {
                display: block;
                position: absolute;
                right: 20px;
                top: 32px;
            }
            .header-logo-title {
                gap: 10px;
            }
            .logo-img {
                height: 36px;
            }
        }
        .content {
            padding: 20px;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-logo-title">
            <img src="assets/logo/Slogo.png" alt="Sarrahh Boutique & Tailors Logo" class="logo-img">
            <span class="logo-title">Sarrahh Boutique & Tailors</span>
        </div>
        <button class="mobile-nav-btn" id="mobileNavBtn">&#9776;</button>
        <nav class="nav-links" id="navLinks">
            <a href="<?php echo (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') ? 'admin_dashboard.php' : 'view_masters.php'; ?>">
                DASHBOARD
            </a>
            <a href="logout.php">LOGOUT</a>
        </nav>
    </header>
    <div class="header-gradient-bar"></div>
    <div class="content">
        <!-- Content from included files will appear below -->
    <script>
        // Mobile nav toggle
        document.getElementById('mobileNavBtn').onclick = function() {
            document.getElementById('navLinks').classList.toggle('show');
        };
        // Optional: Hide nav when clicking outside
        document.addEventListener('click', function(e) {
            var nav = document.getElementById('navLinks');
            var btn = document.getElementById('mobileNavBtn');
            if (!nav.contains(e.target) && !btn.contains(e.target)) {
                nav.classList.remove('show');
            }
        });
    </script>
</body>
</html>
<?php
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin details
$admin_sql = "SELECT * FROM admins WHERE admin_id = ?";
$stmt = $conn->prepare($admin_sql);
$stmt->bind_param("s", $admin_id);
$stmt->execute();
$admin_result = $stmt->get_result();
$admin = $admin_result->fetch_assoc();

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            min-height: 100vh;
            color: #000000ff;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            flex: 1;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* Header Styles */
        .header {
            width: 100%;
            background: rgba(255, 255, 255, 1);
            height:65px;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
            padding: 1rem 1rem;
            position: fixed;
            top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-img {
            height: 35px;
            width: auto;
        }

        .logo-text {
            font-size: 24px;
            font-weight: bold;
            color: #000000;
        }
        
        .logo-text span {
            color: #0099ff;
        }
        
        .header-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .btn {
            background: #00000096;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn:hover {
            background: #000000ff;
            transform: translateY(-2px);
        }

        .btn-logout {
            background: #dc3545;
        }

        .btn-logout:hover {
            background: #c82333;
        }

        /* Profile Card - Compact Version */
        .profile-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.55);
            margin-bottom: 2rem;
            margin-top: 100px; /* Account for fixed header */
            width: 100%;
            max-width: 800px;
            max-height: 600px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .admin-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #000000ff, #000000ff);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            border: 3px solid white;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.28);
            flex-shrink: 0;
        }

        .profile-info {
            text-align: left;
            flex-grow: 1;
        }

        .profile-info h1 {
            color: #000000ff;
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
        }

        .profile-info p {
            color: #727885ff;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .admin-badge {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.2rem;
        }

        .detail-group {
            margin-bottom: 0.8rem;
        }

        .detail-label {
            font-weight: 600;
            color: #4b5563;
            font-size: 0.8rem;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            color: #1f2937;
            padding: 10px 12px;
            background: #f8fafc;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            min-height: 42px;
            display: flex;
            align-items: center;
        }

        .detail-value:hover {
            border-color: #10b981;
            background: #ffffff;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* Footer */
        .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            background: rgba(0, 0, 0, 1);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .details-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-card {
                padding: 1.5rem;
                margin-top: 120px;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .profile-info {
                text-align: center;
            }
            
            .header {
                padding: 1rem;
                flex-direction: column;
                gap: 10px;
            }
            
            .header-buttons {
                width: 100%;
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .profile-card {
                padding: 1rem;
                margin-top: 130px;
            }
            
            .profile-info h1 {
                font-size: 1.5rem;
            }
            
            .admin-icon {
                width: 70px;
                height: 70px;
                font-size: 1.7rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">
            <img src="LOGO.jpg" alt="AquaVessels Logo" class="logo-img">
            <div class="logo-text">Aqua<span>Vessels</span></div>
        </div>
        <div class="header-buttons">
            <a href="javascript:history.back()" class="btn">
                <i class="fas fa-arrow-left"></i>
                Back
            </a>
            <form method="POST" style="display: inline;">
                <button type="submit" name="logout" class="btn btn-logout" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <div class="container">
        <!-- Profile Card - Compact Version -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="admin-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($admin['admin_name']); ?></h1>
                    <p><?php echo htmlspecialchars($admin['email']); ?></p>
                    <span class="admin-badge">
                        <i class="fas fa-star"></i> System Administrator
                    </span>
                </div>
            </div>

            <div class="details-grid">
                <div class="detail-group">
                    <div class="detail-label">Admin ID</div>
                    <div class="detail-value"><?php echo htmlspecialchars($admin['admin_id']); ?></div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Patent Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($admin['patent_no'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Contact Number</div>
                    <div class="detail-value"><?php echo htmlspecialchars($admin['contact_no'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-group">
                    <div class="detail-label">Member Since</div>
                    <div class="detail-value"><?php echo date('F d, Y', strtotime($admin['created_at'])); ?></div>
                </div>
                
                <div class="detail-group full-width">
                    <div class="detail-label">Address</div>
                    <div class="detail-value"><?php echo htmlspecialchars($admin['address'] ?? 'N/A'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        function confirmLogout() {
            return confirm('Are you sure you want to logout?');
        }
    </script>
</body>
</html>
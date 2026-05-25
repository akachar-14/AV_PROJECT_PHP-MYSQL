<?php
include 'config.php';

// Check if user is admin (you would implement proper authentication)
// For demo purposes, we'll assume the user is authenticated

// Get all support messages
$sql = "SELECT sm.*, u.username, u.email 
        FROM support_messages sm 
        LEFT JOIN users u ON sm.user_id = u.user_id 
        ORDER BY sm.created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Support Messages - Aqua Vessels</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #000000ff;
            --secondary: #000000ff;
            --accent: #000000c2;
            --light: #ffffffff;
            --dark: #000000ff;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --ocean: #000000ff;
            --navy: #000000ff;
        }

        body {
            background: #ffffffff; /* Changed from gradient to solid color */
            color: #000000ff;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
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

        /* Main Content Styles */
        .main-content {
            flex: 1; /* This makes the main content take up available space */
            margin-top: 60px;            
            padding: 2rem 0;
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
            color: black;
            position: relative;
            padding-bottom: 15px;
        }

        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, white, white);
            border-radius: 2px;
        }

        /* Admin List Styles */
        .admin-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem;
        }

        .admin-card {
            background: white;
            width:350px;
            height:300px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.45);
            padding: 1.8rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
            border-left: 5px solid var(--primary);
        }

        .admin-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.45);
        }

        .admin-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.2rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid #000000ff;
        }

        .admin-card-title {
            color: var(--navy);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .admin-card-date {
            color: #212121ff;
            font-size: 0.9rem;
            text-align: right;
        }

        .admin-card-content p {
            margin-bottom: 0.8rem;
            display: flex;
        }

        .admin-card-label {
            font-weight: 600;
            color: var(--dark);
            min-width: 100px;
        }

        .admin-card-value {
            flex: 1;
            color: #212121ff;
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .empty-state i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: var(--navy);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #666;
        }

        /* Footer Styles */
        .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            background: rgba(0, 0, 0, 1);
            margin-top: auto; /* This pushes the footer to the bottom */
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .admin-list {
                grid-template-columns: 1fr;
            }
            
            .admin-card-header {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .admin-card-date {
                text-align: left;
            }
        }
    </style>
</head>
<body>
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
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title">Support Messages</h1>
            
            <div class="admin-list">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($message = $result->fetch_assoc()): ?>
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <div class="admin-card-title"><?php echo htmlspecialchars($message['full_name']); ?></div>
                                <div class="admin-card-date"><?php echo date('M j, Y g:i A', strtotime($message['created_at'])); ?></div>
                            </div>
                            <div class="admin-card-content">
                                    <p><span class="admin-card-label">From:</span> <span class="admin-card-value">Public</span></p>
                                
                                <?php if ($message['company']): ?>
                                    <p><span class="admin-card-label">Company:</span> <span class="admin-card-value"><?php echo htmlspecialchars($message['company']); ?></span></p>
                                    <p><span class="admin-card-label">Enquiry:</span> <span class="admin-card-value"><?php echo htmlspecialchars($message['enquiry_type']); ?></span></p>
                                <?php endif; ?>
                                <p><span class="admin-card-label">Phone:</span> <span class="admin-card-value"><?php echo htmlspecialchars($message['phone_number']); ?></span></p>
                                <p><span class="admin-card-label">Message:</span> <span class="admin-card-value"><?php echo htmlspecialchars($message['message']); ?></span></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Support Messages</h3>
                        <p>There are no support messages to display at this time.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>
</body>
</html>
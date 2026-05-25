<?php
include 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';
        $stmt = $conn->prepare("UPDATE users SET status = 'approved' WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $message = "<b>User {$user_id} approved successfully!</b>";
    } elseif (isset($_POST['reject'])) {
        $user_id = isset($_POST['user_id']) ? $_POST['user_id'] : '';
        $stmt = $conn->prepare("UPDATE users SET status = 'rejected' WHERE user_id = ?");
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $message = "User {$user_id} rejected!";
    }
}

// Get pending verifications
$verifications = $conn->query("
    SELECT u.*, uv.* 
    FROM users u 
    JOIN user_verification uv ON u.user_id = uv.user_id 
    WHERE u.status = 'pending'
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Verification - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family:  'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            min-height: 100vh;
            padding-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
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
        
        .card-container {
        width: 98%;
        max-width: 1300px;
        background: white;
        margin-top: 100px; /* Changed from 30px to 100px */
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.79);
        margin: 60px 0 60px 0;
        }
        
        .card-header {
            background:url('https://www.nist.gov/sites/default/files/images/2021/01/28/TIG_background_nobar.jpg');
            background-size: fill; 
            color:white;
            padding: 2.5rem;
            text-align: center;
        }
        
        .card-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .card-content {
            padding: 2rem;
        }
        
        /* Verification Card Styles - COMPLETELY HIDDEN WHEN COLLAPSED */
        .verification-card {
            background: #ffffffff; 
            background-size: cover;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            /* Persistent box shadow - always present */
            box-shadow: 1px 5px 15px rgba(0, 0, 0, 0.55);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 120px; /* Fixed height when collapsed */
            border: none !important; /* Remove any border */
            outline: none !important; /* Remove outline */
        }

        /* Expanded state - full height */
        .verification-card.expanded {
            height: auto;
            min-height: 120px;
        }

        /* Remove box shadow on hover */
        .verification-card:hover {
            transform: translateY(-3px);
            box-shadow: 1px 5px 15px rgba(0, 0, 0, 0.55);
        }

        /* Black blur shadow overlay for collapsed state */
        .verification-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0); /* Lighter overlay to see buttons */
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 12px; /* Match card border radius */
        }

        /* Remove the blur shadow when expanded */
        .verification-card.expanded::before {
            background: rgba(255, 255, 255, 0);
            backdrop-filter: blur(0);
            -webkit-backdrop-filter: blur(0);
        }

        /* Ensure content stays above the blur overlay */
        .card-header-inner,
        .user-info {
            position: relative;
            z-index: 2;
        }

        /* ACTION BUTTONS - ALWAYS VISIBLE */
        .action-buttons {
            position: relative;
            z-index: 3; /* Higher z-index to stay above blur */
            display: flex;
            gap: 1rem;
        }

        .verification-card.expanded {
            background:  #ffffffff; 
            background-size: cover;
        }
        
        .card-header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 1);
        }
        
        .user-info h3 {
            color: #000000ff;
            margin-bottom: 0.5rem;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0);
        }
        
        .user-info p {
            color: rgba(0, 0, 0, 0.9);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
        }
        
        .approve-btn, .reject-btn {
            padding: 0.6rem 1.2rem;
            border: none !important;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            outline: none !important;
            box-shadow: none !important;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        
        .approve-btn {
            background: #5acd5eff;
            color: white;
        }
        
        .approve-btn:hover {
            background: #2fa832ff;
            transform: scale(1.05);
        }
        
        .reject-btn {
            background: #c8443bff;
            color: white;
        }
        
        .reject-btn:hover {
            background: #c2180bff;
            transform: scale(1.05);
        }
        
        /* COMPLETELY HIDDEN CONTENT - only show when expanded */
        .verification-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .verification-card.expanded .verification-details {
            opacity: 1;
            max-height: 450px;
        }
        
        .detail-group {
            margin-bottom: 1rem;
        }
        
        .detail-group label {
            font-weight: bold;
            color: #000000ff;
            display: block;
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        
        .detail-group span {
            color: #000000ff;
        }
        
        .file-link {
            color: #00aaffff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            outline: none !important;
        }
        
        .file-link:hover {
            text-decoration: underline;
        }
        
        .no-verifications {
            text-align: center;
            padding: 2rem;
            color: #000000ff;
            font-size: 1.1rem;
            border: none !important;
        }
        
        .message {
            padding: 2rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border: none !important;
        }
        
        .success {
            background: #e8f5e8;
            color: #30c237ff;
        }
        
         .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            margin-top:2rem;
            bottom: 0;
            background: rgba(0, 0, 0, 1);
        }

        .expand-icon {
            transition: transform 0.3s ease;
            color: black;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
            margin-left: 10px;
        }

        .verification-card.expanded .expand-icon {
            transform: rotate(180deg);
            color: #000000;
        }

        /* Remove all blue marks, borders, and focus indicators */
        .verification-card:focus,
        .verification-card:active,
        .verification-card:focus-visible {
            outline: none !important;
            border: none !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25) !important;
        }

        /* Remove any blue highlights from buttons */
        .approve-btn:focus,
        .reject-btn:focus,
        .approve-btn:active,
        .reject-btn:active,
        .approve-btn:focus-visible,
        .reject-btn:focus-visible {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
        }

        /* Remove focus from form elements */
        .file-link:focus {
            outline: none !important;
        }

        /* Remove any residual border artifacts */
        *:focus {
            outline: none !important;
        }

        /* Ensure no border artifacts on any elements */
        .verification-card,
        .approve-btn,
        .reject-btn,
        .file-link {
            border: none !important;
            outline: none !important;
        }

        /* Company description styling */
        .detail-group p {
            color: #000000ff;
            line-height: 1.5;
            background: rgba(255, 255, 255, 0.9);
            padding: 0.75rem;
            border-radius: 5px;
            margin-top: 0.5rem;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
        }

        .verification-card.expanded .detail-group p {
            opacity: 1;
            max-height: 200px;
        }

        /* Make buttons more prominent and always visible */
        .action-buttons form {
            display: inline;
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
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-clipboard-list"></i>
            <h2>USER VERIFICATION PANEL</h2>
        </section>
        
        <section class="card-content">
            <?php if (isset($message)): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($verifications->num_rows > 0): ?>
                <?php while ($verification = $verifications->fetch_assoc()): ?>
                    
                    <article class="verification-card" onclick="toggleVerificationDetails(this)">
                        
                        <div class="card-header-inner">
                            
                            <div class="user-info">
                                <h3>
                                    <i class="fas fa-search"></i>
                                    <?php echo htmlspecialchars($verification['company_name']); ?>
                                    <i class="fas fa-chevron-down expand-icon"></i>
                                </h3>
                                <p>                                                               </p>
                                <h4><p>User ID: <?php echo htmlspecialchars($verification['user_id']); ?></p></h4>
                                <h4><p>Submitted: <?php echo date('M j, Y g:i A', strtotime($verification['submitted_at'])); ?></p></h4>
                            </div>
                            <!-- ACTION BUTTONS - ALWAYS VISIBLE -->
                            <div class="action-buttons">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $verification['user_id']; ?>">
                                    <button type="submit" name="approve" class="approve-btn" onclick="event.stopPropagation()">
                                        <i class="fas fa-check"></i>
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $verification['user_id']; ?>">
                                    <button type="submit" name="reject" class="reject-btn" onclick="event.stopPropagation()">
                                        <i class="fas fa-times"></i>
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="verification-details">
                            <div>
                                <div class="detail-group">
                                    <label>Company CEO:</label>
                                    <span><?php echo htmlspecialchars($verification['company_ceo']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Company Email:</label>
                                    <span><?php echo htmlspecialchars($verification['company_email']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Company Telephone:</label>
                                    <span><?php echo htmlspecialchars($verification['company_tel_no']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Company Type:</label>
                                    <span><?php echo htmlspecialchars($verification['company_type']); ?></span>
                                </div>
                            </div>
                            
                            <div>
                                <div class="detail-group">
                                    <label>Tax ID No:</label>
                                    <span><?php echo htmlspecialchars($verification['tax_id_no']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Company Address:</label>
                                    <span><?php echo htmlspecialchars($verification['company_address']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Certified Document:</label>
                                    <?php if ($verification['certified_document']): ?>
                                        <a href="<?php echo htmlspecialchars($verification['certified_document']); ?>" class="file-link" target="_blank" onclick="event.stopPropagation()">
                                            <i class="fas fa-file"></i>
                                            View Document
                                        </a>
                                    <?php else: ?>
                                        <span>No document uploaded</span>
                                    <?php endif; ?>
                                </div>
                                <div class="detail-group">
                                    <label>Company Image:</label>
                                    <?php if ($verification['company_image']): ?>
                                        <a href="<?php echo htmlspecialchars($verification['company_image']); ?>" class="file-link" target="_blank" onclick="event.stopPropagation()">
                                            <i class="fas fa-image"></i>
                                            View Image
                                        </a>
                                    <?php else: ?>
                                        <span>No image uploaded</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="detail-group">
                            <label>Company Description:</label>
                            <p><?php echo nl2br(htmlspecialchars($verification['description'])); ?></p>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-verifications">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                    <p>No pending verifications found.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        function toggleVerificationDetails(card) {
            // Toggle the expanded class on the clicked card
            card.classList.toggle('expanded');
        }

        // Prevent any focus outlines
        document.addEventListener('focusin', function(e) {
            if (e.target.matches('.verification-card, .approve-btn, .reject-btn, .file-link')) {
                e.target.style.outline = 'none';
            }
        });
    </script>
</body>
</html>
<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get all payments with user and booking details
$payments = $conn->query("
    SELECT p.*, u.username, u.company_name, s.booking_id, s.ship_id, s.from_port, s.to_port, s.total_amount
    FROM payments p
    JOIN users u ON p.user_id = u.user_id
    JOIN schedule s ON p.booking_id = s.booking_id
    ORDER BY p.transaction_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Payments</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6);
        margin: 60px 0 60px 0;
        }
        
        .card-header {
            background:url('https://www.itl.cat/pngfile/big/14-146641_printing-money-wallpaper-black-and-white-money.jpg');
            background-size: cover;                        
            color: black;
            padding: 2rem;
            text-align: center;
        }
        
        .card-header i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .card-content {
            padding: 2rem;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            border: 2px solid #e9ecef;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .stat-card.amount i { color: #28a745; }
        .stat-card.payments i { color: #007bff; }
        .stat-card.pending i { color: #ffc107; }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #000000ff;
        }
        
        .stat-label {
            color: #000000ff;
            font-size: 0.9rem;
        }
        
        /* Payment Card Styles - Collapsible */
        .payment-card {
            border: 2px solid #ffffffff;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            margin-top: 2rem;
            background: white;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.45);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 120px; /* Fixed height when collapsed */
        }

        /* Expanded state - full height */
        .payment-card.expanded {
            height: auto;
            min-height: 120px;
        }

        /* Black blur shadow overlay for collapsed state */
        .payment-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0);
            
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 10px;
        }

        /* Remove the blur shadow when expanded */
        .payment-card.expanded::before {
            background: rgba(0, 0, 0, 0);
            backdrop-filter: blur(0);
            -webkit-backdrop-filter: blur(0);
        }

        /* Ensure payment header stays above the blur overlay */
        .payment-header {
            position: relative;
            z-index: 2;
        }

        /* Hide payment details when collapsed */
        .payment-details {
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .payment-card:not(.expanded) .payment-details {
            opacity: 0;
            max-height: 0;
            overflow: hidden;
        }

        .payment-card.expanded .payment-details {
            opacity: 1;
            max-height: 500px;
        }
        
        .payment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #000000ff;
        }
        
        .payment-info h3 {
            color: #000000ff;
            margin-bottom: 0.5rem;
        }
        
        .payment-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .detail-group {
            margin-bottom: 0.5rem;
        }
        
        .detail-group label {
            font-weight: bold;
            color: #000000ff;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .status-completed {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .no-payments {
            text-align: center;
            padding: 3rem;
            color: #000000ff;
            background: #f8f9fa;
            border-radius: 10px;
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
            color: #000000;
            margin-left: 10px;
        }

        .payment-card.expanded .expand-icon {
            transform: rotate(180deg);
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
            <i class="fas fa-money-bill-wave"></i>
            <h2><b>PAYMENTS RECEIVED</b></h2>
        </section>
        
        <section class="card-content">
            <?php
            // Calculate stats
            $total_amount = 0;
            $total_payments = 0;
            $pending_payments = 0;
            
            $payments->data_seek(0); // Reset pointer
            while($payment = $payments->fetch_assoc()) {
                $total_amount += $payment['amount'];
                $total_payments++;
                if ($payment['payment_status'] == 'pending') {
                    $pending_payments++;
                }
            }
            ?>
            
            <div class="stats-cards">
                <article class="stat-card amount">
                    <i class="fas fa-rupee-sign"></i> <!-- Changed from dollar-sign to rupee-sign -->
                    <div class="stat-number">₹<?php echo number_format($total_amount, 2); ?></div> <!-- Changed to ₹ -->
                    <div class="stat-label">Total Amount Received</div>
                </article>
                <article class="stat-card payments">
                    <i class="fas fa-credit-card"></i>
                    <div class="stat-number"><?php echo $total_payments; ?></div>
                    <div class="stat-label">Total Payments</div>
                </article>
                
                <article class="stat-card pending">
                    <i class="fas fa-clock"></i>
                    <div class="stat-number"><?php echo $pending_payments; ?></div>
                    <div class="stat-label">Pending Payments</div>
                </article>
            </div>
            
            <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>PAYMENT DETAILS</center></h2>
            
            <?php if ($payments->num_rows > 0): ?>
                <?php 
                $payments->data_seek(0); // Reset pointer again
                while($payment = $payments->fetch_assoc()): 
                ?>
                    <article class="payment-card" onclick="togglePaymentDetails(this)">
                        <div class="payment-header">
                            <div class="payment-info">
                                <h3>
                                    <i class="fas fa-money-bill-wave"></i>
                                    PAYMENT ID: <?php echo htmlspecialchars($payment['payment_id']); ?>
                                    <i class="fas fa-chevron-down expand-icon"></i>
                                </h3>
                                <p>User: <?php echo htmlspecialchars($payment['username']); ?> | Company: <?php echo htmlspecialchars($payment['company_name']); ?></p>
                            </div>
                            <div class="status-badge status-<?php echo $payment['payment_status']; ?>">
                                <?php echo ucfirst($payment['payment_status']); ?>
                            </div>
                        </div>
                        
                        <div class="payment-details">
                            <div>
                                <div class="detail-group">
                                    <label>Booking ID:</label>
                                    <span><?php echo htmlspecialchars($payment['booking_id']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Ship ID:</label>
                                    <span><?php echo htmlspecialchars($payment['ship_id']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Route:</label>
                                    <span><?php echo htmlspecialchars($payment['from_port']); ?> to <?php echo htmlspecialchars($payment['to_port']); ?></span>
                                </div>
                            </div>
                            
                            <div>
                                <div class="detail-group">
                                    <label>Amount:</label>
                                    <span style="font-weight: bold; color: #2e7d32;">₹<?php echo number_format($payment['amount'], 2); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Payment Mode:</label>
                                    <span><?php echo str_replace('_', ' ', ucwords($payment['payment_mode'])); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Transaction Date:</label>
                                    <span><?php echo date('M j, Y g:i A', strtotime($payment['transaction_date'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-payments">
                    <i class="fas fa-money-bill-wave" style="font-size: 4rem; margin-bottom: 1rem;"></i>
                    <p>No payments received yet.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        function togglePaymentDetails(card) {
            // Toggle the expanded class on the clicked card
            card.classList.toggle('expanded');
        }
    </script>
</body>
</html>
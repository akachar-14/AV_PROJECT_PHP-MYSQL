<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['booking_id'])) {
    header("Location: user_schedule.php");
    exit();
}

$booking_id = $_SESSION['booking_id'];

// Get booking details
$stmt = $conn->prepare("SELECT * FROM schedule WHERE booking_id = ?");
$stmt->bind_param("s", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    header("Location: user_schedule.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay'])) {
    $payment_mode = isset($_POST['payment_mode']) ? trim($_POST['payment_mode']) : '';
    
    if (empty($payment_mode)) {
        $error = "Please select a payment mode!";
    } else {
        // Generate payment ID
        $payment_id = 'PAY' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Insert into payments table
        $stmt = $conn->prepare("INSERT INTO payments (payment_id, booking_id, user_id, amount, payment_mode) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssds", $payment_id, $booking_id, $_SESSION['user_id'], $booking['total_amount'], $payment_mode);
        
        if ($stmt->execute()) {
            $_SESSION['payment_id'] = $payment_id;
            header("Location: domi_payment.php");
            exit();
        } else {
            $error = "Error processing payment: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - AVDB</title>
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
        }
        .btn:hover {
            background: #000000ff;
            color:white;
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
            background:url('https://www.itl.cat/pngfile/big/14-146641_printing-money-wallpaper-black-and-white-money.jpg');
            background-size: cover;                        
            color: black;
            padding: 2rem;
            text-align: center;
        }
        
        .card-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .card-content {
            padding: 2rem;
        }
        
        .booking-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #e9ecef;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            margin-bottom: 0.5rem;
        }
        
        .detail-item label {
            font-weight: bold;
            color: #000000ff;
        }
        
        .amount-breakdown {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid #454545ff;
        }
        
        .amount-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #343434ff;
        }
        
        .amount-row.total {
            font-weight: bold;
            font-size: 1.1rem;
            color: #28b02fff;
            border-bottom: none;
        }
        
        .payment-modes {
            margin-bottom: 2rem;
             border-bottom:1px solid #343434ff;
        }
        
        .payment-option {
            display: flex;
            align-items: center;
            padding: 1rem;
            border: 2px solid #ddd;
            border-radius: 8px;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: border-color 0.3s;
        }
        
        .payment-option:hover {
            border-color: #00ff2fff;
        }
        
        .payment-option input[type="radio"] {
            margin-right: 1rem;
            border-color: #00ff2fff;
        }
        
        .payment-info {
            flex: 1;
        }
        
        .payment-info h4 {
            margin-bottom: 0.25rem;
            color: #000000ff;
        }
        
        .payment-info p {
            color: #3c3c3cff;
            font-size: 0.9rem;
        }
        
        .pay-btn {
            width: 100%;
            padding: 0.75rem;
            background: #17c43fff;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .pay-btn:hover {
            background: #1dc742ff;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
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
        </div>
    </header>
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-credit-card"></i>
            <h2><b>PAYMENT</b></h2>
        </section>
        
        <section class="card-content">
            <article class="booking-details">
                <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>BOOKING DETAILS</center></h2>
                <div class="details-grid">
                    <div class="detail-item">
                        <label>Booking ID:</label>
                        <span><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                    </div>
                    
                    <div class="detail-item">
                        <label>Route:</label>
                        <span><?php echo htmlspecialchars($booking['from_port']); ?> to <?php echo htmlspecialchars($booking['to_port']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Departure:</label>
                        <span><?php echo date('M j, Y', strtotime($booking['departure_date'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Containers:</label>
                        <span><?php echo $booking['container_count']; ?> x <?php echo ucfirst($booking['container_type']); ?></span>
                    </div>
                    
                </div>
                
                <div class="amount-breakdown">
                    <h3 style="margin-bottom: 1rem; color: #000000ff;"><center>AMOUNT BREAKDOWN</center></h3>
                    <div class="amount-row">
                        <span><b>Base Amount:</b></span>
                        <span>₹<?php echo number_format($booking['base_amount'], 2); ?></span>
                    </div>
                    <div class="amount-row">
                        <span><b>Safety Charge (<?php echo ucfirst($booking['safety_level']); ?>):</b></span>
                        <span>₹<?php echo number_format($booking['safety_charge'], 2); ?></span>
                    </div>
                    <div class="amount-row">
                        <span><b>Security Charge (<?php echo ucfirst($booking['security_level']); ?>):</b></span>
                        <span>₹<?php echo number_format($booking['security_charge'], 2); ?></span>
                    </div>
                    <div class="amount-row">
                        <span><b>GST (18%):</b></span>
                        <span>₹<?php echo number_format($booking['gst_amount'], 2); ?></span>
                    </div>
                    <div class="amount-row total">
                        <span><b>Total Amount:</b></span>
                        <span>₹<?php echo number_format($booking['total_amount'], 2); ?></span>
                    </div>
                </div>
            </article>
            
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="payment-modes">
                    <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>PAYMENT MODE</center></h2>
                    
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="international_wire" required>
                        <div class="payment-info">
                            <h4>International Wire Transfer</h4>
                            <p>Secure international bank transfer with SWIFT code</p>
                        </div>
                    </label>
                    
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="letter_of_credit">
                        <div class="payment-info">
                            <h4>Letter of Credit</h4>
                            <p>Bank guarantee for international trade transactions</p>
                        </div>
                    </label>
                    
                    <label class="payment-option">
                        <input type="radio" name="payment_mode" value="bank_transfer">
                        <div class="payment-info">
                            <h4>International Bank Transfer</h4>
                            <p>Direct bank transfer with IBAN/Account number</p>
                        </div>
                    </label>
                </div>
                
                <button type="submit" name="pay" class="pay-btn">
                    <i class="fas fa-lock"></i>
                    Proceed to Payment - ₹<?php echo number_format($booking['total_amount'], 2); ?>
                </button>
            </form>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>
</body>
</html>
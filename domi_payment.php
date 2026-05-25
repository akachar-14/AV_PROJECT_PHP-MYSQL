<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['payment_id'])) {
    header("Location: user_schedule.php");
    exit();
}

$payment_id = $_SESSION['payment_id'];

// Get payment details with user and booking info
$stmt = $conn->prepare("
    SELECT p.*, s.total_amount, s.booking_id, u.username, u.company_name,
           sh.ship_name, sh.ship_id, r.from_port, r.to_port
    FROM payments p 
    JOIN schedule s ON p.booking_id = s.booking_id 
    JOIN users u ON p.user_id = u.user_id
    JOIN ships sh ON s.ship_id = sh.ship_id
    JOIN routes r ON s.ship_id = r.ship_id AND s.from_port = r.from_port AND s.to_port = r.to_port
    WHERE p.payment_id = ?
");
$stmt->bind_param("s", $payment_id);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();

if (!$payment) {
    header("Location: user_schedule.php");
    exit();
}

$error = '';
$success = false;

// Payment mode details
$payment_modes_info = [
    'international_wire' => [
        'name' => 'International Wire Transfer',
        'details' => [
            'Bank Name' => 'AIB',
            'SWIFT Code' => 'DOMIUS33',
            'Account Number' => '9807654321',
            'Beneficiary Name' => 'AV Shipping Corporation',
            'Beneficiary Address' => '029, Head, 999+, Brain',
            'Reference' => $payment['booking_id']
        ]
    ],
    // Update payment mode details for INR:
'letter_of_credit' => [
    'name' => 'Letter of Credit',
    'details' => [
        'Issuing Bank' => 'Artificial International Bank',
        'SWIFT Code' => 'DOMIUS33',
        'L/C Number' => 'LC' . $payment['booking_id'],
        'Beneficiary' => 'AV Shipping Corporation',
        'Amount' => '₹' . number_format($payment['total_amount'], 2), 
        'Expiry Date' => date('Y-m-d', strtotime('+30 days')),
        'Documents Required' => 'Bill of Lading, Commercial Invoice, Packing List'
    ]
],
    'bank_transfer' => [
        'name' => 'International Bank Transfer',
        'details' => [
            'Bank Name' => 'Artificial International Bank',
            'IBAN' => 'US98DOMI09876543210987',
            'Account Number' => '9807654321',
            'Beneficiary Name' => 'AV Shipping Corporation',
            'Bank Address' => '029, Head, 999+, Brain',
            'Routing Number' => '026009593',
            'Reference' => $payment['booking_id']
        ]
    ]
];

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    // Update payment status
    $update_stmt = $conn->prepare("UPDATE payments SET payment_status = 'completed' WHERE payment_id = ?");
    $update_stmt->bind_param("s", $payment_id);
    
    // Update booking status
    $update_booking = $conn->prepare("UPDATE schedule SET status = 'confirmed' WHERE booking_id = ?");
    $update_booking->bind_param("s", $payment['booking_id']);
    
    if ($update_stmt->execute() && $update_booking->execute()) {
        $success = true;
    } else {
        $error = "Payment processing failed. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Domi Banking - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #000000e8 0%, #2a2a2af1 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .bank-header {
            width: 100%;
            background: rgba(0, 0, 0, 1);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 1rem 2rem;
            position: fixed;
            top: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
        }
        
        .bank-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .bank-logo i {
            font-size: 2rem;
        }
        
        .security-badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #4caf50;
            font-weight: bold;
        }
        
        .card-container {
            width: 95%;
            max-width: 1000px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            margin-top: 80px;
        }
        
        .bank-header-card {
            background: linear-gradient(45deg, #000000ff, #000000ff);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .bank-header-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #00ff08ff, #008cffff, #ff0000ff);
        }
        
        
        .payment-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #e9ecef;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-row:last-child {
            border-bottom: none;
            font-weight: bold;
            color: #19a760ff;
            font-size: 1.1rem;
        }
        
        .payment-mode-details {
            background: #e7f3ff;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-left: 4px solid #19a760ff;
        }
        
        .mode-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            color: #19a760ff;
        }
        
        .mode-detail {
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #bbdefb;
        }
        
        .mode-detail:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .detail-label {
            font-weight: bold;
            color: #000000ff;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            color: #000000ff;
            font-family: 'Courier New', monospace;
        }
        
        .user-info {
            background: #f0f7ff;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #8b8b8bff;
        }
        
        .user-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        
        .user-info-row:last-child {
            margin-bottom: 0;
        }
        
        .pin-section {
            background: #fff;
            border: 2px solid #ffffffff;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
        }
        
        .pin-input-group {
            margin-bottom: 1.5rem;
        }
        
        .pin-input-group label {
            display: block;
            margin-bottom: 0.75rem;
            color: #000000ff;
            font-weight: bold;
            text-align: center;
        }
        
        .pin-container {
            display: flex;
            gap: 0.75rem;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .pin-digit {
            width: 60px;
            height: 70px;
            border: 3px solid #474747ff;
            border-radius: 10px;
            text-align: center;
            font-size: 1.8rem;
            font-weight: bold;
            background: #f8f9fa;
        }
        
        .pin-digit:focus {
            border-color:  #3283d4ff;
            outline: none;
            box-shadow: 0 0 10px rgba(33, 150, 243, 0.3);
            background: #ffffffff;
        }
        
        .verify-btn {
            width: 100%;
            padding: 1rem;
            background: #3493e0ff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .verify-btn:hover {
            background: #0080ffff;
            transform: translateY(-2px);
        }
        
        .verify-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .confirm-btn {
            width: 100%;
            padding: 1rem;
            background: #359638ff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .confirm-btn:hover {
            background: #29a92fff;
             transform: translateY(-2px);
        }
        
        .confirm-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .success-message {
            text-align: center;
            padding: 2rem;
        }
        
        .success-message i {
            font-size: 2rem;
            color: #000000ff;
            margin-bottom: 1rem;
        }
        
        .success-message h3 {
            color: #000000ff;
            margin-bottom: 1rem;
        }
        
        .continue-btn {
            width: 100%;
            padding: 1rem;
            background: #13e235ff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .security-features {
            display: flex;
            justify-content: space-around;
            margin-top: 1rem;
            padding: 1rem;
            background: #e8f5e8;
            border-radius: 8px;
            font-size: 0.8rem;
            color: #2e7d32;
        }
        
        .feature {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .instruction-note {
            text-align: center;
            color: #000000ff;
            font-size: 0.9rem;
            margin-top: 0.5rem;
            background: #ffffffff;
            padding: 0.5rem;
            border-radius: 5px;
            border: 1px solid #ffffffff;
        }
        
        .pin-status {
            text-align: center;
            margin: 1rem 0;
            padding: 0.75rem;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .pin-correct {
            background: #ffffffff;
            color: #155724;
            border: 1px solid #ffffffff;
        }
        
        .quick-pin-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .quick-pin-btn {
            padding: 0.5rem 1rem;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .quick-pin-btn:hover {
            background: #000000ff;
        }
    </style>
</head>
<body>
    <header class="bank-header">
        <div class="bank-logo">
            <i class="fas fa-university"></i>
            <span>ARTIFICIAL INTERNATIONAL BANK</span>
        </div>
        <div class="security-badge">
            <i class="fas fa-shield-alt"></i>
            <span>Secure Payment Gateway</span>
        </div>
    </header>
    
    <main class="card-container">
        <?php if ($success): ?>
            
            <section class="card-content">
    <div class="success-message">
        <i class="fas fa-check-circle" style="color:green"></i>
        <h3>PAYMENT CONFIRMED.!</h3>
        <div><b>
        <p>Amount: <strong>₹<?php echo number_format($payment['total_amount'], 2); ?></strong></p>
        </b></div>
        <div><b>
        <p>Transaction ID: <strong><?php echo htmlspecialchars($payment_id); ?></strong></p>
        </b></div>
        <div><b>
        <p>Booking ID: <strong><?php echo htmlspecialchars($payment['booking_id']); ?></strong></p>
        </b></div>
        <div><b>
        <p>Your shipment has been successfully scheduled!</p>
        </b></div>
        
        <a href="user_bookedbill.php" class="confirm-btn">
            VIEW BOOKING DETAILS
        </a>
    </div>
</section>
        <?php else: ?>
            <section class="bank-header-card">
                <i class="fas fa-lock"></i>
                <h2>SECURE PAYMENT</h2>
                <p>Artifcial International Banking</p>
            </section>
            
            <section class="card-content">
                <!-- User Information -->
                <div class="user-info">
                    <div class="user-info-row">
                        <span><strong>Payer Name:</strong></span>
                        <span><?php echo htmlspecialchars($payment['username']); ?></span>
                    </div>
                    <div class="user-info-row">
                        <span><strong>Company:</strong></span>
                        <span><?php echo htmlspecialchars($payment['company_name']); ?></span>
                    </div>
                </div>
                
                <div class="payment-details">
                    <h3 style="margin-bottom: 1rem; color: #000000ff;">Transaction Details</h3>
                    <div class="detail-row">
                        <span><b>Merchant:</b></span>
                        <span>AV Shipping System</span>
                    </div>
                    <div class="detail-row">
                        <span><b>Payment ID:</b></span>
                        <span><?php echo htmlspecialchars($payment_id); ?></span>
                    </div>
                    <div class="detail-row">
                        <span><b>Booking ID:</b></span>
                        <span><?php echo htmlspecialchars($payment['booking_id']); ?></span>
                    </div>
                    <div class="detail-row">
                    <span><b>Amount:</b></span>
                    <span>₹<?php echo number_format($payment['total_amount'], 2); ?></span>
                    </div>
                        <div class="detail-row">
                        <span><b>Currency:</b></span>
                        <span>INR</span>
                    </div>

                    <div class="detail-row">
                        <span>Payment Method:</span>
                        <span><?php echo $payment_modes_info[$payment['payment_mode']]['name']; ?></span>
                    </div>
                </div>
                
                <!-- Payment Mode Specific Details -->
                <div class="payment-mode-details">
                    <div class="mode-header">
                        <i class="fas fa-info-circle"></i>
                        <h4><?php echo $payment_modes_info[$payment['payment_mode']]['name']; ?> Details</h4>
                    </div>
                    
                    <?php foreach ($payment_modes_info[$payment['payment_mode']]['details'] as $label => $value): ?>
                        <div class="mode-detail">
                            <span class="detail-label"><?php echo $label; ?>:</span>
                            <span class="detail-value"><?php echo $value; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- PIN Entry Section -->
                <div class="pin-section">
                    <div class="pin-input-group">
                        <label>Enter your 4-digit Security PIN:</label>
                        <div class="pin-container">
                            <input type="password" class="pin-digit" maxlength="1" pattern="[0-9]" oninput="moveToNext(this, 1)">
                            <input type="password" class="pin-digit" maxlength="1" pattern="[0-9]" oninput="moveToNext(this, 2)">
                            <input type="password" class="pin-digit" maxlength="1" pattern="[0-9]" oninput="moveToNext(this, 3)">
                            <input type="password" class="pin-digit" maxlength="1" pattern="[0-9]" oninput="moveToNext(this, 4)">
                        </div>
                        
                    
                    <button type="button" class="verify-btn" onclick="verifyPin()">
                        <i class="fas fa-check-circle"></i>
                        Verify PIN
                    </button>
                    
                    <div id="pinStatus" class="pin-status" style="display: none;"></div>
                </div>
                <div class="instruction-note">
                    <i class="fas fa-info-circle"></i>
                    Enter 4-digit PIN and click "Verify PIN" to proceed.
                </div>
                <div class="instruction-note">
                    <i class=""></i>
        
                </div>
                
                <form method="POST" action="" id="paymentForm">
                    <button type="submit" name="confirm_payment" class="confirm-btn">
                    <i class="fas fa-lock"></i>
                    Confirm Payment - ₹<?php echo number_format($payment['total_amount'], 2); ?> 
                    </button>
                </form>
                
                
                
                <div class="security-features">
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <span>256-bit SSL</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-user-shield"></i>
                        <span>PCI DSS</span>
                    </div>
                    <div class="feature">
                        <i class="fas fa-check-circle"></i>
                        <span>Verified</span>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <script>
        let pinVerified = false;
        
        function moveToNext(input, nextIndex) {
            if (input.value.length === 1) {
                const nextInput = document.querySelectorAll('.pin-digit')[nextIndex];
                if (nextInput) {
                    nextInput.focus();
                }
            }
        }
        
        function fillQuickPin(pin) {
            const inputs = document.querySelectorAll('.pin-digit');
            for (let i = 0; i < 4; i++) {
                if (inputs[i]) {
                    inputs[i].value = pin[i] || '';
                }
            }
            // Focus on the verify button after filling
            document.querySelector('.verify-btn').focus();
        }
        
        function clearPin() {
            const inputs = document.querySelectorAll('.pin-digit');
            inputs.forEach(input => {
                input.value = '';
            });
            inputs[0].focus();
            pinVerified = false;
            document.getElementById('confirm-Btn').disabled = true;
            document.getElementById('pinStatus').style.display = 'none';
        }
        
        function verifyPin() {
            const inputs = document.querySelectorAll('.pin-digit');
            let pin = '';
            let allFilled = true;
            
            inputs.forEach(input => {
                pin += input.value;
                if (!input.value) {
                    allFilled = false;
                }
            });
            
            if (!allFilled) {
                alert('Please enter a complete 4-digit PIN');
                return;
            }
            
            // Show success alert - ANY PIN is correct
            alert('✓ PIN Verified Successfully!\nYour PIN ' + pin + ' is correct.\nClick "Proceed to Booking Confirmation" to continue.');
            
            // Show success message
            const pinStatus = document.getElementById('pinStatus');
            pinStatus.innerHTML = '<i class="fas fa-check-circle"></i> PIN Verified Successfully!';
            pinStatus.className = 'pin-status pin-correct';
            pinStatus.style.display = 'block';
            
            // Enable the confirm button
            pinVerified = true;
            document.getElementById('confirm-Btn').disabled = false;
            
            // Focus on the confirm button
            document.getElementById('confirm-Btn').focus();
        }
        
        // Auto-focus first PIN input on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.pin-digit').focus();
        });
        
        // Handle form submission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            if (!pinVerified) {
                e.preventDefault();
                alert('Please verify your PIN first before proceeding.');
            }
        });
    </script>
</body>
</html>
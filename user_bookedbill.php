<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['booking_id'])) {
    header("Location: user_schedule.php");
    exit();
}

$booking_id = $_SESSION['booking_id'];
$user_id = $_SESSION['user_id'];

// Get complete booking details with payment info
$stmt = $conn->prepare("
    SELECT s.*, p.payment_id, p.payment_mode, p.payment_status, p.transaction_date,
           sh.ship_name, sh.ship_type,
           fp.port_name as from_port_name, tp.port_name as to_port_name
    FROM schedule s
    LEFT JOIN payments p ON s.booking_id = p.booking_id
    LEFT JOIN ships sh ON s.ship_id = sh.ship_id
    LEFT JOIN ports fp ON s.from_port = fp.port_code
    LEFT JOIN ports tp ON s.to_port = tp.port_code
    WHERE s.booking_id = ? AND s.user_id = ?
");
$stmt->bind_param("ss", $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    header("Location: user_schedule.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - AVDB</title>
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
            background: linear-gradient(45deg, #4caf50, #45a049);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .card-header i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        
        .confirmation-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .card-content {
            padding: 2rem;
        }
        
        .booking-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            background: #f8f9fa;
        }
        
        .section-title {
            color: #000000ff;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #219241ff;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            margin-bottom: 0.5rem;
        }
        
        .detail-item label {
            font-weight: bold;
            color: #000000ff;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .amount-breakdown {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            border: 1px solid #ddd;
        }
        
        .amount-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .amount-row.total {
            font-weight: bold;
            font-size: 1.1rem;
            color: #2e7d32;
            border-bottom: none;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .pdf-btn, .cancel-btn {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .pdf-btn {
            background: #dc3545;
            color: white;
        }
        
        .cancel-btn {
            background: #ffc107;
            color: #262626ff;
        }
        .big-confirmation {
            text-align: center;
            padding: 2rem;
            background: #e8f5e8;
            border-radius: 10px;
            margin: 2rem 0;
        }
        
        .big-confirmation h2 {
            color: #2e7d32;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .big-confirmation p {
            color: #000000ff;
            font-size: 1.2rem;
        }
        
        /* NEW STYLES FOR ROW LAYOUT */
        .details-row {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .details-column {
            flex: 1;
            min-width: 300px;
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
            <a href="user_dashboard.html" class="btn">
                <i class="fas fa-arrow-left"></i>
                HOME
            </a>
        </div>
    </header>
    
    <main class="card-container" id="pdf-content">
        
        
        <section class="card-content">
            <div class="big-confirmation">
                <h2>✓ BOOKING CONFIRMED</h2>
                <p>Your shipment is scheduled for <strong><?php echo date('F j, Y', strtotime($booking['departure_date'])); ?></strong></p>
                <p>Departing from <strong><?php echo htmlspecialchars($booking['from_port_name']); ?></strong> to <strong><?php echo htmlspecialchars($booking['to_port_name']); ?></strong></p>
            </div>
            
            <!-- ROW LAYOUT FOR BOOKING, PAYMENT, AND AMOUNT DETAILS -->
            <div class="details-row">
                <!-- Booking Details Column -->
                <div class="details-column">
                    <article class="booking-card">
                        <h3 class="section-title">BOOKING DETAILS</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <label>Booking ID:</label>
                                <span><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Ship:</label>
                                <span><?php echo htmlspecialchars($booking['ship_name']); ?> (<?php echo htmlspecialchars($booking['ship_id']); ?>)</span>
                            </div>
                            <div class="detail-item">
                                <label>Route:</label>
                                <span><?php echo htmlspecialchars($booking['from_port_name']); ?> to <?php echo htmlspecialchars($booking['to_port_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Departure Date:</label>
                                <span><?php echo date('M j, Y', strtotime($booking['departure_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Arrival Date:</label>
                                <span><?php echo date('M j, Y', strtotime($booking['arrival_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Containers:</label>
                                <span><?php echo $booking['container_count']; ?> x <?php echo ucfirst($booking['container_type']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Goods Type:</label>
                                <span><?php echo htmlspecialchars($booking['goods_type']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Safety Level:</label>
                                <span><?php echo ucfirst($booking['safety_level']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Security Level:</label>
                                <span><?php echo ucfirst($booking['security_level']); ?></span>
                            </div>
                        </div>
                    </article>
                </div>
                
                <!-- Payment Details and Amount Breakdown Column -->
                <div class="details-column">
                    <article class="booking-card">
                        <h3 class="section-title">PAYMENT DETAILS</h3>
                        <div class="details-grid">
                            <div class="detail-item">
                                <label>Payment ID:</label>
                                <span><?php echo htmlspecialchars($booking['payment_id']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Payment Mode:</label>
                                <span><?php echo str_replace('_', ' ', ucwords($booking['payment_mode'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Payment Status:</label>
                                <span style="color: #2e7d32; font-weight: bold;"><?php echo ucfirst($booking['payment_status']); ?></span>
                            </div>
                            <div class="detail-item">
                                <label>Transaction Date:</label>
                                <span><?php echo date('M j, Y g:i A', strtotime($booking['transaction_date'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                                <label>Amount Breakdown</label>
                            <div class="amount-row">
                                <span>Base Amount:</span>
                                <span>₹<?php echo number_format($booking['base_amount'], 2); ?></span>
                            </div>  
                            <div class="amount-row">
                                <span>Safety Charge:</span>
                                <span>₹<?php echo number_format($booking['safety_charge'], 2); ?></span>
                            </div>
                            <div class="amount-row">
                                <span>Security Charge:</span>
                                <span>₹<?php echo number_format($booking['security_charge'], 2); ?></span>
                            </div>
                            <div class="amount-row">
                                <span>GST (18%):</span>
                                <span>₹<?php echo number_format($booking['gst_amount'], 2); ?></span>
                            </div>                  
                            <div class="amount-row total">
                                <span>Total Paid:</span>
                                <span>₹<?php echo number_format($booking['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
            
            <div class="action-buttons">
                <button onclick="downloadPDF()" class="pdf-btn">
                    <i class="fas fa-file-pdf"></i>
                    Download PDF
                </button>
                
                
            </div>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <script>
        function downloadPDF() {
            // Show loading message
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
            button.disabled = true;
            
            try {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('p', 'mm', 'a4');
                
                // Get only the card content (excluding header and footer)
                const element = document.getElementById('pdf-content');
                
                html2canvas(element, {
                    scale: 2, // Higher quality
                    useCORS: true,
                    logging: false
                }).then(canvas => {
                    const imgData = canvas.toDataURL('image/png');
                    const imgWidth = 190; // PDF page width
                    const imgHeight = canvas.height * imgWidth / canvas.width;
                    
                    // Add image to PDF
                    doc.addImage(imgData, 'PNG', 10, 10, imgWidth, imgHeight);
                    
                    // Save the PDF
                    doc.save('booking-confirmation-<?php echo $booking['booking_id']; ?>.pdf');
                    
                    // Reset button
                    button.innerHTML = originalText;
                    button.disabled = false;
                }).catch(error => {
                    console.error('Canvas error:', error);
                    alert('PDF generation failed. Please try again.');
                    button.innerHTML = originalText;
                    button.disabled = false;
                });
                
            } catch (error) {
                console.error('PDF generation failed:', error);
                alert('PDF download failed. Please try again.');
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }
    </script>
</body>
</html>
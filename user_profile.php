<?php
require_once 'config.php';

class UserProfile {
    private $conn;
    private $user_id;
    
    public function __construct($conn, $user_id) {
        $this->conn = $conn;
        $this->user_id = $user_id;
    }
    
    public function getUserDetails() {
        $sql = "SELECT * FROM users WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $this->user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    public function getUserBookings() {
        $sql = "SELECT * FROM schedule WHERE user_id = ? ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $this->user_id);
        $stmt->execute();
        return $stmt->get_result();
    }
    
    public function cancelBooking($booking_id) {
        $sql = "UPDATE schedule SET status = 'cancelled' WHERE booking_id = ? AND user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $booking_id, $this->user_id);
        return $stmt->execute();
    }
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$userProfile = new UserProfile($conn, $user_id);

// Initialize messages
$success_message = '';
$error_message = '';

// Handle booking cancellation
if (isset($_POST['cancel_booking']) && isset($_POST['booking_id'])) {
    $booking_id = trim($_POST['booking_id']);
    
    if (!empty($booking_id)) {
        if ($userProfile->cancelBooking($booking_id)) {
            $success_message = "Booking cancelled successfully!";
            header("Refresh: 2");
        } else {
            $error_message = "Failed to cancel booking. Please try again.";
        }
    } else {
        $error_message = "Invalid booking ID.";
    }
}

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Fetch user data
$user = $userProfile->getUserDetails();
$bookings_result = $userProfile->getUserBookings();

if (!$user) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - AVDB</title>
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
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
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

        /* Main Content */
        .main-content {
            margin-top: 100px;
            padding: 20px 0;
        }

        /* Profile Card */
        .profile-section {
            display: flex;
            justify-content: center;
            margin-bottom: 2rem;
        }

        .card {
            width: 100%;
            max-width: 1160px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 32px rgba(0, 0, 0, 0.55);
            transition: transform 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .profile-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #000000ff, #000000ff);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.55);
        }

        .profile-info h2 {
            color: #000000ff;
            margin-bottom: 5px;
            font-size: 1.8rem;
        }

        .profile-info p {
            color: #2c2c2cff;
            font-size: 1.1rem;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            margin-bottom: 1rem;
        }

        .detail-label {
            font-weight: 600;
            color: #000000ff;
            font-size: 0.9rem;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            color: #000000ff;
            padding: 12px 15px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid #000000ff;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .detail-value:hover {
            background: #ffffffff;
            border-color: #000000ff;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-active { background: #d1fae5; color: #065f46; }
        .status-inactive { background: #fef3c7; color: #d97706; }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-confirmed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #dc2626; }
        .status-completed { background: #dbeafe; color: #1e40af; }

        /* Bookings Section */
        .bookings-section {
            margin-top: 3rem;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: black;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 15px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        /* Booking Card Styles */
        .booking-card {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.57);
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
           
        }

        .booking-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background:linear-gradient(180deg, #ffffffff , #ffffffff , #ffffffff , #ffffffff);
            backdrop-filter: blur(5px);
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 8px;
        }

        .booking-card.expanded::before {
            background: rgba(255, 255, 255, 1);
            backdrop-filter: blur(0px);
        }

        .booking-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.59);
        }

        .booking-card.expanded {
            background: linear-gradient(135deg, #818181ff 0%, #818181ff 100%);
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 1);
            position: relative;
            z-index: 2;
        }

        .booking-id {
            font-weight: 600;
            color: #000000ff;
           
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .expand-icon {
            transition: transform 0.3s ease;
            color: black;
            text-shadow: 1px 1px 2px rgba(255, 255, 255, 0.37);
        }

        .booking-card.expanded .expand-icon {
            transform: rotate(180deg);
        }

        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .booking-card.expanded .booking-details {
            max-height: 200px;
            margin-bottom: 1.5rem;
        }

        .booking-details .detail-label {
            color: rgba(0, 0, 0, 1);
            font-size: 0.8rem;
        }

        .booking-details .detail-value {
            background: rgba(0, 0, 0, 1);
            border: 1px solid rgba(0, 0, 0, 1);
            color: white;
            backdrop-filter: blur(10px);
        }

        .booking-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .booking-card.expanded .booking-actions {
            max-height: 100px;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 1);
        }

        .btn-cancel {
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            font-size: 0.9rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-cancel:hover {
            background: #dc2626;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
        }

        .btn-cancel:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* No Bookings State */
        .no-bookings {
            text-align: center;
            padding: 3rem 2rem;
            color: #000000ff;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(75, 67, 67, 0.1);
        }

        .no-bookings i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            color: #353535ff;
        }

        .no-bookings h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: #4b5563;
        }

        /* Messages */
        .message {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        /* Footer */
        .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            margin-top:2rem;
            bottom: 0;
            background: rgba(0, 0, 0, 1);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
                flex-direction: column;
                gap: 15px;
            }
            
            .header-buttons {
                width: 100%;
                justify-content: space-between;
            }
            
            .main-content {
                margin-top: 140px;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .booking-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .booking-details {
                grid-template-columns: 1fr;
            }
            
            .booking-actions {
                justify-content: center;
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
                <button type="submit" name="logout" class="btn btn-logout" onclick="return confirmLogout()">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </button>
            </form>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container main-content">
        <!-- Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Profile Section -->
        <div class="profile-section">
            <div class="card">
                <div class="profile-header">
                    <div class="profile-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
                
                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">User ID</div>
                        <div class="detail-value"><?php echo htmlspecialchars($user['user_id']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Company Name</div>
                        <div class="detail-value"><?php echo htmlspecialchars($user['company_name'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Contact Number</div>
                        <div class="detail-value"><?php echo htmlspecialchars($user['contact_no'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Status</div>
                        <div class="detail-value">
                            <span class="status-badge status-<?php echo $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">Member Since</div>
                        <div class="detail-value"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                    </div>
                    <div class="detail-item full-width">
                        <div class="detail-label">Address</div>
                        <div class="detail-value"><?php echo htmlspecialchars($user['address'] ?? 'N/A'); ?></div>
                    </div>
                    
                </div>
            </div>
        </div>

        <!-- Bookings Section -->
        <div class="bookings-section">
            <h2 class="section-title">
                <i class="fas fa-list"></i>
                My Bookings
            </h2>
            
            <?php if ($bookings_result->num_rows > 0): ?>
                <?php while($booking = $bookings_result->fetch_assoc()): ?>
                    <div class="booking-card" onclick="toggleBookingDetails(this)">
                        <div class="booking-header">
                            <div class="booking-id">
                                <i class="fas fa-route"></i>
                                BOOKING #<?php echo htmlspecialchars($booking['booking_id']); ?>
                                <i class="fas fa-chevron-down expand-icon"></i>
                            </div>
                            <div class="status-badge status-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </div>
                        </div>
                        
                        <div class="booking-details">
                            <div>
                                <div class="detail-label">Route</div>
                                <div class="detail-value">
                                    <i class="fas fa-route"></i>
                                    <?php echo htmlspecialchars($booking['from_port']); ?> → <?php echo htmlspecialchars($booking['to_port']); ?>
                                </div>
                            </div>
                            <div>
                                <div class="detail-label">Departure Date</div>
                                <div class="detail-value">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('M d, Y', strtotime($booking['departure_date'])); ?>
                                </div>
                            </div>
                            <div>
                                <div class="detail-label">Arrival Date</div>
                                <div class="detail-value">
                                    <i class="fas fa-calendar-check"></i>
                                    <?php echo date('M d, Y', strtotime($booking['arrival_date'])); ?>
                                </div>
                            </div>
                            <div>
                                <div class="detail-label">Total Amount</div>
                                <div class="detail-value">
                                    <i class="fas fa-rupee-sign"></i>
                                    ₹<?php echo number_format($booking['total_amount'], 2); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="booking-actions">
                            <form method="POST" onsubmit="return confirmCancellation()">
                                <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['booking_id']); ?>">
                                <button type="submit" name="cancel_booking" class="btn-cancel" 
                                    <?php echo ($booking['status'] != 'pending' && $booking['status'] != 'confirmed') ? 'disabled' : ''; ?>>
                                    <i class="fas fa-times"></i> Cancel Booking
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-bookings">
                    <i class="fas fa-inbox"></i>
                    <h3>No Bookings Found</h3>
                    <p>You haven't made any bookings yet. Start by creating your first booking!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        // Toggle booking details
        function toggleBookingDetails(card) {
            card.classList.toggle('expanded');
        }

        // Confirmation for logout
        function confirmLogout() {
            return confirm('Are you sure you want to logout?');
        }

        // Confirmation for booking cancellation
        function confirmCancellation() {
            return confirm('Are you sure you want to cancel this booking? This action cannot be undone.');
        }

        // Close expanded cards when clicking outside
        document.addEventListener('click', function(event) {
            const bookingCards = document.querySelectorAll('.booking-card.expanded');
            bookingCards.forEach(card => {
                if (!card.contains(event.target)) {
                    card.classList.remove('expanded');
                }
            });
        });

        // Auto-hide messages after 5 seconds
        setTimeout(function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.opacity = '0';
                message.style.transition = 'opacity 0.5s ease';
                setTimeout(() => message.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
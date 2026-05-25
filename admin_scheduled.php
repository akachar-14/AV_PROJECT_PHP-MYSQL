<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle schedule rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reject_schedule'])) {
    $booking_id = isset($_POST['booking_id']) ? trim($_POST['booking_id']) : '';
    $rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';
    
    if (empty($booking_id)) {
        $error = "Booking ID is required!";
    } elseif (empty($rejection_reason)) {
        $error = "Please provide a reason for rejection.";
    } else {
        // Update schedule status to rejected
        $stmt = $conn->prepare("UPDATE schedule SET status = 'cancelled', rejection_reason = ? WHERE booking_id = ?");
        $stmt->bind_param("ss", $rejection_reason, $booking_id);
        
        if ($stmt->execute()) {
            $success = "Schedule rejected successfully!";
        } else {
            $error = "Error rejecting schedule: " . $conn->error;
        }
    }
}

// Filter variables
$filter_user_id = isset($_GET['user_id']) ? trim($_GET['user_id']) : '';
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_ship_id = isset($_GET['ship_id']) ? trim($_GET['ship_id']) : '';

// Build query with filters
$query = "
    SELECT 
        s.*,
        u.username,
        u.company_name,
        u.email,
        sh.ship_name,
        sh.ship_type,
        fp.port_name as from_port_name,
        tp.port_name as to_port_name
    FROM schedule s
    JOIN users u ON s.user_id = u.user_id
    JOIN ships sh ON s.ship_id = sh.ship_id
    JOIN ports fp ON s.from_port = fp.port_code
    JOIN ports tp ON s.to_port = tp.port_code
    WHERE 1=1
";

$params = [];
$types = '';

if (!empty($filter_user_id)) {
    $query .= " AND s.user_id LIKE ?";
    $params[] = "%$filter_user_id%";
    $types .= 's';
}

if (!empty($filter_status)) {
    $query .= " AND s.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if (!empty($filter_ship_id)) {
    $query .= " AND s.ship_id LIKE ?";
    $params[] = "%$filter_ship_id%";
    $types .= 's';
}

$query .= " ORDER BY s.created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$schedules = $stmt->get_result();

// Get unique users for filter dropdown
$users_result = $conn->query("SELECT user_id, username FROM users ORDER BY username");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Schedules - AVDB</title>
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
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.79);
        margin: 60px 0 60px 0;
        }
        
        .card-header {
            background:url('https://wallpapercave.com/wp/wp13956540.jpg');
            background-size: cover;                        
            color: white;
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
        
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #ffffffff;
        }
        
        .filter-title {
            margin-bottom: 1rem;
            color: #000000ff;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #000000ff;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.6rem;
            border: 2px solid #000000ff;
            border-radius: 5px;
            font-size: 0.9rem;
        }
        
        .filter-btn {
            padding: 0.6rem 1.5rem;
            background: #000000ff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
        .reset-btn {
            padding: 0.6rem 1.5rem;
            background: #5d5d5dff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            text-decoration: none;
        }
        
        /* Schedule Card Styles - COMPLETELY HIDDEN WHEN COLLAPSED */
        .schedule-card {
            background: #ffffffff; 
            background-size: cover;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            /* Persistent box shadow - always present */
            box-shadow: 1px 5px 15px rgba(0, 0, 0, 0.55);
            cursor: pointer;
            transition: all 1s ease;
            position: relative;
            overflow: hidden;
            height: 100px; /* Fixed height when collapsed */
            border: none; /* Remove any border */
            outline: none; /* Remove outline */
        }

        /* Expanded state - full height */
        .schedule-card.expanded {
            height: auto;
            min-height: 80px;
        }

        /* Remove box shadow on hover */
        .schedule-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.57);
        }

        /* Black blur shadow overlay for collapsed state */
        .schedule-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0); /* Darker overlay */
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 12px; /* Match card border radius */
        }

        /* Remove the blur shadow when expanded */
        .schedule-card.expanded::before {
            background: rgba(255, 255, 255, 1);
            backdrop-filter: blur(0);
            -webkit-backdrop-filter: blur(0);
        }

        /* Ensure content stays above the blur overlay */
        .schedule-header,
        .booking-info,
        .status-badge {
            position: relative;
            z-index: 2;
        }

        .schedule-card.expanded {
            background:#ffffffff; 
            background-size: cover;
        }
        
        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 1);
        }
        
        .booking-info h3 {
            color: #000000ff;
            margin-bottom: 0.5rem;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0);
        }
        
        .user-info {
            color: rgba(0, 0, 0, 1);
            font-size: 0.9rem;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
        }
        
        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
            border: none; /* Remove border */
            outline: none; /* Remove outline */
        }
        
        .status-pending {
            background: #fff3cd;
            color: #876500ff;
        }
        
        .status-confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        /* COMPLETELY HIDDEN CONTENT - only show when expanded */
        .schedule-details {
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

        .schedule-card.expanded .schedule-details {
            opacity: 1;
            max-height: 500px;
        }
        
        .detail-group {
            margin-bottom: 0.75rem;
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
        
        .amount-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
            border: none; /* Remove border */
        }

        .schedule-card.expanded .amount-info {
            opacity: 1;
            max-height: 300px;
        }
        
        .amount-row {
            display: flex;
            justify-content: space-between;
            padding: 0.25rem 0;
        }
        
        .amount-row.total {
            font-weight: bold;
            border-top: 1px solid #dee2e6;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            color: #2e7d32;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .schedule-card.expanded .action-buttons {
            opacity: 1;
            max-height: 100px;
        }
        
        .view-btn, .doc-btn, .reject-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            transition: all 0.3s;
            outline: none; /* Remove outline */
            box-shadow: none; /* Remove shadow */
        }
        
        .view-btn {
            background: #000000ff;
            color: white;
        }
        
        .view-btn:hover {
            background: #000000ff;
        }
        
        .doc-btn {
            background: #28a745;
            color: white;
        }
        
        .doc-btn:hover {
            background: #1e7e34;
        }
        
        .reject-btn {
            background: #dc3545;
            color: white;
        }
        
        .reject-btn:hover {
            background: #c82333;
        }
        
        .reject-btn:disabled {
            background: #545454ff;
            cursor: not-allowed;
        }
        
        .no-schedules {
            text-align: center;
            padding: 3rem;
            color: #000000ff;
            background: #f8f9fa;
            border-radius: 10px;
            border: none; /* Remove border */
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            border: 2px solid #e9ecef;
        }
        
        .stat-card i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #000000ff;
        }
        
        .stat-label {
            color: #000000ff;
            font-size: 0.9rem;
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
        
        .filter-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .rejection-reason {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 0.75rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #ab8000ff;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .schedule-card.expanded .rejection-reason {
            opacity: 1;
            max-height: 200px;
        }
        
        .rejection-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.72);
            border: none; /* Remove border */
        }
        
        .modal-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .modal-header h3 {
            color: #000000ff;
            margin: 0;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #000000ff;
            outline: none; /* Remove outline */
        }
        
        .modal-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #272727ff;
            border-radius: 5px;
            font-size: 1rem;
            resize: vertical;
            min-height: 100px;
            margin-bottom: 1.5rem;
            outline: none; /* Remove outline */
        }
        
        .modal-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }
        
        .cancel-btn {
            padding: 0.5rem 1rem;
            background: #1b1b1bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            outline: none; /* Remove outline */
        }
        
        .confirm-reject-btn {
            padding: 0.5rem 1rem;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            outline: none; /* Remove outline */
        }

        .expand-icon {
            transition: transform 0.3s ease;
            color: black;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
            margin-left: 10px;
        }

        .schedule-card.expanded .expand-icon {
            transform: rotate(180deg);
            color: #000000;
        }

        /* Remove all blue marks, borders, and focus indicators */
        .schedule-card:focus,
        .schedule-card:active,
        .schedule-card:focus-visible {
            outline: none !important;
            border: none !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25) !important;
        }

        /* Remove any blue highlights from status badges */
        .status-badge:focus,
        .status-badge:active,
        .status-badge:focus-visible {
            outline: none !important;
            border: none !important;
        }

        /* Remove blue borders from action buttons */
        .view-btn:focus,
        .doc-btn:focus,
        .reject-btn:focus,
        .view-btn:active,
        .doc-btn:active,
        .reject-btn:active,
        .view-btn:focus-visible,
        .doc-btn:focus-visible,
        .reject-btn:focus-visible {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
        }

        /* Remove focus from form elements */
        .form-group input:focus,
        .form-group select:focus,
        .modal-textarea:focus {
            outline: none !important;
            border: 2px solid #c8c8c8ff !important;
            box-shadow: none !important;
        }

        /* Remove any residual border artifacts */
        *:focus {
            outline: none !important;
        }

        /* Ensure no border artifacts on any elements */
        .schedule-card,
        .status-badge,
        .view-btn,
        .doc-btn,
        .reject-btn,
        .filter-btn,
        .reset-btn,
        .cancel-btn,
        .confirm-reject-btn,
        .close-btn {
            border: none !important;
            outline: none !important;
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
            <a href="admin_dashboard.html" class="btn">
                <i class="fas fa-arrow-left"></i>
                Back
            </a>
    </header>
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-calendar-alt"></i>
            <h2>ALL SCHEDULES</h2>
        </section>
        
        <section class="card-content">
            <?php if (isset($success)): ?>
                <div class="success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php
            // Calculate statistics
            $total_schedules = $schedules->num_rows;
            $pending_count = 0;
            $confirmed_count = 0;
            $cancelled_count = 0;
            $completed_count = 0;
            
            $schedules->data_seek(0);
            while($schedule = $schedules->fetch_assoc()) {
                switch($schedule['status']) {
                    case 'pending': $pending_count++; break;
                    case 'confirmed': $confirmed_count++; break;
                    case 'cancelled': $cancelled_count++; break;
                    case 'completed': $completed_count++; break;
                }
            }
            $schedules->data_seek(0); // Reset pointer
            ?>
            
            <!-- Statistics Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <i class="fas fa-calendar-alt" style="color: #000000ff;"></i>
                    <div class="stat-number"><?php echo $total_schedules; ?></div>
                    <div class="stat-label">Total Schedules</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="color: #ffc107;"></i>
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle" style="color: #28a745;"></i>
                    <div class="stat-number"><?php echo $confirmed_count; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-times-circle" style="color: #dc3545;"></i>
                    <div class="stat-number"><?php echo $cancelled_count; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <h3 class="filter-title">
                    <i class="fas fa-filter"></i>
                    Filter Schedules
                </h3>
                <form method="GET" action="" class="filter-form">
                    <div class="form-group">
                        <label>User ID</label>
                        <input type="text" name="user_id" value="<?php echo htmlspecialchars($filter_user_id); ?>" placeholder="Enter User ID">
                    </div>
                    
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Ship ID</label>
                        <input type="text" name="ship_id" value="<?php echo htmlspecialchars($filter_ship_id); ?>" placeholder="Enter Ship ID">
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="filter-btn">
                            <i class="fas fa-search"></i>
                            Apply
                        </button>
                        <a href="admin_scheduled.php" class="reset-btn">
                            <i class="fas fa-redo"></i>
                            Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Schedules List -->
            <h3 style="margin-bottom: 1rem; color: #000000ff;">
                <?php 
                echo "Schedules " . 
                     ($filter_user_id ? "for User: $filter_user_id " : "") .
                     ($filter_status ? "with Status: $filter_status " : "") .
                     ($filter_ship_id ? "on Ship: $filter_ship_id" : "");
                ?>
                (<?php echo $schedules->num_rows; ?> found)
            </h3>
            
            <?php if ($schedules->num_rows > 0): ?>
                <?php while($schedule = $schedules->fetch_assoc()): ?>
                    <article class="schedule-card" onclick="toggleScheduleDetails(this)">
                        <div class="schedule-header">
                            <div class="booking-info">
                                <h3>
                                    <i class="fas fa-calendar-alt"></i>
                                    BOOKING ID: <?php echo htmlspecialchars($schedule['booking_id']); ?>
                                    <i class="fas fa-chevron-down expand-icon"></i>
                                </h3>
                                <div class="user-info">
                                    User: <?php echo htmlspecialchars($schedule['username']); ?> 
                                    (<?php echo htmlspecialchars($schedule['user_id']); ?>) | 
                                    Company: <?php echo htmlspecialchars($schedule['company_name']); ?>
                                </div>
                            </div>
                            <div class="status-badge status-<?php echo $schedule['status']; ?>">
                                <?php echo ucfirst($schedule['status']); ?>
                            </div>
                        </div>
                        
                        <div class="schedule-details">
                            <div>
                                <div class="detail-group">
                                    <label>Ship:</label>
                                    <span><?php echo htmlspecialchars($schedule['ship_name']); ?> (<?php echo htmlspecialchars($schedule['ship_id']); ?>)</span>
                                </div>
                                <div class="detail-group">
                                    <label>Route:</label>
                                    <span><?php echo htmlspecialchars($schedule['from_port_name']); ?> to <?php echo htmlspecialchars($schedule['to_port_name']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Departure:</label>
                                    <span><?php echo date('M j, Y', strtotime($schedule['departure_date'])); ?></span>
                                </div>
                            </div>
                            
                            <div>
                                <div class="detail-group">
                                    <label>Arrival:</label>
                                    <span><?php echo date('M j, Y', strtotime($schedule['arrival_date'])); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Containers:</label>
                                    <span><?php echo $schedule['container_count']; ?> x <?php echo ucfirst($schedule['container_type']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Goods Type:</label>
                                    <span><?php echo htmlspecialchars($schedule['goods_type']); ?></span>
                                </div>
                            </div>
                            
                            <div>
                                <div class="detail-group">
                                    <label>Safety Level:</label>
                                    <span><?php echo ucfirst($schedule['safety_level']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Security Level:</label>
                                    <span><?php echo ucfirst($schedule['security_level']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Booked On:</label>
                                    <span><?php echo date('M j, Y g:i A', strtotime($schedule['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($schedule['rejection_reason']): ?>
                            <div class="rejection-reason">
                                <strong>Rejection Reason:</strong> <?php echo htmlspecialchars($schedule['rejection_reason']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="amount-info">
                            
                            <div class="amount-row total">
                                <span><b>Total Amount:</b></span>
                                <span>₹<?php echo number_format($schedule['total_amount'], 2); ?></span>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                                <?php if ($schedule['customs_approval_doc']): ?>
                                <a href="<?php echo htmlspecialchars($schedule['customs_approval_doc']); ?>" target="_blank" class="doc-btn">
                                    <i class="fas fa-file-download"></i>
                                    Customs Doc
                                </a>
                            <?php endif; ?>
                            <?php if ($schedule['status'] == 'pending' || $schedule['status'] == 'confirmed'): ?>
                                <button class="reject-btn" onclick="event.stopPropagation(); openRejectModal('<?php echo $schedule['booking_id']; ?>', '<?php echo htmlspecialchars($schedule['username']); ?>')">
                                    <i class="fas fa-times"></i>
                                    Reject Schedule
                                </button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-schedules">
                    <i class="fas fa-calendar-times" style="font-size: 4rem; margin-bottom: 1rem;"></i>
                    <p>No schedules found matching your criteria.</p>
                    <p style="font-size: 0.9rem; color: #888; margin-top: 0.5rem;">
                        Try adjusting your filters or check back later for new schedules.
                    </p>
                </div>
            <?php endif; ?>
        </section>
    </main>
    
    <!-- Rejection Modal -->
    <div id="rejectionModal" class="rejection-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Reject Schedule</h3>
                <button class="close-btn" onclick="closeRejectModal()">&times;</button>
            </div>
            <form method="POST" action="" id="rejectForm">
                <input type="hidden" name="booking_id" id="rejectBookingId">
                <p style="margin-bottom: 1rem; color: #000000ff;">
                    You are about to reject the schedule for <strong id="rejectUserName"></strong>.
                    Please provide a reason for rejection:
                </p>
                <textarea name="rejection_reason" class="modal-textarea" placeholder="Enter reason for rejection..." required></textarea>
                <div class="modal-actions">
                    <button type="button" class="cancel-btn" onclick="closeRejectModal()">Cancel</button>
                    <button type="submit" name="reject_schedule" class="confirm-reject-btn">
                        <i class="fas fa-times"></i>
                        Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        function toggleScheduleDetails(card) {
            // Toggle the expanded class on the clicked card
            card.classList.toggle('expanded');
        }
        
        function viewScheduleDetails(bookingId) {
            alert('Viewing details for booking: ' + bookingId + '\nThis would open a detailed view in a real implementation.');
        }
        
        function openRejectModal(bookingId, userName) {
            document.getElementById('rejectBookingId').value = bookingId;
            document.getElementById('rejectUserName').textContent = userName;
            document.getElementById('rejectionModal').style.display = 'flex';
        }
        
        function closeRejectModal() {
            document.getElementById('rejectionModal').style.display = 'none';
            document.getElementById('rejectForm').reset();
        }
        
        // Close modal when clicking outside
        document.getElementById('rejectionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRejectModal();
            }
        });
        
        // Auto-submit form when filters change (optional)
        document.querySelectorAll('select[name="status"]').forEach(select => {
            select.addEventListener('change', function() {
                if (this.value) {
                    this.form.submit();
                }
            });
        });

        // Prevent any focus outlines
        document.addEventListener('focusin', function(e) {
            if (e.target.matches('.schedule-card, .status-badge, .view-btn, .doc-btn, .reject-btn, .filter-btn, .reset-btn, .cancel-btn, .confirm-reject-btn, .close-btn')) {
                e.target.style.outline = 'none';
            }
        });
    </script>
</body>
</html>
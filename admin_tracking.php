<?php
require_once 'config.php';

// Fetch all confirmed shipments
$sql = "SELECT s.*, sh.ship_name, p1.port_name as from_port_name, p2.port_name as to_port_name,
               p1.country as from_country, p2.country as to_country
        FROM schedule s 
        JOIN ships sh ON s.ship_id = sh.ship_id 
        JOIN ports p1 ON s.from_port = p1.port_code 
        JOIN ports p2 ON s.to_port = p2.port_code 
        WHERE s.status = 'confirmed' 
        ORDER BY s.departure_date DESC";

$result = $conn->query($sql);
$shipments = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Calculate progress for each shipment
        $today = new DateTime();
        $departure = new DateTime($row['departure_date']);
        $arrival = new DateTime($row['arrival_date']);
        
        $total_days = $arrival->diff($departure)->days;
        $days_passed = $today->diff($departure)->days;
        $progress = min(100, max(0, ($days_passed / $total_days) * 100));
        
        $row['progress'] = round($progress);
        $row['days_remaining'] = max(0, $total_days - $days_passed);
        $row['status_text'] = $progress == 0 ? 'Ready to Depart' : 
                             ($progress >= 100 ? 'Arrived' : 'In Transit');
        $shipments[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Tracking - AVDB</title>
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
            display: flex;
            flex-direction: column;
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


        .container {
            flex: 1;
            padding: 2rem;
        }

        .admin-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-top:30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }

        .admin-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .admin-header h2 {
            color: #000000ff;
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
        }

        .admin-header p {
            color: #111111ff;
            font-size: 1.1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(180deg, #353535ff 50%, #000000ff 100% , #ffffffff 100%, #ffffffff 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.39);
             transition: all 0.3s ease;
        }
        .stat-card:hover {
            background:linear-gradient(180deg, #353535ff 50%, #000000ff 100% , #ffffffff 100%, #ffffffff 100%);
            transform: translateY(-4px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .shipments-grid {
            display: grid;
            gap: 1.5rem;
        }

        /* Shipment Card Styles - Collapsible */
        .shipment-card {
            background: linear-gradient(180deg, #ffffffff , #ffffffff , #ffffffff , #ffffffff);
            color: black;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.48);
            background-size: cover;
            border-radius: 15px;
            padding: 1.5rem;
            border-left: 5px solid #000000ff;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 170px; /* Fixed height when collapsed */
            cursor: pointer;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.57);
            border: none !important;
            outline: none !important;
        }

        /* Expanded state - full height */
        .shipment-card.expanded {
            height: auto;
            min-height: 200px;
        }

        /* Black blur shadow overlay for collapsed state */
        .shipment-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.6); /* Dark overlay */
            color:black;
            box-shadow:0 10px 15px rgba(0, 0, 0, 0.57);
            backdrop-filter: blur(0px); /* Less blur to see essential info */
            -webkit-backdrop-filter: blur(0px);
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 15px;
        }

        /* Remove the blur shadow when expanded */
        .shipment-card.expanded::before {
            background:linear-gradient(180deg, #ffffffff , #ffffffff , #ffffffff , #ffffffff);
            color:black;
            backdrop-filter: blur(0);
            -webkit-backdrop-filter: blur(0);
        }

        /* Ensure essential info stays above the blur overlay */
        .shipment-header,
        .ship-name,
        .progress-section {
            position: relative;
            z-index: 2;
        }

        .shipment-card:hover {
            transform: translateY(-5px);
            box-shadow:0 10px 15px rgba(0, 0, 0, 0.57);
        }

        .shipment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .booking-id {
            font-weight: bold;
            color: #000000ff;
            font-size: 1.2rem;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0);
        }

        .ship-name {
            color: #000000ff;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0);
            margin-bottom: 1rem;
        }

        /* Progress Section - ALWAYS VISIBLE */
        .progress-section {
            margin: 1rem 0;
            position: relative;
            z-index: 3; /* Higher z-index to stay above blur */
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .progress-label {
            color: #000000ff;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
        }

        .progress-percentage {
            color: #000000ff;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
        }

        .progress-bar {
            width: 100%;
            height: 12px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #2f2f2fff, #6f6f6fff);
            border-radius: 10px;
            transition: width 1s ease;
            position: relative;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, 
                rgba(255,255,255,0.3) 0%, 
                rgba(255,255,255,0.1) 50%, 
                rgba(255,255,255,0.3) 100%);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        /* HIDDEN CONTENT - only show when expanded */
        .route-info {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 1rem;
            margin: 1.5rem 0;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .shipment-card.expanded .route-info {
            opacity: 1;
            max-height: 200px;
        }

        .port {
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .port-code {
            font-size: 1.5rem;
            font-weight: bold;
            color: #000000ff;
        }

        .port-name {
            color: #000000ff;
            font-size: 0.9rem;
        }

        .route-arrow {
            font-size: 1.5rem;
            color: #000000ff;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(5px); }
        }

        .date-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1rem;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
        }

        .shipment-card.expanded .date-info {
            opacity: 1;
            max-height: 200px;
        }

        .date-card {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            transition: transform 0.3s ease;
        }

        .date-card:hover {
            transform: scale(1.05);
        }

        .date-label {
            color: #000000ff;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .date-value {
            color: #000000ff;
            font-weight: bold;
        }

        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            animation: pulse 2s infinite;
            position: relative;
            z-index: 2;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(52, 152, 219, 0); }
            100% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0); }
        }

        .status-in-transit {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-ready {
            background: #fff3cd;
            color: #856404;
        }

        .status-arrived {
            background: #d4edda;
            color: #155724;
        }

        .additional-info {
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #000000ff;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
            position: relative;
            z-index: 2;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0);
        }

        .shipment-card.expanded .additional-info {
            opacity: 1;
            max-height: 100px;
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

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #8d9b9cff;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #bdc3c7;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .ship-icon {
            animation: sail 3s ease-in-out infinite;
        }

        @keyframes sail {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(2deg); }
            75% { transform: rotate(-2deg); }
        }

        .expand-icon {
            transition: transform 0.3s ease;
            color: black;
            margin-left: 10px;
        }

        .shipment-card.expanded .expand-icon {
            transform: rotate(180deg);
            color: #000000;
        }

        /* Remove all blue marks, borders, and focus indicators */
        .shipment-card:focus,
        .shipment-card:active,
        .shipment-card:focus-visible {
            outline: none !important;
            border: none !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25) !important;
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

        /* Remove any residual border artifacts */
        *:focus {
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
            <a href="javascript:history.back()" class="btn">
                <i class="fas fa-arrow-left"></i>
                Back
            </a>
    </header>

    <!-- Main Container -->
    <div class="container">
        <div class="admin-card">
            <div class="admin-header">
                <h2>Shipment Tracking Dashboard</h2>
                <p>Monitor all active shipments in real-time</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($shipments); ?></div>
                    <div class="stat-label">Active Shipments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $in_transit = array_filter($shipments, function($s) { 
                            return $s['progress'] > 0 && $s['progress'] < 100; 
                        });
                        echo count($in_transit);
                        ?>
                    </div>
                    <div class="stat-label">In Transit</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php 
                        $completed = array_filter($shipments, function($s) { 
                            return $s['progress'] >= 100; 
                        });
                        echo count($completed);
                        ?>
                    </div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>

            <div class="shipments-grid">
                <?php if (count($shipments) > 0): ?>
                    <?php foreach ($shipments as $shipment): ?>
                        <div class="shipment-card" onclick="toggleShipmentDetails(this)">
                            <div class="shipment-header">
                                <div class="booking-id">
                                    <?php echo $shipment['booking_id']; ?>
                                    <i class="fas fa-chevron-down expand-icon"></i>
                                </div>
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $shipment['status_text'])); ?>">
                                    <?php echo $shipment['status_text']; ?>
                                </span>
                            </div>
                            
                            <div class="ship-name">
                                <i class="fas fa-ship ship-icon"></i> <?php echo $shipment['ship_name']; ?>
                            </div>

                            <!-- PROGRESS SECTION - ALWAYS VISIBLE -->
                            <div class="progress-section">
                                <div class="progress-header">
                                    <span class="progress-label">Journey Progress</span>
                                    <span class="progress-percentage"><?php echo $shipment['progress']; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $shipment['progress']; ?>%"></div>
                                </div>
                            </div>

                            <!-- HIDDEN CONTENT - only shows when expanded -->
                            <div class="route-info">
                                <div class="port">
                                    <div class="port-code"><?php echo $shipment['from_port']; ?></div>
                                    <div class="port-name"><?php echo $shipment['from_port_name']; ?></div>
                                </div>
                                <div class="route-arrow">
                                    <i class="fas fa-long-arrow-alt-right"></i>
                                </div>
                                <div class="port">
                                    <div class="port-code"><?php echo $shipment['to_port']; ?></div>
                                    <div class="port-name"><?php echo $shipment['to_port_name']; ?></div>
                                </div>
                            </div>

                            <div class="date-info">
                                <div class="date-card">
                                    <div class="date-label">Departure Date</div>
                                    <div class="date-value"><?php echo $shipment['departure_date']; ?></div>
                                </div>
                                <div class="date-card">
                                    <div class="date-label">Arrival Date</div>
                                    <div class="date-value"><?php echo $shipment['arrival_date']; ?></div>
                                </div>
                            </div>

                            <div class="additional-info">
                                <i class="fas fa-clock"></i> 
                                <?php echo $shipment['days_remaining']; ?> days remaining • 
                                <?php echo $shipment['container_type']; ?> • 
                                <?php echo $shipment['goods_type']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-ship"></i>
                        <h3>No Active Shipments</h3>
                        <p>There are currently no confirmed shipments to track.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>

    <script>
        function toggleShipmentDetails(card) {
            // Toggle the expanded class on the clicked card
            card.classList.toggle('expanded');
        }

        // Auto-refresh progress every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);

        // Prevent any focus outlines
        document.addEventListener('focusin', function(e) {
            if (e.target.matches('.shipment-card')) {
                e.target.style.outline = 'none';
            }
        });
    </script>
</body>
</html>
<?php
require_once 'config.php';

$tracking_data = null;
$error = null;

// Predefined port coordinates for major ports
$port_coordinates = [
    'KAR' => [12.8855, 74.8388], // Singapore
    'DUB' => [25.2048, 55.2708], // Los Angeles
    'CIN' => [31.2304, 121.4737], // New York
    'AFR' => [31.7917, -7.0926], // London
    'SLK' => [25.2677, 55.2929], // Dubai
    'HKG' => [22.3193, 114.1694], // Hong Kong
    'TYO' => [35.6762, 139.6503], // Tokyo
    'SYD' => [-33.8688, 151.2093], // Sydney
    'TNC' => [13.0827, 80.2707], // Johannesburg
    'MUM' => [19.0760, 72.8777],
    'RUS' => [8.23518,                 ]

];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = $conn->real_escape_string($_POST['booking_id']);
    
    $sql = "SELECT s.*, sh.ship_name, p1.port_name as from_port_name, p2.port_name as to_port_name,
                   p1.country as from_country, p2.country as to_country,
                   p1.port_code as from_code, p2.port_code as to_code
            FROM schedule s 
            JOIN ships sh ON s.ship_id = sh.ship_id 
            JOIN ports p1 ON s.from_port = p1.port_code 
            JOIN ports p2 ON s.to_port = p2.port_code 
            WHERE s.booking_id = '$booking_id'";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $tracking_data = $result->fetch_assoc();
        
        // Calculate progress - FIXED VERSION
        $today = new DateTime();
        $departure = new DateTime($tracking_data['departure_date']);
        $arrival = new DateTime($tracking_data['arrival_date']);
        
        // Calculate total journey time in seconds
        $total_seconds = $arrival->getTimestamp() - $departure->getTimestamp();
        
        // Calculate elapsed time in seconds
        $elapsed_seconds = $today->getTimestamp() - $departure->getTimestamp();
        
        // Calculate progress percentage
        if ($total_seconds > 0) {
            $progress = ($elapsed_seconds / $total_seconds) * 100;
        } else {
            $progress = 0;
        }
        
        // Ensure progress is between 0 and 100
        $progress = min(100, max(0, $progress));
        
        // Calculate remaining days
        $days_remaining = 0;
        if ($progress < 100) {
            $remaining_seconds = $total_seconds - $elapsed_seconds;
            $days_remaining = max(0, ceil($remaining_seconds / (24 * 60 * 60)));
        }
        
        $tracking_data['progress'] = round($progress, 1);
        $tracking_data['days_remaining'] = $days_remaining;
        $tracking_data['current_location'] = calculate_current_location($progress, $tracking_data['from_port_name'], $tracking_data['to_port_name']);
        
        // Get coordinates for ports
        $from_code = $tracking_data['from_code'];
        $to_code = $tracking_data['to_code'];
        
        $tracking_data['from_coords'] = $port_coordinates[$from_code] ?? [1.3521, 103.8198]; // Default to Singapore
        $tracking_data['to_coords'] = $port_coordinates[$to_code] ?? [34.0522, -118.2437]; // Default to LA
        
        // Calculate current position based on progress (great circle navigation)
        $tracking_data['current_coords'] = calculate_current_position(
            $tracking_data['from_coords'],
            $tracking_data['to_coords'],
            $progress / 100
        );
    } else {
        $error = "Booking ID not found!";
    }
}

function calculate_current_location($progress, $from_port, $to_port) {
    if ($progress <= 5) return $from_port . " Port (Departing)";
    if ($progress <= 15) return "Coastal Waters near " . $from_port;
    if ($progress <= 30) return "Open Sea - Route Segment A";
    if ($progress <= 50) return "Mid-Ocean Crossing";
    if ($progress <= 70) return "Open Sea - Route Segment B";
    if ($progress <= 85) return "Approaching " . $to_port . " Waters";
    if ($progress <= 95) return $to_port . " Coastal Area";
    return $to_port . " Port (Arriving)";
}

function calculate_current_position($from, $to, $progress) {
    // Great circle interpolation
    $from_lat = deg2rad($from[0]);
    $from_lng = deg2rad($from[1]);
    $to_lat = deg2rad($to[0]);
    $to_lng = deg2rad($to[1]);
    
    // Calculate great circle distance
    $delta_lng = $to_lng - $from_lng;
    $delta_lat = $to_lat - $from_lat;
    
    $a = sin($delta_lat/2) * sin($delta_lat/2) + 
         cos($from_lat) * cos($to_lat) * 
         sin($delta_lng/2) * sin($delta_lng/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    // Interpolate along the great circle
    $A = sin((1-$progress)*$c) / sin($c);
    $B = sin($progress*$c) / sin($c);
    
    $x = $A * cos($from_lat) * cos($from_lng) + $B * cos($to_lat) * cos($to_lng);
    $y = $A * cos($from_lat) * sin($from_lng) + $B * cos($to_lat) * sin($to_lng);
    $z = $A * sin($from_lat) + $B * sin($to_lat);
    
    $current_lat = rad2deg(atan2($z, sqrt($x*$x + $y*$y)));
    $current_lng = rad2deg(atan2($y, $x));
    
    return [$current_lat, $current_lng];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Shipment - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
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
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .tracking-card {
            background: rgba(0, 0, 0, 0);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0);
            width: 103%;
            max-width: 1300px;
            text-align: center;
            margin-top:20px;
        }

        .search-box {
            margin-bottom: 2rem;
        }

        .search-box h2 {
            color: #000000ff;
            margin-bottom: 1rem;
            font-size: 2rem;
        }

        .search-box p {
            color: #000000ff;
            margin-bottom: 2rem;
        }

        .search-form {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .search-input {
            padding: 1rem 1.5rem;
            border: 2px solid #000000ff;
            border-radius: 15px;
            font-size: 1rem;
            width: 300px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #000000ff;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .track-btn {
            background: #000000ff;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 15px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .track-btn:hover {
            background: #000000ff;
            transform: translateY(-2px);
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            border-left: 4px solid #c33;
        }

        .tracking-result {
            margin-top: 2rem;
            text-align: left;
        }

        .map-container {
            position: relative;
            margin: 2rem 0;
        }

        #map {
            height: 400px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.34);
            z-index: 1;
        }

        .map-overlay {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 1000;
            text-align: left;
        }

        .map-overlay h4 {
            color: #000000ff;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .map-overlay p {
            color: #000000ff;
            font-size: 0.8rem;
            margin: 0.2rem 0;
        }

        /* FIXED Journey Animation Styles */
        .journey-animation {
            position: relative;
            height: 120px;
            background: linear-gradient(90deg, #ffffffff, #f0f8ff);
            border-radius: 15px;
            margin: 2rem 0;
            overflow: hidden;
        }

        .port-markers {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 100%;
            display: flex;
            justify-content: space-between;
            padding: 0 2rem;
            z-index: 2;
        }

        .port-marker {
            background: #5f5f5fff;
            color: white;
            padding: 0.8rem 1.2rem;
            border-radius: 10px;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .journey-path-container {
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            transform: translateY(-50%);
            width: calc(100% - 260px); /* Account for port markers */
            margin: 0 auto;
            height: 5px;
            background: #bdc3c7;
            border-radius: 5px;
            overflow: hidden;
        }

        .journey-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, #000000ff, #000000ff);
            border-radius: 5px;
            transition: width 1s ease;
            width: 0%;
        }

        .moving-ship {
            position: absolute;
            top: 50%;
            left: 130px;
            transform: translate(-50%, -50%);
            font-size: 1.5rem;
            color: #000000ff;
            z-index: 3;
            transition: left 1s ease;
        }

        .progress-container {
            margin: 2rem 0;
        }

        .progress-bar {
            width: 100%;
            height: 20px;
            background: #d0d0d0ff;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #151515ff, #6f6f6fff);
            width: 0%;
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
            background-image: linear-gradient(
                -45deg,
                rgba(255,255,255,0.2) 25%,
                transparent 25%,
                transparent 50%,
                rgba(255,255,255,0.2) 50%,
                rgba(255,255,255,0.2) 75%,
                transparent 75%,
                transparent
            );
            background-size: 50px 50px;
            animation: move 2s linear infinite;
        }

        @keyframes move {
            0% { background-position: 0 0; }
            100% { background-position: 50px 50px; }
        }

        .progress-text {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            color: #000000ff;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .status-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: left;
            border-left: 4px solid #000000ff;
        }

        .status-card h4 {
            color: #000000ff;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .status-card p {
            color: #000000ff;
            font-size: 1.1rem;
            font-weight: bold;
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

        @keyframes float {
            0%, 100% { transform: translate(-50%, -60%) rotate(0deg); }
            33% { transform: translate(-50%, -50%) rotate(2deg); }
            66% { transform: translate(-50%, -40%) rotate(-2deg); }
        }

        .moving-ship {
            animation: float 3s ease-in-out infinite;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.1); }
            100% { transform: translate(-50%, -50%) scale(1); }
        }

        .ship-marker {
            background: none !important;
            border: none !important;
        }

        .route-info {
            background: linear-gradient(135deg, #4f4f4fff, #4f4f4fff);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin: 1rem 0;
            text-align: center;
        }

        .coordinates {
            font-family: monospace;
            background: rgba(255,255,255,0.1);
            padding: 0.5rem;
            border-radius: 5px;
            margin-top: 0.5rem;
            font-size: 0.9rem;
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
        </div>
    </header>

    <!-- Main Container -->
    <div class="container">
        <div class="tracking-card">
            <div class="search-box">
                <h2>TRACK YOUR SHIP</h2>
                <p>Enter your booking ID to track your shipment in real-time</p>
                <form class="search-form" method="POST">
                    <input type="text" class="search-input" name="booking_id" placeholder="Enter Booking ID (e.g., BK001)" required value="<?php echo isset($_POST['booking_id']) ? htmlspecialchars($_POST['booking_id']) : ''; ?>">
                    <button type="submit" class="track-btn">
                        <i class="fas fa-search"></i> Track Shipment
                    </button>
                </form>
            </div>

            <?php if (isset($error) && $error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($tracking_data) && $tracking_data): ?>
            <div class="tracking-result">
                <h3 style="color: #000000ff; margin-bottom: 1rem; text-align: center;">
                    <i class="fas fa-ship"></i> Tracking: <?php echo $tracking_data['booking_id']; ?>
                </h3>
                
                <!-- Route Information -->
                <div class="route-info">
                    <h4 style="margin-bottom: 0.5rem;">Route: <?php echo $tracking_data['from_port_name']; ?> to <?php echo $tracking_data['to_port_name']; ?></h4>
                </div>

                <!-- FIXED Journey Animation -->
                <div class="journey-animation">
                    <div class="port-markers">
                        <div class="port-marker">
                            <i class="fas fa-anchor"></i> <?php echo $tracking_data['from_port']; ?>
                        </div>
                        <div class="port-marker">
                            <i class="fas fa-flag-checkered"></i> <?php echo $tracking_data['to_port']; ?>
                        </div>
                    </div>
                    <div class="journey-path-container">
                        <div class="journey-progress" style="width: <?php echo $tracking_data['progress']; ?>%"></div>
                    </div>
                    <div class="moving-ship" style="left: calc(130px + (820px * <?php echo $tracking_data['progress']; ?> / 100));">
                        <i class="fas fa-ship pulse"></i>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="progress-container">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $tracking_data['progress']; ?>%"></div>
                    </div>
                    <div class="progress-text">
                        <span><i class="fas fa-plane-departure"></i> Departure: <?php echo $tracking_data['departure_date']; ?></span>
                        <span><i class="fas fa-sync-alt"></i> <?php echo $tracking_data['progress']; ?>% Complete</span>
                        <span><i class="fas fa-plane-arrival"></i> Arrival: <?php echo $tracking_data['arrival_date']; ?></span>
                    </div>
                </div>

                <!-- Map Container -->
                <div class="map-container">
                    <div id="map"></div>
                    <div class="map-overlay">
                        <h4>Current Position</h4>
                        <p><strong>Lat:</strong> <span id="current-lat"><?php echo number_format($tracking_data['current_coords'][0], 4); ?></span></p>
                        <p><strong>Lng:</strong> <span id="current-lng"><?php echo number_format($tracking_data['current_coords'][1], 4); ?></span></p>
                        <p><strong>Progress:</strong> <?php echo $tracking_data['progress']; ?>%</p>
                    </div>
                </div>

                <!-- Status Grid -->
                <div class="status-grid">
                    <div class="status-card">
                        <h4><i class="fas fa-ship"></i> Ship Name</h4>
                        <p><?php echo $tracking_data['ship_name']; ?></p>
                    </div>
                    <div class="status-card">
                        <h4><i class="fas fa-compass"></i> Current Location</h4>
                        <p><?php echo $tracking_data['current_location']; ?></p>
                    </div>
                    <div class="status-card">
                        <h4><i class="fas fa-box"></i> Container Type</h4>
                        <p><?php echo ucfirst($tracking_data['container_type']); ?></p>
                    </div>
                    <div class="status-card">
                        <h4><i class="fas fa-cube"></i> Goods Type</h4>
                        <p><?php echo $tracking_data['goods_type']; ?></p>
                    </div>
                    <div class="status-card">
                        <h4><i class="fas fa-clock"></i> Days Remaining</h4>
                        <p><?php echo $tracking_data['days_remaining']; ?> days</p>
                    </div>
                </div>

                <div style="margin-top: 2rem; padding: 1.5rem; background: #e8f4fd; border-radius: 15px; text-align: center;">
                    <p><strong>Route Details:</strong> <?php echo $tracking_data['from_port_name']; ?> (<?php echo $tracking_data['from_code']; ?>) 
                    → <?php echo $tracking_data['to_port_name']; ?> (<?php echo $tracking_data['to_code']; ?>)</p>
                    <p><strong>Security Level:</strong> <?php echo ucfirst($tracking_data['security_level']); ?> | 
                       <strong>Safety Level:</strong> <?php echo ucfirst($tracking_data['safety_level']); ?></p>
                    <div class="coordinates">
                        Current Coordinates: <?php echo number_format($tracking_data['current_coords'][0], 4); ?>° N, 
                        <?php echo number_format($tracking_data['current_coords'][1], 4); ?>° E
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        <?php if (isset($tracking_data) && $tracking_data): ?>
        // Initialize map
        var map = L.map('map').setView([<?php echo $tracking_data['current_coords'][0]; ?>, <?php echo $tracking_data['current_coords'][1]; ?>], 3);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Coordinates
        var fromCoord = [<?php echo $tracking_data['from_coords'][0]; ?>, <?php echo $tracking_data['from_coords'][1]; ?>];
        var toCoord = [<?php echo $tracking_data['to_coords'][0]; ?>, <?php echo $tracking_data['to_coords'][1]; ?>];
        var currentCoord = [<?php echo $tracking_data['current_coords'][0]; ?>, <?php echo $tracking_data['current_coords'][1]; ?>];
        var progress = <?php echo $tracking_data['progress']; ?> / 100;

        // Custom icons
        var startIcon = L.divIcon({
            html: '<div style="background: #26c066ff; color: white; padding: 8px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3);"><i class="fas fa-anchor"></i></div>',
            iconSize: [10, 10],
            className: 'ship-marker'
        });

        var endIcon = L.divIcon({
            html: '<div style="background: #e74c3c; color: white; padding: 8px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 10px rgba(0,0,0,0.3);"><i class="fas fa-flag-checkered"></i></div>',
            iconSize: [10, 10],
            className: 'ship-marker'
        });

        var shipIcon = L.divIcon({
            html: '<div style="background: #1d94b2ff; color: white; padding: 10px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 15px rgba(255,107,107,0.5); animation: pulse 2s infinite;"><i class="fas fa-ship"></i></div>',
            iconSize: [15, 15],
            className: 'ship-marker'
        });

        // Add markers
        L.marker(fromCoord, {icon: startIcon}).addTo(map)
            .bindPopup("<strong>Departure Port</strong><br><?php echo $tracking_data['from_port_name']; ?>")
            .openPopup();
            
        L.marker(toCoord, {icon: endIcon}).addTo(map)
            .bindPopup("<strong>Destination Port</strong><br><?php echo $tracking_data['to_port_name']; ?>");
            
        // Add moving ship marker
        var shipMarker = L.marker(currentCoord, {icon: shipIcon}).addTo(map)
            .bindPopup("<strong>Current Position</strong><br><?php echo $tracking_data['current_location']; ?><br>Progress: <?php echo $tracking_data['progress']; ?>%")
            .openPopup();

        // Create great circle route (simplified with multiple points)
        var routePoints = [];
        var steps = 20;
        
        for (var i = 0; i <= steps; i++) {
            var t = i / steps;
            var lat = fromCoord[0] + (toCoord[0] - fromCoord[0]) * t;
            var lng = fromCoord[1] + (toCoord[1] - fromCoord[1]) * t;
            
            // Add some curvature to simulate great circle route
            if (i > 0 && i < steps) {
                var midProgress = (fromCoord[0] + toCoord[0]) / 2;
                var curve = Math.sin(Math.PI * t) * 10; // Curve amplitude
                lat += curve * 0;
            }
            
            routePoints.push([lat, lng]);
        }

        // Add completed route (green)
        var completedPoints = routePoints.slice(0, Math.floor(routePoints.length * progress) + 1);
        L.polyline(completedPoints, {
            color: '#27ae60',
            weight: 4,
            opacity: 0.8,
            lineCap: 'round'
        }).addTo(map);

        // Add remaining route (gray)
        var remainingPoints = routePoints.slice(Math.floor(routePoints.length * progress));
        L.polyline(remainingPoints, {
            color: '#4a4a4aff',
            weight: 4,
            opacity: 0.5,
            dashArray: '5, 10',
            lineCap: 'round'
        }).addTo(map);

        // Add waypoints along the route
        routePoints.forEach(function(point, index) {
            if (index % 5 === 0 && index > 0 && index < routePoints.length - 1) {
                L.circleMarker(point, {
                    radius: 3,
                    color: '#3498db01',
                    fillColor: '#3498db01',
                    fillOpacity: 0.7
                }).addTo(map);
            }
        });

        // Fit map to show entire route with padding
        var bounds = L.latLngBounds([fromCoord, toCoord]);
        map.fitBounds(bounds, { padding: [50, 50] });

        // Add scale control
        L.control.scale({imperial: false}).addTo(map);

        // Simulate ship movement (for demo purposes)
        function updateShipPosition() {
            var currentProgress = progress;
            var currentIndex = Math.floor(routePoints.length * currentProgress);
            
            if (currentIndex < routePoints.length) {
                var newPos = routePoints[currentIndex];
                shipMarker.setLatLng(newPos);
                
                // Update coordinates display
                document.getElementById('current-lat').textContent = newPos[0].toFixed(4);
                document.getElementById('current-lng').textContent = newPos[1].toFixed(4);
            }
        }

        // Update position every 5 seconds (simulation)
        setInterval(updateShipPosition, 5000);

        <?php endif; ?>
    </script>
</body>
</html>
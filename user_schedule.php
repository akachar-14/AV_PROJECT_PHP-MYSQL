<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$available_ships = [];
$search_performed = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['search'])) {
    $from_port = isset($_POST['from_port']) ? trim($_POST['from_port']) : '';
    $to_port = isset($_POST['to_port']) ? trim($_POST['to_port']) : '';
    
    $search_performed = true;
    
    // Get all available ships for the route with their schedules
    $stmt = $conn->prepare("
        SELECT 
            r.*, 
            s.ship_name, 
            s.ship_type, 
            s.capacity,
            fp.port_name as from_port_name,
            tp.port_name as to_port_name,
            ss.departure_date,
            ss.arrival_date,
            ss.available_capacity
        FROM routes r 
        JOIN ships s ON r.ship_id = s.ship_id 
        JOIN ports fp ON r.from_port = fp.port_code
        JOIN ports tp ON r.to_port = tp.port_code
        LEFT JOIN ship_schedules ss ON s.ship_id = ss.ship_id
        WHERE r.from_port = ? 
        AND r.to_port = ? 
        ORDER BY ss.departure_date ASC
    ");
    $stmt->bind_param("ss", $from_port, $to_port);
    $stmt->execute();
    $available_ships = $stmt->get_result();
}

// Get ports for dropdown
$ports_result = $conn->query("SELECT * FROM ports ORDER BY port_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Ships - AVDB</title>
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
            background:url('https://4kwallpapers.com/images/wallpapers/network-connections-earth-lights-blue-horizon-3840x1080-2463.jpg');
            background-size: cover; 
            color:black;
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
        
        /* PREMIUM SEARCH SECTION STYLES */
        .search-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);
            border-radius: 20px;
            padding: 2.5rem;
           
            margin-bottom: 2rem;
            border: 2px solid #e9ecef;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .search-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 119, 255, 0.05), transparent);
            transition: left 0.6s ease;
        }

        .search-card:hover::before {
            left: 100%;
        }

        .search-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            width: 100%;
            max-width: 800px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            color: #000000;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }

        .form-group:focus-within label {
            color: #000000ff;
            transform: translateX(5px);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #000000ff;
            border-radius: 12px;
            font-size: 1rem;
            background: #ffffff;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
        }

        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position:right 1rem center;
            background-size: 1em;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #000000ff;
            box-shadow: 0 0 0 2px rgba(0, 0, 0, 0.53);
            background: #ffffff;
            transform: translateY(-2px);
        }

        .form-group::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, #000000ff, #161616ff);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .form-group:focus-within::after {
            width: 100%;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 3rem;
            align-items: end;
            position: relative;
        }

        .route-connector {
            position: absolute;
            width:100px;
            top: 50%;
            left: 25%;
            right: 25%;
            height: 3px;
            background: linear-gradient(90deg, #000000ff, #141414ff, #000000ff);
            transform: translateY(-50%);
            z-index: 1;
            opacity: 0.9;
            border-radius: 3px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .route-connector::before {
            content: '➤';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);
            padding: 0.4rem 0.8rem;
            color: #000000ff;
            font-size: 1rem;
            border-radius: 50%;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
            border: 2px solid #000000ff;
            z-index: 2;
        }

        /* Ensure form groups are above the connector */
        .form-group {
            position: relative;
            z-index: 2;
        }
        
        .search-btn {
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #000000ff 0%, #181818ff 100%);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 1rem;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            height: fit-content;
        }

        .search-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .search-btn:hover::before {
            left: 100%;
        }
        
        .search-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
        }

        .search-btn:active {
            transform: translateY(-1px);
        }

        .port-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
        }

        .port-option i {
            color: #000000ff;
            width: 20px;
        }

        /* Floating animation for form groups */
        @keyframes floatIn {
            0% {
                opacity: 0;
                transform: translateY(20px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-group {
            animation: floatIn 0.6s ease forwards;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .form-group:nth-child(3) { animation-delay: 0.3s; }

        /* Pulse animation for search button */
        @keyframes pulseGlow {
            0%, 100% {
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            }
            50% {
                box-shadow: 0 5px 20px rgba(0, 0, 0, 0.6);
            }
        }

        .search-btn {
            animation: pulseGlow 2s ease-in-out infinite;
        }
        
        .ship-card {
            border: 2px solid #e9ecef;
            box-shadow :  0 10px 15px rgba(0, 0, 0, 0.57);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            background: #ffffffff; 
            background-size: cover;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .ship-card.expanded {
            background:white; 
        }
        
        .ship-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #000000ff;
        }
        
        .ship-info h3 {
            color: #000000ff;
            margin-bottom: 0.5rem;
        }
        
        .ship-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease;
        }
        
        .ship-card.expanded .ship-details {
            max-height: 500px;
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
        
        .capacity-info {
            color: #28a745;
            font-weight: bold;
        }
        
        .date-info {
            background: #00000001;
            border-radius: 6px;
            padding: 0.75rem;
            margin: 0.5rem 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease;
        }
        
        .ship-card.expanded .date-info {
            max-height: 100px;
        }
        
        .date-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.25rem;
        }
        
        .date-label {
            font-weight: bold;
            color: #007890ff;
        }
        
        .date-value {
            font-weight: bold;
            color: #007890ff;
        }
        
        .book-btn {
            background: #000000ff;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            float: right;
            max-height: 50px;
            overflow: hidden;
            transition: max-height 0.5s ease;
        }
        
        .ship-card.expanded .book-btn {
            max-height: 50PX;
            margin-top: 1rem;
        }
        
        .book-btn:disabled {
            background: #000000ff;
            cursor: not-allowed;
        }
        
        .no-ships {
            text-align: center;
            padding: 2rem;
            color: #000000ff;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .route-info {
            background: #e7f3ff;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #000000ff;
        }
        
        .no-schedule {
            color: #ff6b6b;
            font-style: italic;
            background: #fff5f5;
            padding: 0.5rem;
            border-radius: 5px;
            text-align: center;
            margin: 0.5rem 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease;
        }
        
        .ship-card.expanded .no-schedule {
            max-height: 100px;
        }
        
        .expand-icon {
            transition: transform 0.3s ease;
        }
        
        .ship-card.expanded .expand-icon {
            transform: rotate(180deg);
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

        /* Responsive design */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .route-connector {
                display: none;
            }
            
            .search-card {
                padding: 1.5rem;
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
        </div>
    </header>
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-calendar-alt" style="color:white;"></i>
            <h2>SCHEDULE SHIPS</h2>
        </section>
        
        <section class="card-content">
            <article class="search-card">
                <form method="POST" action="" id="searchForm">
                    <div class="form-row">
                                               
                        <!-- From Port -->
                        <div class="form-group">
                            <label><i class="fas fa-anchor"></i> FROM PORT</label>
                            <select name="from_port" required id="fromPort">
                                <option value="">Select Departure Port</option>
                                <?php while($port = $ports_result->fetch_assoc()): ?>
                                    <option value="<?php echo $port['port_code']; ?>" <?php echo isset($_POST['from_port']) && $_POST['from_port'] == $port['port_code'] ? 'selected' : ''; ?>>
                                        <?php echo $port['port_name'] . ' (' . $port['port_code'] . ')'; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <!-- To Port -->
                        <div class="form-group">
                            <label><i class="fas fa-map-marker-alt"></i> TO PORT</label>
                            <select name="to_port" required id="toPort">
                                <option value="">Select Arrival Port</option>
                                <?php 
                                $ports_result->data_seek(0);
                                while($port = $ports_result->fetch_assoc()): ?>
                                    <option value="<?php echo $port['port_code']; ?>" <?php echo isset($_POST['to_port']) && $_POST['to_port'] == $port['port_code'] ? 'selected' : ''; ?>>
                                        <?php echo $port['port_name'] . ' (' . $port['port_code'] . ')'; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <!-- Empty space for visual balance -->
                        <div></div>
                        
                        <!-- Search Button -->
                        <div class="form-group">
                            <button type="submit" name="search" class="search-btn" id="searchButton">
                                <i class="fas fa-search"></i>
                                Search Ships
                            </button>
                        </div>
                    </div>
                </form>
            </article>
            
            <?php if ($search_performed): ?>
                <?php 
                // Get route info for display
                $from_port_name = '';
                $to_port_name = '';
                if (isset($_POST['from_port']) && isset($_POST['to_port'])) {
                    $port_stmt = $conn->prepare("SELECT port_name FROM ports WHERE port_code = ?");
                    $port_stmt->bind_param("s", $_POST['from_port']);
                    $port_stmt->execute();
                    $from_result = $port_stmt->get_result();
                    if ($from_result->num_rows > 0) {
                        $from_port_name = $from_result->fetch_assoc()['port_name'];
                    }
                    
                    $port_stmt->bind_param("s", $_POST['to_port']);
                    $port_stmt->execute();
                    $to_result = $port_stmt->get_result();
                    if ($to_result->num_rows > 0) {
                        $to_port_name = $to_result->fetch_assoc()['port_name'];
                    }
                }
                ?>
                
                <div class="route-info">
                    <h3 style="margin: 0; color: #000000ff;">
                        Available Ships for: 
                        <strong><?php echo htmlspecialchars($from_port_name); ?></strong> 
                        to 
                        <strong><?php echo htmlspecialchars($to_port_name); ?></strong>
                    </h3>
                </div>
                
                <?php if ($available_ships->num_rows > 0): ?>
                    <?php 
                    $ship_count = 0;
                    while($ship = $available_ships->fetch_assoc()): 
                        $ship_count++;
                    ?>
                        <article class="ship-card" onclick="toggleShipDetails(this)">
                            <div class="ship-header">
                                <div class="ship-info">
                                    <h3>
                                        <i class="fas fa-ship"></i> <?php echo htmlspecialchars($ship['ship_name']); ?>
                                        <i class="fas fa-chevron-down expand-icon" style="margin-left: 10px; font-size: 0.8em;"></i>
                                    </h3>
                                    <p>Ship ID: <?php echo htmlspecialchars($ship['ship_id']); ?> | Type: <?php echo htmlspecialchars($ship['ship_type']); ?></p>
                                </div>
                                <div class="capacity-info">
                                <?php echo $ship['capacity']; ?> TEUs Capacity
                                    <?php if ($ship['available_capacity']): ?>
                                            <br><small>(<?php echo $ship['available_capacity']; ?> Available)</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Date Information -->
                            <?php if ($ship['departure_date'] && $ship['arrival_date']): ?>
                                <div class="date-info">
                                    <div class="date-row">
                                        <span class="date-label">Departure Date:</span>
                                        <span class="date-value"><?php echo date('F j, Y', strtotime($ship['departure_date'])); ?></span>
                                    </div>
                                    <div class="date-row">
                                        <span class="date-label">Arrival Date:</span>
                                        <span class="date-value"><?php echo date('F j, Y', strtotime($ship['arrival_date'])); ?></span>
                                    </div>
                                    <div class="date-row">
                                        <span class="date-label">Journey Duration:</span>
                                        <span class="date-value">
                                            <?php 
                                            $departure = new DateTime($ship['departure_date']);
                                            $arrival = new DateTime($ship['arrival_date']);
                                            $interval = $departure->diff($arrival);
                                            echo $interval->format('%a days');
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="no-schedule">
                                    <i class="fas fa-clock"></i>
                                    No specific schedule set. Contact for availability.
                                </div>
                            <?php endif; ?>
                            
                            <div class="ship-details">
                                <div class="detail-group">
                                    <label>Route:</label>
                                    <span><?php echo htmlspecialchars($ship['from_port_name']); ?> to <?php echo htmlspecialchars($ship['to_port_name']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Base Price:</label>
                                    <span style="font-size: 1.1rem; font-weight: bold; color: #2e7d32;">
                                        ₹<?php echo number_format($ship['base_price'], 2); ?>
                                    </span>
                                </div>
                                <div class="detail-group">
                                    <label>Total Capacity:</label>
                                    <span><?php echo $ship['capacity']; ?> TEUs</span>
                                </div>
                                <div class="detail-group">
                                    <label>Ship Type:</label>
                                    <span><?php echo htmlspecialchars($ship['ship_type']); ?></span>
                                </div>
                                <div class="detail-group">
                                    <label>Estimated Duration:</label>
                                    <span><?php echo $ship['duration_days']; ?> days</span>
                                </div>
                            </div>
                            
                            <form method="POST" action="user_shedulingship.php" style="display: inline;">
                                <input type="hidden" name="ship_id" value="<?php echo $ship['ship_id']; ?>">
                                <input type="hidden" name="from_port" value="<?php echo $ship['from_port']; ?>">
                                <input type="hidden" name="to_port" value="<?php echo $ship['to_port']; ?>">
                                <input type="hidden" name="base_price" value="<?php echo $ship['base_price']; ?>">
                                <input type="hidden" name="duration_days" value="<?php echo $ship['duration_days']; ?>">
                                <?php if ($ship['departure_date']): ?>
                                    <input type="hidden" name="departure_date" value="<?php echo $ship['departure_date']; ?>">
                                    <input type="hidden" name="arrival_date" value="<?php echo $ship['arrival_date']; ?>">
                                <?php endif; ?>
                                <button type="submit" class="book-btn" <?php echo !$ship['departure_date'] ? 'disabled' : ''; ?>>
                                    <i class="fas fa-book"></i>
                                    <?php echo $ship['departure_date'] ? 'BOOK' : 'No Schedule'; ?>
                                </button>
                            </form>
                            <div style="clear: both;"></div>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-ships">
                        <i class="fas fa-ship" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                        <p>No ships available for the selected route.</p>
                        <p style="font-size: 0.9rem; color: #888; margin-top: 0.5rem;">
                            Please try selecting a different route or check back later for new routes.
                        </p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>
    
    <script>
        function toggleShipDetails(card) {
            card.classList.toggle('expanded');
        }

        // Enhanced animations for the search section
        document.addEventListener('DOMContentLoaded', function() {
            const fromPort = document.getElementById('fromPort');
            const toPort = document.getElementById('toPort');
            const searchButton = document.getElementById('searchButton');
            const searchCard = document.querySelector('.search-card');

            // Add focus effects
            [fromPort, toPort].forEach(select => {
                select.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });

                select.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });

                select.addEventListener('change', function() {
                    if (fromPort.value && toPort.value) {
                        searchButton.style.background = 'linear-gradient(135deg, #000000ff 0%, #1a1a1aff 100%)';
                    }
                });
            });

            // Form submission animation
            document.getElementById('searchForm').addEventListener('submit', function(e) {
                searchButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
                searchButton.style.background = 'linear-gradient(135deg, #666 0%, #999 100%)';
            });

            // Hover effects for search card
            searchCard.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });

            searchCard.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });

            // Add ripple effect to search button
            searchButton.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;

                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.6);
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                `;

                this.appendChild(ripple);

                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });

            // Add CSS for ripple animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>
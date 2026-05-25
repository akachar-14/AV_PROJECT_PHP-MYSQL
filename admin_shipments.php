<?php
include 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = $error = '';

// Handle port addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_port'])) {
    $port_code = isset($_POST['port_code']) ? strtoupper(trim($_POST['port_code'])) : '';
    $port_name = isset($_POST['port_name']) ? trim($_POST['port_name']) : '';
    $country = isset($_POST['country']) ? trim($_POST['country']) : '';
    
    if (empty($port_code) || empty($port_name) || empty($country)) {
        $error = "Please fill in all port details!";
    } else {
        // Check if port code already exists
        $check_port = $conn->prepare("SELECT * FROM ports WHERE port_code = ?");
        $check_port->bind_param("s", $port_code);
        $check_port->execute();
        
        if ($check_port->get_result()->num_rows > 0) {
            $error = "Port code already exists!";
        } else {
            // Add port
            $stmt_port = $conn->prepare("INSERT INTO ports (port_code, port_name, country) VALUES (?, ?, ?)");
            $stmt_port->bind_param("sss", $port_code, $port_name, $country);
            
            if ($stmt_port->execute()) {
                $success = "Port added successfully!";
            } else {
                $error = "Error adding port: " . $conn->error;
            }
        }
    }
}

// Handle ship and route addition WITH SCHEDULE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_ship_route'])) {
    $ship_id = isset($_POST['ship_id']) ? trim($_POST['ship_id']) : '';
    $ship_name = isset($_POST['ship_name']) ? trim($_POST['ship_name']) : '';
    $ship_type = isset($_POST['ship_type']) ? trim($_POST['ship_type']) : '';
    $capacity = isset($_POST['capacity']) ? intval($_POST['capacity']) : 0;
    $from_port = isset($_POST['from_port']) ? trim($_POST['from_port']) : '';
    $to_port = isset($_POST['to_port']) ? trim($_POST['to_port']) : '';
    $base_price = isset($_POST['base_price']) ? floatval($_POST['base_price']) : 0;
    $duration_days = isset($_POST['duration_days']) ? intval($_POST['duration_days']) : 0;
    $departure_date = isset($_POST['departure_date']) ? trim($_POST['departure_date']) : '';
    
    // Validate ship ID format (4 alpha, 4 digits)
    if (!preg_match('/^[A-Za-z]{4}\d{4}$/', $ship_id)) {
        $error = "Ship ID must be 4 letters followed by 4 digits!";
    } elseif (empty($departure_date)) {
        $error = "Please select departure date!";
    } else {
        // Check if ship already exists
        $check_ship = $conn->prepare("SELECT * FROM ships WHERE ship_id = ?");
        $check_ship->bind_param("s", $ship_id);
        $check_ship->execute();
        
        if ($check_ship->get_result()->num_rows > 0) {
            $error = "Ship ID already exists!";
        } else {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Add ship
                $stmt_ship = $conn->prepare("INSERT INTO ships (ship_id, ship_name, ship_type, capacity) VALUES (?, ?, ?, ?)");
                $stmt_ship->bind_param("sssi", $ship_id, $ship_name, $ship_type, $capacity);
                
                if ($stmt_ship->execute()) {
                    // Add route
                    $stmt_route = $conn->prepare("INSERT INTO routes (from_port, to_port, ship_id, base_price, duration_days) VALUES (?, ?, ?, ?, ?)");
                    $stmt_route->bind_param("sssdi", $from_port, $to_port, $ship_id, $base_price, $duration_days);
                    
                    if ($stmt_route->execute()) {
                        // Calculate arrival date and add schedule
                        $arrival_date = date('Y-m-d', strtotime($departure_date . " + $duration_days days"));
                        
                        // Check if schedule already exists for this ship and date
                        $check_schedule = $conn->prepare("SELECT * FROM ship_schedules WHERE ship_id = ? AND departure_date = ?");
                        $check_schedule->bind_param("ss", $ship_id, $departure_date);
                        $check_schedule->execute();
                        
                        if ($check_schedule->get_result()->num_rows > 0) {
                            throw new Exception("Schedule already exists for this ship on the selected date!");
                        } else {
                            // Add schedule
                            $stmt_schedule = $conn->prepare("INSERT INTO ship_schedules (ship_id, departure_date, arrival_date, available_capacity) VALUES (?, ?, ?, ?)");
                            $stmt_schedule->bind_param("sssi", $ship_id, $departure_date, $arrival_date, $capacity);
                            
                            if ($stmt_schedule->execute()) {
                                $conn->commit();
                                $success = "Ship, route and schedule added successfully!";
                            } else {
                                throw new Exception("Error adding schedule: " . $conn->error);
                            }
                        }
                    } else {
                        throw new Exception("Error adding route: " . $conn->error);
                    }
                } else {
                    throw new Exception("Error adding ship: " . $conn->error);
                }
            } catch (Exception $e) {
                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

// Handle ship removal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_ship'])) {
    $ship_id_to_remove = isset($_POST['ship_id_to_remove']) ? trim($_POST['ship_id_to_remove']) : '';
    
    if (empty($ship_id_to_remove)) {
        $error = "Please select a ship to remove!";
    } else {
        // Check if ship has active bookings
        $check_bookings = $conn->prepare("SELECT * FROM schedule WHERE ship_id = ? AND status IN ('pending', 'confirmed')");
        $check_bookings->bind_param("s", $ship_id_to_remove);
        $check_bookings->execute();
        $bookings_result = $check_bookings->get_result();
        
        if ($bookings_result->num_rows > 0) {
            $error = "Cannot remove ship. There are active or pending bookings for this ship.";
        } else {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Remove schedules
                $stmt_remove_schedules = $conn->prepare("DELETE FROM ship_schedules WHERE ship_id = ?");
                $stmt_remove_schedules->bind_param("s", $ship_id_to_remove);
                $stmt_remove_schedules->execute();
                
                // Remove routes
                $stmt_remove_routes = $conn->prepare("DELETE FROM routes WHERE ship_id = ?");
                $stmt_remove_routes->bind_param("s", $ship_id_to_remove);
                $stmt_remove_routes->execute();
                
                // Remove ship
                $stmt_remove_ship = $conn->prepare("DELETE FROM ships WHERE ship_id = ?");
                $stmt_remove_ship->bind_param("s", $ship_id_to_remove);
                $stmt_remove_ship->execute();
                
                // Commit transaction
                $conn->commit();
                $success = "Ship and all associated data removed successfully!";
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $error = "Error removing ship: " . $e->getMessage();
            }
        }
    }
}

// Get existing ports
$ports_result = $conn->query("SELECT * FROM ports ORDER BY port_name");

// Get existing ships for removal
$ships_result = $conn->query("SELECT * FROM ships ORDER BY ship_name");

// Get existing schedules with ship info
$schedules_result = $conn->query("
    SELECT ss.*, s.ship_name, s.capacity, r.from_port, r.to_port 
    FROM ship_schedules ss 
    JOIN ships s ON ss.ship_id = s.ship_id 
    LEFT JOIN routes r ON s.ship_id = r.ship_id 
    ORDER BY ss.departure_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Shipments - AVDB</title>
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
            background:url('https://wallpaper-house.com/data/out/12/wallpaper2you_514537.jpg');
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
        
        .tab-container {
            margin-bottom: 2rem;
        }
        
        .tabs {
            display: flex;
            background: #000000ff;
            border-radius: 10px;
            padding: 0.5rem;
            margin-bottom: 2rem;
        }
        
        .tab {
            flex: 1;
            padding: 1rem;
            text-align: center;
            background: none;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            color: #ffffffff;
            transition: all 0.3s;
        }
        
        .tab.active {
            background: #ffffffff;
            color: black;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #000000ff;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #bcbcbcff;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            border-left: 4px solid #2f2f2fff;
        }
        
        .form-section h4 {
            color: #000000ff;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .add-btn, .remove-btn {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .add-btn {
            background: #0000007c;
            color: white;
        }
        
        .add-btn:hover {
            background: #000000ff;
        }
        
        .remove-btn {
            background: #c42a3975;
            color: white;
        }
        
        .remove-btn:hover {
            background: #c82333;
        }
        
        .success {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .warning {
            background: #fff3cd;
            color: #b98d0bff;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .ports-list, .schedules-list, .ships-list {
            background: #ffffffff;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .ports-list h3, .schedules-list h3, .ships-list h3 {
            margin-bottom: 1rem;
            color: #000000ff;
        }
        
        .port-item, .schedule-item, .ship-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .port-item:last-child, .schedule-item:last-child, .ship-item:last-child {
            border-bottom: none;
        }
        
        .port-code, .ship-id {
            font-weight: bold;
            color: #000000ff;
        }
        
        .port-name, .ship-name {
            flex: 1;
            margin-left: 1rem;
        }
        
        .port-country, .schedule-dates {
            color: #000000ff;
        }
        
        .capacity-info {
            color: #28a745;
            font-weight: bold;
        }
        
        .danger-zone {
            background: #fff5f5;
            border: 2px solid #dc3545;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .danger-zone h3 {
            color: #dc3545;
            margin-bottom: 1rem;
        }
        
        .danger-note {
            background: #ffe6e6;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #dc3545;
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
            <a href="admin_dashboard.html" class="btn">
                <i class="fas fa-arrow-left"></i>
                Back
            </a>
    </header>
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-ship"></i>
            <h2>MANAGE SHIPMENTS & SCHEDULES</h2>
        </section>
        
        <section class="card-content">
            <?php if (!empty($success)): ?>
                <div class="success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="tab-container">
                <div class="tabs">
                    <button class="tab active" data-tab="add-ship-route">Add Ship, Route & Schedule</button>
                    <button class="tab" data-tab="add-port">Add New Port</button>
                    <button class="tab" data-tab="remove-ship">Remove Ship</button>
                </div>
                
                <!-- Add Ship, Route & Schedule Tab -->
                <div id="add-ship-route" class="tab-content active">
                    <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>ADD SHIP,ROUSTES & SCHEDULE</center></h2>
                    <form method="POST" action="">
                        <!-- Ship Information Section -->
                        <div class="form-section">
                            <h3><center><i class="fas fa-ship"></i> Ship Information</center></h3>
                            <div class="form-group">
                                <label>Ship ID (4 letters + 4 digits)</label>
                                <input type="text" name="ship_id" pattern="[A-Za-z]{4}\d{4}" title="4 letters followed by 4 digits" required placeholder="e.g., SHIP1234">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Ship Name</label>
                                    <input type="text" name="ship_name" required placeholder="Enter ship name">
                                </div>
                                
                                <div class="form-group">
                                    <label>Ship Type</label>
                                    <select name="ship_type" required>
                                        <option value="">Select Ship Type</option>
                                        <option value="Container Ship">Container Ship</option>
                                        <option value="Tanker">Tanker</option>
                                        <option value="Bulk Carrier">Bulk Carrier</option>
                                        <option value="Ro-Ro">Ro-Ro</option>
                                        <option value="General Cargo">General Cargo</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Capacity (TEUs)</label>
                                <input type="number" name="capacity" required min="1000" placeholder="Enter capacity in TEUs">
                            </div>
                        </div>
                        
                        <!-- Route Information Section -->
                        <div class="form-section">
                            <h3><center><i class="fas fa-route"></i> Route Information</center></h3>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>From Port</label>
                                    <select name="from_port" required>
                                        <option value="">Select Departure Port</option>
                                        <?php while($port = $ports_result->fetch_assoc()): ?>
                                            <option value="<?php echo $port['port_code']; ?>">
                                                <?php echo $port['port_name'] . ' (' . $port['port_code'] . ') - ' . $port['country']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>To Port</label>
                                    <select name="to_port" required>
                                        <option value="">Select Arrival Port</option>
                                        <?php 
                                        $ports_result->data_seek(0); // Reset pointer
                                        while($port = $ports_result->fetch_assoc()): ?>
                                            <option value="<?php echo $port['port_code']; ?>">
                                                <?php echo $port['port_name'] . ' (' . $port['port_code'] . ') - ' . $port['country']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Base Price (₹)</label>
                                    <input type="number" name="base_price" step="0.01" required min="1000" placeholder="Enter base price in INR">
                                </div>
                                
                                <div class="form-group">
                                    <label>Duration (Days)</label>
                                    <input type="number" name="duration_days" required min="1" max="365" placeholder="Enter duration in days">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Schedule Information Section -->
                        <div class="form-section">
                            <h3><center><i class="fas fa-calendar-alt"></i> Schedule Information</center></h3>
                            <div class="form-group">
                                <label>Departure Date</label>
                                <input type="date" name="departure_date" required min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <small style="color: #666; display: block; margin-top: -0.5rem; margin-bottom: 1rem;">
                                Arrival date will be automatically calculated based on duration
                            </small>
                        </div>
                        
                        <button type="submit" name="add_ship_route" class="add-btn">
                            <i class="fas fa-plus-circle"></i>
                            Add Ship, Route & Schedule
                        </button>
                    </form>
                    
                    <!-- Existing Schedules List -->
                    <div class="schedules-list">
                        <h3><center>Existing Schedules</center></h3>
                        <?php if ($schedules_result->num_rows > 0): 
                            while($schedule = $schedules_result->fetch_assoc()): 
                        ?>
                            <div class="schedule-item">
                                <div class="ship-id"><?php echo htmlspecialchars($schedule['ship_id']); ?></div>
                                <div class="ship-name"><?php echo htmlspecialchars($schedule['ship_name']); ?></div>
                                <div class="schedule-dates">
                                    <?php echo date('M j, Y', strtotime($schedule['departure_date'])); ?> 
                                    to 
                                    <?php echo date('M j, Y', strtotime($schedule['arrival_date'])); ?> -
                                </div>
                                <div class="capacity-info">
                                     <?php echo $schedule['available_capacity']; ?> TEUs Available
                                </div>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <p style="text-align: center; color: #000000ff; padding: 1rem;">No schedules added yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Add Port Tab -->
                <div id="add-port" class="tab-content">
                    <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>ADD PORT</center></h2>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Port Code (3 letters)</label>
                                <input type="text" name="port_code" pattern="[A-Za-z]{3}" title="3 letter port code" required placeholder="e.g., SIN, LAX, DXB" maxlength="3" style="text-transform: uppercase;">
                            </div>
                            
                            <div class="form-group">
                                <label>Country</label>
                                <input type="text" name="country" required placeholder="Enter country name">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Port Name</label>
                            <input type="text" name="port_name" required placeholder="Enter full port name">
                        </div>
                        
                        <button type="submit" name="add_port" class="add-btn">
                            <i class="fas fa-anchor"></i>
                            Add New Port
                        </button>
                    </form>
                    
                    <!-- Existing Ports List -->
                    <div class="ports-list">
                        <h3><center>Existing Ports</center></h3>
                        <?php 
                        $ports_result->data_seek(0); // Reset pointer
                        if ($ports_result->num_rows > 0): 
                            while($port = $ports_result->fetch_assoc()): 
                        ?>
                            <div class="port-item">
                                <div class="port-code"><?php echo htmlspecialchars($port['port_code']); ?></div>
                                <div class="port-name"><?php echo htmlspecialchars($port['port_name']); ?></div>
                                <div class="port-country"><?php echo htmlspecialchars($port['country']); ?></div>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <p style="text-align: center; color: #000000ff; padding: 1rem;">No ports added yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Remove Ship Tab -->
                <div id="remove-ship" class="tab-content">
                    <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>REMOVE SHIP</center></h2>
                    
                    <div class="danger-zone">
                        <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                        <div class="danger-note">
                            <strong>Warning:</strong> This action cannot be undone. Removing a ship will also delete all associated routes and schedules. 
                            Ships with active or pending bookings cannot be removed.
                        </div>
                        
                        <form method="POST" action="" onsubmit="return confirm('Are you sure you want to remove this ship? This action cannot be undone!');">
                            <div class="form-group">
                                <label>Select Ship to Remove</label>
                                <select name="ship_id_to_remove" required>
                                    <option value="">Select Ship to Remove</option>
                                    <?php 
                                    $ships_result->data_seek(0); // Reset pointer
                                    while($ship = $ships_result->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $ship['ship_id']; ?>">
                                            <?php echo $ship['ship_name'] . ' (' . $ship['ship_id'] . ') - ' . $ship['ship_type'] . ' - ' . $ship['capacity'] . ' TEUs'; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <button type="submit" name="remove_ship" class="remove-btn">
                                <i class="fas fa-trash"></i>
                                Remove Ship Permanently
                            </button>
                        </form>
                    </div>
                    
                    <!-- Existing Ships List -->
                    <div class="ships-list">
                        <h3><center>Existing Ships</center></h3>
                        <?php 
                        $ships_result->data_seek(0); // Reset pointer
                        if ($ships_result->num_rows > 0): 
                            while($ship = $ships_result->fetch_assoc()): 
                        ?>
                            <div class="ship-item">
                                <div class="ship-id"><?php echo htmlspecialchars($ship['ship_id']); ?></div>
                                <div class="ship-name"><?php echo htmlspecialchars($ship['ship_name']); ?></div>
                                <div class="port-country">
                                    <?php echo $ship['ship_type']; ?> - <?php echo $ship['capacity']; ?> TEUs
                                </div>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <p style="text-align: center; color: #666; padding: 1rem;">No ships added yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        // Tab functionality
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Remove active class from all tabs and contents
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked tab
                this.classList.add('active');
                
                // Show corresponding content
                const tabId = this.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
            });
        });

        // Auto-uppercase port code
        const portCodeInput = document.querySelector('input[name="port_code"]');
        if (portCodeInput) {
            portCodeInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        }

        // Set minimum date for departure to today
        const departureDateInput = document.querySelector('input[name="departure_date"]');
        if (departureDateInput) {
            const today = new Date().toISOString().split('T')[0];
            departureDateInput.min = today;
        }

        // Auto-calculate arrival date based on duration and departure date
        const durationInput = document.querySelector('input[name="duration_days"]');
        const departureInput = document.querySelector('input[name="departure_date"]');
        
        function calculateArrivalDate() {
            if (departureInput.value && durationInput.value) {
                const departure = new Date(departureInput.value);
                const duration = parseInt(durationInput.value);
                const arrival = new Date(departure);
                arrival.setDate(departure.getDate() + duration);
                
                // Format date for display (optional - you could show this to user)
                console.log('Estimated arrival:', arrival.toISOString().split('T')[0]);
            }
        }

        if (durationInput && departureInput) {
            durationInput.addEventListener('input', calculateArrivalDate);
            departureInput.addEventListener('change', calculateArrivalDate);
        }
    </script>
</body>
</html>
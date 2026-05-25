<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ship_id'])) {
    // Store ship selection in session
    $_SESSION['selected_ship'] = [
        'ship_id' => $_POST['ship_id'],
        'from_port' => $_POST['from_port'],
        'to_port' => $_POST['to_port'],
        'departure_date' => $_POST['departure_date'],
        'arrival_date' => $_POST['arrival_date'],
        'base_price' => $_POST['base_price']
    ];
}

if (!isset($_SESSION['selected_ship'])) {
    header("Location: user_schedule.php");
    exit();
}

$selected_ship = $_SESSION['selected_ship'];
$error = '';

// Safety and security charges
$safety_charges = [
    'basic' => 500,
    'premium' => 1500,
    'maximum' => 3000
];

$security_charges = [
    'standard' => 800,
    'enhanced' => 2000,
    'maximum' => 4000
];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['schedule'])) {
    $container_type = isset($_POST['container_type']) ? trim($_POST['container_type']) : '';
    $container_count = isset($_POST['container_count']) ? intval($_POST['container_count']) : 0;
    $safety_level = isset($_POST['safety_level']) ? trim($_POST['safety_level']) : '';
    $goods_type = isset($_POST['goods_type']) ? trim($_POST['goods_type']) : '';
    $security_level = isset($_POST['security_level']) ? trim($_POST['security_level']) : '';
    
    // File upload handling
    $customs_doc = '';
    
    if (isset($_FILES['customs_approval_doc']) && $_FILES['customs_approval_doc']['error'] == 0) {
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['customs_approval_doc']['type'], $allowed_types) && $_FILES['customs_approval_doc']['size'] <= $max_size) {
            $customs_doc = 'uploads/customs_' . time() . '_' . $_FILES['customs_approval_doc']['name'];
            if (!move_uploaded_file($_FILES['customs_approval_doc']['tmp_name'], $customs_doc)) {
                $error = "Error uploading customs document. Please try again.";
            }
        } else {
            $error = "Invalid file type or size. Please upload PDF, JPEG, PNG, or Word documents (max 5MB).";
        }
    } else {
        $error = "Customs Approval Document is required!";
    }
    
    if (empty($error)) {
        // Calculate charges
        $base_amount = $selected_ship['base_price'];
        $safety_charge = $safety_charges[$safety_level] * $container_count;
        $security_charge = $security_charges[$security_level] * $container_count;
        $subtotal = $base_amount + $safety_charge + $security_charge;
        $gst_amount = $subtotal * 0.18; // 18% GST
        $total_amount = $subtotal + $gst_amount;
        
        // Generate booking ID
        $booking_id = 'BK' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Insert into schedule table
        $stmt = $conn->prepare("INSERT INTO schedule (booking_id, user_id, ship_id, from_port, to_port, departure_date, arrival_date, container_type, container_count, safety_level, goods_type, security_level, customs_approval_doc, base_amount, safety_charge, security_charge, gst_amount, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssissssddddd", $booking_id, $_SESSION['user_id'], $selected_ship['ship_id'], $selected_ship['from_port'], $selected_ship['to_port'], $selected_ship['departure_date'], $selected_ship['arrival_date'], $container_type, $container_count, $safety_level, $goods_type, $security_level, $customs_doc, $base_amount, $safety_charge, $security_charge, $gst_amount, $total_amount);
        
        if ($stmt->execute()) {
            $_SESSION['booking_id'] = $booking_id;
            header("Location: user_payment.php");
            exit();
        } else {
            $error = "Error scheduling shipment: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Ship - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        
        .ship-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 2px solid #e9ecef;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .info-item {
            margin-bottom: 0.5rem;
        }
        
        .info-item label {
            font-weight: bold;
            color: #000000ff;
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #adadadff;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group textarea {
            height: 80px;
            resize: vertical;
        }
        
        .file-input-group {
            background: #ffffffff;
            border: 2px dashed #aaaaaaff;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
        }
        
        .file-input-group:hover {
            border-color: #000000ff;
            background: #f0f4ff;
        }
        
        .file-input-group i {
            font-size: 2.5rem;
            color: #000000ff;
            margin-bottom: 1rem;
        }
        
        .file-input-label {
            display: block;
            margin-bottom: 1rem;
            color: #000000ff;
            font-weight: bold;
        }
        
        .file-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #ddd;
            border-radius: 5px;
            background: white;
            cursor: pointer;
        }
        
        .file-input:focus {
            border-color: #000000ff;
            outline: none;
        }
        
        .file-info {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: #000000ff;
        }
        
        .file-requirements {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 0.75rem;
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #9d7600ff;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .schedule-btn {
            width: 100%;
            padding: 0.75rem;
            background: #4f4f4fff;
            color: white;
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
        
        .schedule-btn:hover {
            background: #000000ff;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }       .required::after {
            content: " *";
            color: #dc3545;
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
            <i class="fas fa-tasks" style="color:white;"></i>
            <h2>SHIP SCHEDULING</h2>

        </section>
        
        <section class="card-content">
            <article class="ship-info">
                <h2 style="margin-bottom: 1rem; color: #000000ff;"><center>SHIP DETAILS</center></h2>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Ship ID:</label>
                        <span><?php echo htmlspecialchars($selected_ship['ship_id']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Route:</label>
                        <span><?php echo htmlspecialchars($selected_ship['from_port']); ?> to <?php echo htmlspecialchars($selected_ship['to_port']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Departure:</label>
                        <span><?php echo date('M j, Y', strtotime($selected_ship['departure_date'])); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Arrival:</label>
                        <span><?php echo date('M j, Y', strtotime($selected_ship['arrival_date'])); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Base Price:</label>
                        <span>₹<?php echo number_format($selected_ship['base_price'], 2); ?></span>
                    </div>
                </div>
            </article>
            
            <?php if (!empty($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Container Type</label>
                        <select name="container_type" required>
                            <option value="">Select Container Type</option>
                            <option value="standard">Standard Container</option>
                            <option value="refrigerated">Refrigerated Container</option>
                            <option value="hazardous">Hazardous Goods Container</option>
                            <option value="oversized">Oversized Container</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="required">Number of Containers</label>
                        <input type="number" name="container_count" required min="1" max="100" placeholder="Enter number of containers">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="required">Type of Goods</label>
                    <input type="text" name="goods_type" required placeholder="e.g., Electronics, Clothing, Machinery, Food Products">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Safety Level</label>
                        <select name="safety_level" required>
                            <option value="">Select Safety Level</option>
                            <option value="basic">Basic Safety (₹500/container)</option>
                            <option value="premium">Premium Safety (₹1,500/container)</option>
                            <option value="maximum">Maximum Safety (₹3,000/container)</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="required">Security Level</label>
                        <select name="security_level" required>
                            <option value="">Select Security Level</option>
                            <option value="standard">Standard Security (₹800/container)</option>
                            <option value="enhanced">Enhanced Security (₹2,000/container)</option>
                            <option value="maximum">Maximum Security (₹4,000/container)</option>
                        </select>
                    </div>
                </div>
                
                <!-- Customs Approval Document Upload -->
                <div class="form-group">
                    <div class="file-input-group">
                        <i class="fas fa-file-upload"></i>
                        <label class="file-input-label required">Container list Document</label>
                        <input type="file" name="Container_list_Doc" class="file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>

                    </div>
                </div>
                <div class="form-group">
                    <div class="file-input-group">
                        <i class="fas fa-file-upload"></i>
                        <label class="file-input-label required">Customs Approval Document</label>
                        <input type="file" name="customs_approval_doc" class="file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>

                    </div>
                </div>
                
                <div class="form-group">
                    <label>Additional Notes (Optional)</label>
                    <textarea name="additional_notes" placeholder="Any special instructions or additional information about your shipment..."></textarea>
                </div>
                
                <button type="submit" name="schedule" class="schedule-btn">
                    <i class="fas fa-calendar-check"></i>
                    Schedule Shipment
                </button>
            </form>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        // File input validation
        document.querySelector('input[name="customs_approval_doc"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            
            if (file) {
                if (file.size > maxSize) {
                    alert('File size too large. Please select a file smaller than 5MB.');
                    this.value = '';
                } else if (!allowedTypes.includes(file.type)) {
                    alert('Invalid file type. Please upload PDF, Word, JPEG, or PNG files only.');
                    this.value = '';
                }
            }
        });
    </script>
</body>
</html>
<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = isset($_POST['admin_id']) ? trim($_POST['admin_id']) : '';
    $admin_name = isset($_POST['admin_name']) ? trim($_POST['admin_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $patent_no = isset($_POST['patent_no']) ? trim($_POST['patent_no']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    $contact_no = isset($_POST['contact_no']) ? trim($_POST['contact_no']) : '';
    $password = isset($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : '';
    
    // Check if admin already exists
    $check_stmt = $conn->prepare("SELECT * FROM admins WHERE admin_id = ? OR email = ?");
    $check_stmt->bind_param("ss", $admin_id, $email);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "Admin ID or Email already exists!";
    } else {
        $stmt = $conn->prepare("INSERT INTO admins (admin_id, admin_name, email, patent_no, address, contact_no, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $admin_id, $admin_name, $email, $patent_no, $address, $contact_no, $password);
        
        if ($stmt->execute()) {
            $status = "Admin account created successfully!";
        } else {
            $error = "Error creating admin account: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Signup - AVDB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
       * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family:  'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            min-height: 100vh;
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
            display: flex;
            width: 1000px;
            height: 480px;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            margin-top: 90px;
        }
        
        .card-image {
            flex: 1;
            background:url("https://images.unsplash.com/photo-1518527989017-5baca7a58d3c?fm=jpg&q=60&w=3000&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8c2hpcHxlbnwwfHwwfHx8MA%3D%3D");
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            min-height: 100px;
            background-size: cover;
            background-position: center;
            padding: 2rem;
        }
        
        .card-content {
            flex: 1;
            padding: 1rem;
            overflow-y: auto;
            margin-top: 5px;
        
        }
        
        .card-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .card-header h2 {
            color: #000000ff;
            margin-bottom: 0.5rem;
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
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #00000096;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .submit-btn {
            width: 100%;
            padding: 0.75rem;
            background: #00000096;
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
        
        .submit-btn:hover {
            background: #000000ff;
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
        
        .error, .status {
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
        }
        
        .status {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .card-image-content {
            margin-bottom:300px;
            text-align: center;
        }
        
        .card-image-content i {
            font-size: 4rem;
            margin-bottom: 1rem;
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
    
    <main class="card-container">
        <section class="card-image">
            <div class="card-image-content">
                <i class="fas fa-user-shield"></i>
                <h2>SIGN 2 HANDLE</h2>
                <p>Create administrator account</p>
            </div>
        </section>
        
        <section class="card-content">
            <article class="card-header">
                <h2>ADMIN RIGISTRATION</h2>
                <p>Fill in admin details</p>
            </article>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($status)): ?>
                <div class="status"><?php echo $status; ?></div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Admin ID</label>
                        <input type="text" name="admin_id" required placeholder="Enter unique Admin ID">
                    </div>
                    
                    <div class="form-group">
                        <label>Admin Name</label>
                        <input type="text" name="admin_name" required placeholder="Enter admin full name">
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required placeholder="Enter admin email">
                    </div>
                    
                    <div class="form-group">
                        <label>Patent No</label>
                        <input type="text" name="patent_no" required placeholder="Enter patent number">
                    </div>
                    
                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address" required placeholder="Enter admin address">
                    </div>
                    
                    <div class="form-group">
                        <label>Contact No</label>
                        <input type="tel" name="contact_no" required placeholder="Enter contact number">
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required placeholder="Enter password">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" required placeholder="Confirm your password">
                    </div>
                    
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-user-plus"></i>
                        Create Admin Account
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
    </script>
</body>
</html>
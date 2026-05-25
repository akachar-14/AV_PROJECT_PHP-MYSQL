<?php
include 'config.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: user_signup.php");
    exit();
}

$user_id = $_SESSION['temp_user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : '';
    $company_ceo = isset($_POST['company_ceo']) ? trim($_POST['company_ceo']) : '';
    $company_email = isset($_POST['company_email']) ? trim($_POST['company_email']) : '';
    $company_tel_no = isset($_POST['company_tel_no']) ? trim($_POST['company_tel_no']) : '';
    $company_address = isset($_POST['company_address']) ? trim($_POST['company_address']) : '';
    $company_type = isset($_POST['company_type']) ? $_POST['company_type'] : '';
    $tax_id_no = isset($_POST['tax_id_no']) ? trim($_POST['tax_id_no']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    
    // File upload handling
    $certified_document = '';
    $company_image = '';
    
    if (isset($_FILES['certified_document']) && $_FILES['certified_document']['error'] == 0) {
        $certified_document = 'uploads/' . time() . '_' . $_FILES['certified_document']['name'];
        move_uploaded_file($_FILES['certified_document']['tmp_name'], $certified_document);
    }
    
    if (isset($_FILES['company_image']) && $_FILES['company_image']['error'] == 0) {
        $company_image = 'uploads/' . time() . '_' . $_FILES['company_image']['name'];
        move_uploaded_file($_FILES['company_image']['tmp_name'], $company_image);
    }
    
    $stmt = $conn->prepare("INSERT INTO user_verification (user_id, company_name, company_ceo, company_email, company_tel_no, company_address, company_type, certified_document, company_image, tax_id_no, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssss", $user_id, $company_name, $company_ceo, $company_email, $company_tel_no, $company_address, $company_type, $certified_document, $company_image, $tax_id_no, $description);
    
    if ($stmt->execute()) {
        $status = "<b>Verification submitted successfully! Waiting for admin approval.</b>";
        unset($_SESSION['temp_user_id']);
    } else {
        $error = "Error submitting verification: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Verification - AVDB</title>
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
            background:url('https://www.nist.gov/sites/default/files/images/2021/01/28/TIG_background_nobar.jpg');
            color: black;
             background-size: cover; 
            padding: 2rem;
            text-align: center;
        }
        
        .card-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .card-content {
            padding :4rem;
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
            border: 2px solid #0000008a;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group textarea {
            height: 100px;
            resize: vertical;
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
        
        .status {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 3rem;
            border-radius: 5px;
            margin-top: 1rem;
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
    </header>
    
    <main class="card-container">
        <section class="card-header">
            <i class="fas fa-clipboard-check"></i>
            <h2>VERIFICATION</h2>
        </section>
        
        <section class="card-content">
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($status)): ?>
                <article class="status">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $status; ?>
                </article>
            <?php else: ?>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" name="company_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Company CEO</label>
                        <input type="text" name="company_ceo" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Company Email</label>
                        <input type="email" name="company_email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Company Telephone No</label>
                        <input type="tel" name="company_tel_no" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Company Address</label>
                        <textarea name="company_address" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Company Type</label>
                        <select name="company_type" required>
                            <option value="">Select Company Type</option>
                            <option value="IT">IT</option>
                            <option value="Manufacturing">Manufacturing</option>
                            <option value="Service">Service</option>
                            <option value="Retail">Retail</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Certified Document</label>
                        <input type="file" name="certified_document" accept=".pdf,.doc,.docx">
                    </div>
                    
                    <div class="form-group">
                        <label>Company Image</label>
                        <input type="file" name="company_image" accept="image/*">
                    </div>
                    
                    <div class="form-group">
                        <label>Tax ID No</label>
                        <input type="text" name="tax_id_no" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Company Description</label>
                        <textarea name="description" placeholder="Describe your company..."></textarea>
                    </div>
                    
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-paper-plane"></i>
                        Submit Verification
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </main>
    
    <footer class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </footer>
</body>
</html>
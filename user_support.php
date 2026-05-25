<?php
include 'config.php';


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $full_name = $_POST['full_name'];
    $company = $_POST['company'];
    $phone_number = $_POST['phone_number'];
    $enquiry_type = $_POST['enquiry_type'];
    $message = $_POST['message'];
    
    $sql = "INSERT INTO support_messages (user_id, full_name, company, phone_number, enquiry_type, message) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $user_id, $full_name, $company, $phone_number, $enquiry_type, $message);
    
    if ($stmt->execute()) {
        $success_message = "Your message has been sent successfully!";
    } else {
        $error_message = "Error sending message: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - Aqua Vessels</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #0f172a;
            --accent: #06b6d4;
            --light: #f8fafc;
            --dark: #000000ff;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
        }

        body {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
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

        /* Main Content Styles */
        .main-content {
            min-height: calc(100vh - 140px);
            margin-top:40px;
            padding: 3rem 0;
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
            color: black;
            font-weight: 700;
            font-size: 2.5rem;
            letter-spacing: -1px;
        }

        /* Two Column Layout */
        .two-column-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }

        /* Card Styles */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.6);
            padding: 2.5rem;
            transition: all 0.3s ease;
            border: 1px solid var(black);
            height: fit-content;
        }

        .card:hover {
            box-shadow: 0 12px 40px rgba(0, 0, 0,0.45);
            transform: translateY(-2px);
        }

        .card-title {
            color: black;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .card-title i {
            margin-right: 12px;
            color: black;
            font-size: 1.5rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.6rem;
            font-weight: 600;
            color: #000000d4;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #000000;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            color: var(--dark);
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.34);
        }

        textarea.form-control {
            min-height: 140px;
            resize: vertical;
            line-height: 1.5;
        }

        select.form-control {
            cursor: pointer;
        }



        .btn-block {
            display: block;
            width: 100%;
        }

        /* Branches Section */
        .branches-container {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .branch-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.45);
            padding: 1.8rem;
            transition: all 0.3s ease;
            border-left: 4px solid black;
        }

        .branch-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45);
        }

        .branch-name {
            color: black;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .branch-name i {
            margin-right: 10px;
            color: black;
        }

        .branch-address, .branch-phone {
            margin-bottom: 0.6rem;
            color: #000000c1;
            display: flex;
            align-items: flex-start;
            font-size: 0.95rem;
        }

        .branch-address i, .branch-phone i {
            margin-right: 8px;
            color: black;
            margin-top: 3px;
            font-size: 0.9rem;
        }

        /* Departments Section */
        .departments-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .department-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.34);
            padding: 1.8rem;
            transition: all 0.3s ease;
            border-top: 3px solid black;
        }

        .department-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        }

        .department-name {
            color: black;
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .department-name i {
            margin-right: 8px;
            color: black;
        }

        .department-contact {
            margin-bottom: 0.5rem;
            color: #000000c2;
            display: flex;
            align-items: flex-start;
            font-size: 0.95rem;
        }

        .department-contact i {
            margin-right: 8px;
            color: #000000a1;
            margin-top: 3px;
            font-size: 0.9rem;
        }

        .department-hours {
            color: black;
            font-size: 0.85rem;
            font-style: italic;
            margin-top: 0.5rem;
        }

        /* Social Links */
        .social-links {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin: 2rem 0;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            background: black;
            color: white;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }

        .social-link:hover {
            background: black;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.45);
        }

        /* Stats Section */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.57);
            padding: 2rem;
            text-align: center;
            transition: all 0.3s ease;
            border-bottom: 3px solid black;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: black;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #000000a6;
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Alert Styles */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            border-left: 4px solid;
        }

        .alert-success {
            background-color: #f0fdf4;
            border-color: var(--success);
            color: #065f46;
        }

        .alert-error {
            background-color: #fef2f2;
            border-color: var(--error);
            color: #991b1b;
        }

        /* Footer Styles */
         .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            margin-top:2rem;
            bottom: 0;
            background: rgba(0, 0, 0, 1);
        }

        /* Responsive Styles */
        @media (max-width: 1024px) {
            .two-column-layout {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .page-title {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .departments-container {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 2rem;
            }
            
            .social-links {
                flex-wrap: wrap;
            }
            
            .main-content {
                padding: 2rem 0;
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
    
    <main class="main-content">
        <div class="container">
            <h1 class="page-title">Customer Support</h1>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <p><?php echo $success_message; ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <p><?php echo $error_message; ?></p>
                </div>
            <?php endif; ?>

            <div class="two-column-layout">
                <!-- Left Column: Contact Form -->
                <div class="card">
                    <h2 class="card-title"><i class="fas fa-envelope"></i> Send Us a Message</h2>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="form-label" for="full_name">Full Name *</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="company">Company</label>
                            <input type="text" class="form-control" id="company" name="company">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="phone_number">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="enquiry_type">Type of Enquiry *</label>
                            <select class="form-control" id="enquiry_type" name="enquiry_type" required>
                                <option value="">Select an option</option>
                                <option value="General Inquiry">General Inquiry</option>
                                <option value="Shipping Rates">Shipping Rates</option>
                                <option value="Tracking Shipment">Tracking Shipment</option>
                                <option value="Customs Clearance">Customs Clearance</option>
                                <option value="Documentation">Documentation</option>
                                <option value="Cargo Insurance">Cargo Insurance</option>
                                <option value="Warehousing">Warehousing</option>
                                <option value="Freight Forwarding">Freight Forwarding</option>
                                <option value="Logistics Solutions">Logistics Solutions</option>
                                <option value="Complaint">Complaint</option>
                                <option value="Technical Support">Technical Support</option>
                                <option value="Billing Issue">Billing Issue</option>
                                <option value="Partnership">Partnership</option>
                                <option value="Career Opportunity">Career Opportunity</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="message">Message *</label>
                            <textarea class="form-control" id="message" name="message" placeholder="Please describe your enquiry in detail..." required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-block" style="padding: 0.5rem 1rem">Send Message</button>
                    </form>
                </div>

                <!-- Right Column: Branches -->
                <div class="card">
                    <h2 class="card-title"><i class="fas fa-map-marker-alt"></i> Our Branches</h2>
                    <div class="branches-container">
                        <div class="branch-card">
                            <h3 class="branch-name"><i class="fas fa-building"></i> Headquarters</h3>
                            <p class="branch-address"><i class="fas fa-map-pin"></i> 123 Ocean Avenue, Marina District, Port City, PC 10001</p>
                            <p class="branch-phone"><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                        </div>
                        
                        <div class="branch-card">
                            <h3 class="branch-name"><i class="fas fa-building"></i> East Coast Division</h3>
                            <p class="branch-address"><i class="fas fa-map-pin"></i> 456 Harbor Street, Bayview, Eastport, EP 20002</p>
                            <p class="branch-phone"><i class="fas fa-phone"></i> +1 (555) 234-5678</p>
                        </div>
                        
                        <div class="branch-card">
                            <h3 class="branch-name"><i class="fas fa-building"></i> West Coast Division</h3>
                            <p class="branch-address"><i class="fas fa-map-pin"></i> 789 Pacific Boulevard, Seaview, Westport, WP 30003</p>
                            <p class="branch-phone"><i class="fas fa-phone"></i> +1 (555) 345-6789</p>
                        </div>
                        
                        <div class="branch-card">
                            <h3 class="branch-name"><i class="fas fa-building"></i> European Office</h3>
                            <p class="branch-address"><i class="fas fa-map-pin"></i> 321 Canal Street, Maritime Quarter, Rotterdam, NL 3011</p>
                            <p class="branch-phone"><i class="fas fa-phone"></i> +31 10 123 4567</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Department Contacts -->
            <div class="card" style="margin-top:30px;">
                <h2 class="card-title"><i class="fas fa-headset"></i> Department Contacts</h2>
                <p style="color: #000000; margin-bottom: 1.5rem;">For specific issues, please contact the appropriate department directly:</p>
                <div class="departments-container">
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-ship"></i> Operations & Shipping</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2000</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> operations@aquavessels.com</p>
                        <p class="department-hours">Mon-Fri: 6:00 AM - 10:00 PM EST</p>
                    </div>
                    
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-file-contract"></i> Documentation & Customs</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2001</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> documentation@aquavessels.com</p>
                        <p class="department-hours">Mon-Fri: 8:00 AM - 8:00 PM EST</p>
                    </div>
                    
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-warehouse"></i> Warehousing & Storage</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2002</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> warehousing@aquavessels.com</p>
                        <p class="department-hours">24/7 Emergency Contact Available</p>
                    </div>
                    
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-shield-alt"></i> Cargo Insurance</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2003</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> insurance@aquavessels.com</p>
                        <p class="department-hours">Mon-Fri: 9:00 AM - 6:00 PM EST</p>
                    </div>
                    
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-truck-loading"></i> Freight Forwarding</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2004</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> freight@aquavessels.com</p>
                        <p class="department-hours">Mon-Sat: 7:00 AM - 9:00 PM EST</p>
                    </div>
                    
                    <div class="department-card">
                        <h3 class="department-name"><i class="fas fa-comment-dollar"></i> Billing & Payments</h3>
                        <p class="department-contact"><i class="fas fa-phone"></i> +1 (555) 100-2005</p>
                        <p class="department-contact"><i class="fas fa-envelope"></i> billing@aquavessels.com</p>
                        <p class="department-hours">Mon-Fri: 8:30 AM - 5:30 PM EST</p>
                    </div>
                </div>
            </div>

            <!-- Social Links -->
            <div class="card" style="margin-top:30px;">
                <h2 class="card-title"><i class="fas fa-share-alt"></i> Connect With Us</h2>
                <div class="social-links">
                    <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                </div>
            </div>

            <!-- Statistics -->
            <div class="card" style="margin-top:30px;">
                <h2 class="card-title"><i class="fas fa-chart-bar"></i> Support Statistics</h2>
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-value">24/7</div>
                        <div class="stat-label">Customer Support</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">15 min</div>
                        <div class="stat-label">Average Response Time</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">98%</div>
                        <div class="stat-label">Satisfaction Rate</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">50+</div>
                        <div class="stat-label">Countries Served</div>
                    </div>
                </div>
            </div>
        </div>
    </main>

   <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>

</body>
</html>
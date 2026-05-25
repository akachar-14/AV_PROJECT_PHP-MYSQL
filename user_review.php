<?php
include 'config.php';

// Initialize variables to prevent undefined variable warnings
$user_review = null;
$reviews_result = null;
$success_message = '';
$error_message = '';

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Check if user is logged in
    if (!$user_id) {
        $error_message = "You must be logged in to submit a review.";
    } else {
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';
        
        // Validate input
        if ($rating < 1 || $rating > 5) {
            $error_message = "Please select a rating between 1 and 5 stars.";
        } elseif (empty($review_text)) {
            $error_message = "Please write a review before submitting.";
        } else {
            // Check if user already has a review
            $check_sql = "SELECT id FROM user_reviews WHERE user_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $user_id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Update existing review
                $update_sql = "UPDATE user_reviews SET rating = ?, review_text = ?, updated_at = NOW() WHERE user_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("iss", $rating, $review_text, $user_id);
            } else {
                // Insert new review
                $insert_sql = "INSERT INTO user_reviews (user_id, rating, review_text) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($insert_sql);
                $stmt->bind_param("sis", $user_id, $rating, $review_text);
            }
            
            if ($stmt->execute()) {
                $success_message = "Your review has been submitted successfully!";
            } else {
                $error_message = "Error submitting review: " . $conn->error;
            }
            
            $stmt->close();
            $check_stmt->close();
        }
    }
}

// Get user's existing review if any
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT * FROM user_reviews WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_review = $result->fetch_assoc();
        $stmt->close();
    }
}

// Get all reviews for display
$reviews_sql = "SELECT ur.*, u.username, u.company_name 
                FROM user_reviews ur 
                LEFT JOIN users u ON ur.user_id = u.user_id 
                ORDER BY ur.created_at DESC 
                LIMIT 10";
                
$reviews_result = $conn->query($reviews_sql);
if (!$reviews_result) {
    // Handle query error
    $reviews_result = null;
    error_log("Database error: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews - Aqua Vessels</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #000000ff;
            --primary-dark: #000000ff;
            --secondary: #000000ff;
            --accent: #000000bc;
            --light: #ffffffff;
            --dark: #000000ff;
            --gray: #232323ff;
            --gray-light: #ffffffff;
            --success: #10b981;
            --warning: #ffa200ff;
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
            max-width: 1200px;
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
            margin-bottom: 3rem;
            color: var(--secondary);
            font-weight: 700;
            font-size: 2.5rem;
            letter-spacing: -1px;
        }

        /* Review Form Layout */
        .review-form-container {
            display: flex;
            width:1050px;
            height:365px;
            gap: 2.5rem;
            margin-bottom: 3rem; /* Added margin to create space below the form */
        }

        .rating-section {
            flex: 1;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.49);
            padding: 2.5rem;
            transition: all 0.3s ease;
            border: 1px solid var(--gray-light);
        }

        .review-section {
            flex: 1;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.52);
            padding: 2.5rem;
            transition: all 0.3s ease;
            border: 1px solid white;
        }

        .rating-section:hover,
        .review-section:hover {
            box-shadow: 0 12px 20px rgba(0, 0, 0, 0.47);
            transform: translateY(-2px);
        }

        .section-title {
            color: var(--secondary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .section-title i {
            margin-right: 12px;
            color: black;
            font-size: 1.5rem;
        }

        /* Improved Rating Styles */
        .rating-container {
            text-align: center;
        }

        .rating-stars {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 1.5rem;
            position: relative;
        }

        .rating-star {
            font-size: 2.5rem;
            color: #000000be;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            padding: 5px; /* Added padding for better click area */
        }

        .rating-star.hover {
            color: var(--warning);
            transform: scale(1.1);
        }

        .rating-star.active {
            color: var(--warning);
            transform: scale(1.1);
        }

        .star-labels {
            display: flex;
            justify-content: space-between;
            max-width: 400px;
            margin: 0 auto;
            color: var(--gray);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .current-rating {
            margin-top: 1.5rem;
            font-size: 1.1rem;
            color: var(--dark);
            font-weight: 600;
        }

        .current-rating span {
            color: var(--warning);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.6rem;
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid black;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            color: var(--dark);
        }

        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        textarea.form-control {
            min-height: 140px;
            resize: vertical;
            line-height: 1.5;
        }

        /* Reviews Display */
        .reviews-container {
            display: flex;
            overflow-x: auto;
            gap: 2rem;
            padding: 1.5rem 0.5rem;
            scrollbar-width: thin;
            scrollbar-color:  #000000ff;
        }

        .reviews-container::-webkit-scrollbar {
            height: 6px;
        }

        .reviews-container::-webkit-scrollbar-track {
            background: #000000ff;
            border-radius: 10px;
        }

        .reviews-container::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 10px;
        }

        .review-card {
            min-width: 320px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.28);
            padding: 2rem;
            transition: all 0.3s ease;
            border: 1px solid black;
        }

        .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        }

        .review-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.2rem;
        }

        .review-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.5rem;
            margin-right: 1.2rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.47);
        }

        .reviewer-name {
            font-weight: 700;
            color: var(--secondary);
            font-size: 1.1rem;
        }

        .reviewer-title {
            color: var(--gray);
            font-size: 0.9rem;
            margin-top: 3px;
        }

        .review-stars {
            color: var(--warning);
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .review-text {
            color: var(--dark);
            font-style: italic;
            line-height: 1.6;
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

        /* Login Prompt */
        .login-prompt {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            padding: 2.5rem;
            text-align: center;
            margin-bottom: 3rem;
            border: 1px solid var(--gray-light);
        }

        .login-prompt h2 {
            color: var(--secondary);
            margin-bottom: 1rem;
        }

        .login-prompt p {
            color: var(--gray);
            margin-bottom: 1.5rem;
        }

        /* Customer Reviews Section */
        .customer-reviews-section {
            margin-top: 3rem; /* Added margin to create space above the customer reviews */
        }

        /* Footer Styles */
         .footer {
            width: 100%;
            text-align: center;
            padding: 1rem;
            color: white;
            margin-top: 3rem; /* Increased margin for better spacing */
            background: rgba(0, 0, 0, 1);
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .review-form-container {
                flex-direction: column;
                width: 100%; /* Make it responsive */
                height: auto; /* Allow height to adjust */
                margin-bottom: 2rem; /* Adjust margin for mobile */
            }
            
            .rating-stars {
                gap: 5px;
            }
            
            .rating-star {
                font-size: 2rem;
            }
            
            .review-card {
                min-width: 280px;
            }
            
            .rating-section,
            .review-section {
                padding: 2rem;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .customer-reviews-section {
                margin-top: 2rem; /* Adjust margin for mobile */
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
            <h1 class="page-title">Customer Reviews</h1>
            
            <?php if (isset($success_message) && !empty($success_message)): ?>
                <div class="alert alert-success">
                    <p><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message) && !empty($error_message)): ?>
                <div class="alert alert-error">
                    <p><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            <?php endif; ?>

            <!-- Check if user is logged in -->
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="login-prompt">
                    <h2><i class="fas fa-user-circle"></i> Login Required</h2>
                    <p>Please log in to submit a review and share your experience with Aqua Vessels.</p>
                    <a href="login.php" class="btn">Login to Review</a>
                </div>
            <?php else: ?>
                <!-- Review Form in Single Row -->
                <form method="POST" action="">
                    <div class="review-form-container">
                        <!-- Rating Section on Left -->
                        <div class="rating-section">
                            <h2 class="section-title"><i class="fas fa-star"></i> Rate Your Experience</h2>
                            <div class="rating-container">
                                <div class="rating-stars" id="ratingStars">
                                    <span class="rating-star" data-value="1"><i class="far fa-star"></i></span>
                                    <span class="rating-star" data-value="2"><i class="far fa-star"></i></span>
                                    <span class="rating-star" data-value="3"><i class="far fa-star"></i></span>
                                    <span class="rating-star" data-value="4"><i class="far fa-star"></i></span>
                                    <span class="rating-star" data-value="5"><i class="far fa-star"></i></span>
                                </div>
                                <div class="star-labels">
                                    <span>Poor</span>
                                    <span>Fair</span>
                                    <span>Good</span>
                                    <span>Very Good</span>
                                    <span>Excellent</span>
                                </div>
                                <input type="hidden" id="rating" name="rating" value="<?php echo $user_review ? htmlspecialchars($user_review['rating']) : 0; ?>">
                                <div class="current-rating">
                                    Your Rating: <span id="ratingValue"><?php echo $user_review ? htmlspecialchars($user_review['rating']) : 0; ?></span>/5
                                </div>
                            </div>
                        </div>
                        
                        <!-- Review Section on Right -->
                        <div class="review-section">
                            <h2 class="section-title"><i class="fas fa-edit"></i> Write Your Review</h2>
                            <div class="form-group">
                                <label class="form-label" for="review_text"><h3>Your Review</h3></label>
                                <textarea class="form-control" id="review_text" name="review_text" placeholder="Tell us about your experience with Aqua Vessels..."><?php echo $user_review ? htmlspecialchars($user_review['review_text']) : ''; ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-block" style=" padding: 0.5rem 1rem" >Submit Review</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Customer Reviews Section Below -->
            <div class="customer-reviews-section"> <!-- Added wrapper with class for spacing -->
                <div class="rating-section">
                    <h2 class="section-title"><i class="fas fa-comments"></i> What Our Customers Say</h2>
                    <div class="reviews-container">
                        <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                            <?php while($review = $reviews_result->fetch_assoc()): ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <div class="review-avatar">
                                            <?php 
                                                $initial = substr($review['username'] ? $review['username'] : 'User', 0, 1); 
                                                echo strtoupper($initial);
                                            ?>
                                        </div>
                                        <div>
                                            <div class="reviewer-name"><?php echo $review['username'] ? htmlspecialchars($review['username']) : 'Anonymous'; ?></div>
                                            <div class="reviewer-title"><?php echo $review['company_name'] ? htmlspecialchars($review['company_name']) : 'Valued Customer'; ?></div>
                                        </div>
                                    </div>
                                    <div class="review-stars">
                                        <?php 
                                            $rating = $review['rating'];
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $rating) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                        ?>
                                    </div>
                                    <p class="review-text">"<?php echo htmlspecialchars($review['review_text']); ?>"</p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <!-- Sample reviews for display when no reviews in database -->
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar">J</div>
                                    <div>
                                        <div class="reviewer-name">John Smith</div>
                                        <div class="reviewer-title">CEO, Global Imports Inc.</div>
                                    </div>
                                </div>
                                <div class="review-stars">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                                <p class="review-text">"Aqua Vessels has transformed our supply chain. Their logistics solutions are top-notch and their customer service is exceptional. Highly recommended!"</p>
                            </div>
                            
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar">M</div>
                                    <div>
                                        <div class="reviewer-name">Maria Rodriguez</div>
                                        <div class="reviewer-title">Logistics Manager, Oceanic Traders</div>
                                    </div>
                                </div>
                                <div class="review-stars">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                                <p class="review-text">"The team at Aqua Vessels handled our complex shipping requirements with precision. Their attention to detail and proactive communication made all the difference."</p>
                            </div>
                            
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar">R</div>
                                    <div>
                                        <div class="reviewer-name">Robert Chen</div>
                                        <div class="reviewer-title">Supply Chain Director, TechForward</div>
                                    </div>
                                </div>
                                <div class="review-stars">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="far fa-star"></i>
                                </div>
                                <p class="review-text">"We've been working with Aqua Vessels for over 3 years. Their reliability and expertise in international shipping have been invaluable to our business growth."</p>
                            </div>
                            
                            <div class="review-card">
                                <div class="review-header">
                                    <div class="review-avatar">S</div>
                                    <div>
                                        <div class="reviewer-name">Sarah Johnson</div>
                                        <div class="reviewer-title">Operations Manager, FreshGoods Co.</div>
                                    </div>
                                </div>
                                <div class="review-stars">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                                <p class="review-text">"Their refrigerated logistics service is outstanding. Our perishable goods always arrive in perfect condition. The tracking system is also very user-friendly."</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

   <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>

    <script>
    // Improved Rating stars functionality
    document.addEventListener('DOMContentLoaded', function() {
        const starsContainer = document.getElementById('ratingStars');
        const stars = document.querySelectorAll('.rating-star');
        const ratingInput = document.getElementById('rating');
        const ratingValue = document.getElementById('ratingValue');
        let currentRating = <?php echo $user_review ? $user_review['rating'] : 0; ?>;
        
        // Initialize stars based on current rating
        updateStars(currentRating);
        
        // Use event delegation for better performance and accuracy
        starsContainer.addEventListener('click', function(e) {
            const star = e.target.closest('.rating-star');
            if (!star) return;
            
            const value = parseInt(star.getAttribute('data-value'));
            currentRating = value;
            ratingInput.value = value;
            updateStars(value);
            updateRatingValue(value);
        });
        
        // Improved hover effect using event delegation
        starsContainer.addEventListener('mouseover', function(e) {
            const star = e.target.closest('.rating-star');
            if (!star) return;
            
            const value = parseInt(star.getAttribute('data-value'));
            highlightStarsOnHover(value);
        });
        
        // Reset to current rating when mouse leaves the stars container
        starsContainer.addEventListener('mouseleave', function() {
            updateStars(currentRating);
        });
        
        function updateStars(rating) {
            stars.forEach((star, index) => {
                const starValue = index + 1;
                const icon = star.querySelector('i');
                
                if (starValue <= rating) {
                    icon.className = 'fas fa-star';
                    star.classList.add('active');
                    star.classList.remove('hover');
                } else {
                    icon.className = 'far fa-star';
                    star.classList.remove('active');
                    star.classList.remove('hover');
                }
            });
        }
        
        function highlightStarsOnHover(rating) {
            stars.forEach((star, index) => {
                const starValue = index + 1;
                const icon = star.querySelector('i');
                
                if (starValue <= rating) {
                    icon.className = 'fas fa-star';
                    star.classList.add('hover');
                } else {
                    icon.className = 'far fa-star';
                    star.classList.remove('hover');
                    }
            });
        }
        
        function updateRatingValue(value) {
            ratingValue.textContent = value;
        }

        // Make sure all stars are clickable with improved styling
        stars.forEach(star => {
            star.style.pointerEvents = 'auto';
            star.style.cursor = 'pointer';
            star.style.userSelect = 'none';
            star.style.padding = '5px'; // Better click area
        });
    });
    </script>
</body>
</html>
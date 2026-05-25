<?php

include 'config.php';

// Check if user is admin (you would implement proper authentication)
// For demo purposes, we'll assume the user is authenticated
$is_admin = true; // In real implementation, check user role from session

if (!$is_admin) {
    header("Location: index.php");
    exit();
}

// small helper: make array of references for call_user_func_array with bind_param
function refValues(array $arr) {
    // call_user_func_array requires references for bind_param in many PHP versions
    $refs = [];
    foreach ($arr as $key => $value) {
        $refs[$key] = &$arr[$key];
    }
    return $refs;
}

// Initialize variables
$success_message = '';
$error_message = '';

// Check if is_featured column exists
$check_column_sql = "SHOW COLUMNS FROM user_reviews LIKE 'is_featured'";
$column_result = $conn->query($check_column_sql);
$has_featured_column = $column_result && $column_result->num_rows > 0;

// If column doesn't exist, create it
if (!$has_featured_column) {
    $alter_sql = "ALTER TABLE user_reviews ADD COLUMN is_featured TINYINT(1) DEFAULT 0";
    if ($conn->query($alter_sql)) {
        $has_featured_column = true;
    }
}

// Handle delete request
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // First, let's check if the review exists
    $check_sql = "SELECT * FROM user_reviews WHERE review_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if ($check_stmt) {
        $check_stmt->bind_param("i", $delete_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result && $check_result->num_rows > 0) {
            // Review exists, proceed with deletion
            $delete_sql = "DELETE FROM user_reviews WHERE review_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            if ($delete_stmt) {
                $delete_stmt->bind_param("i", $delete_id);
                
                if ($delete_stmt->execute()) {
                    // Redirect to avoid resubmission on refresh
                    header("Location: admin_reviews.php?deleted=1");
                    exit();
                } else {
                    $error_message = "Error deleting review: " . $conn->error;
                }
                $delete_stmt->close();
            } else {
                $error_message = "Prepare failed (delete): " . $conn->error;
            }
        } else {
            $error_message = "Review not found or already deleted.";
        }
        $check_stmt->close();
    } else {
        $error_message = "Prepare failed (check): " . $conn->error;
    }
}

// Handle feature/unfeature request (only if column exists)
if ($has_featured_column && isset($_GET['feature_id'])) {
    $feature_id = intval($_GET['feature_id']);
    $feature_action = $_GET['action'] ?? 'feature'; // 'feature' or 'unfeature'
    
    $is_featured = ($feature_action === 'feature') ? 1 : 0;
    
    $feature_sql = "UPDATE user_reviews SET is_featured = ? WHERE review_id = ?";
    $feature_stmt = $conn->prepare($feature_sql);
    if ($feature_stmt) {
        $feature_stmt->bind_param("ii", $is_featured, $feature_id);
        
        if ($feature_stmt->execute()) {
            $action_text = ($feature_action === 'feature') ? 'featured' : 'unfeatured';
            header("Location: admin_reviews.php?{$action_text}=1");
            exit();
        } else {
            $error_message = "Error updating review: " . $conn->error;
        }
        $feature_stmt->close();
    } else {
        $error_message = "Prepare failed (feature): " . $conn->error;
    }
}

// Handle bulk actions (only if column exists for feature actions)
if (isset($_POST['bulk_action']) && isset($_POST['selected_reviews'])) {
    $bulk_action = $_POST['bulk_action'];
    $selected_reviews_raw = $_POST['selected_reviews'];
    
    // Normalize selected reviews into integer array (handle both array of ids and single comma-separated string)
    $selected_reviews = [];
    if (is_array($selected_reviews_raw)) {
        // Flatten possible comma-separated values inside array (JS may send "1,2,3" in one element)
        $flat = [];
        foreach ($selected_reviews_raw as $item) {
            if (is_string($item) && strpos($item, ',') !== false) {
                $parts = explode(',', $item);
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p !== '') $flat[] = intval($p);
                }
            } else {
                $flat[] = intval($item);
            }
        }
        $selected_reviews = array_values(array_filter(array_unique($flat), function($v){ return $v > 0; }));
    } else {
        // single string (maybe comma separated)
        $parts = explode(',', $selected_reviews_raw);
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '') $selected_reviews[] = intval($p);
        }
        $selected_reviews = array_values(array_filter(array_unique($selected_reviews), function($v){ return $v > 0; }));
    }
    
    if (!empty($selected_reviews)) {
        $placeholders = implode(',', array_fill(0, count($selected_reviews), '?'));
        $types = str_repeat('i', count($selected_reviews));
        
        if ($bulk_action === 'delete') {
            $bulk_sql = "DELETE FROM user_reviews WHERE review_id IN ($placeholders)";
        } elseif ($bulk_action === 'feature' && $has_featured_column) {
            $bulk_sql = "UPDATE user_reviews SET is_featured = 1 WHERE review_id IN ($placeholders)";
        } elseif ($bulk_action === 'unfeature' && $has_featured_column) {
            $bulk_sql = "UPDATE user_reviews SET is_featured = 0 WHERE review_id IN ($placeholders)";
        } else {
            $error_message = "Bulk action not available.";
        }
        
        if (isset($bulk_sql)) {
            $bulk_stmt = $conn->prepare($bulk_sql);
            if ($bulk_stmt) {
                // bind params dynamically (bind_param requires references)
                $bind_params = array_merge([$types], $selected_reviews);
                call_user_func_array([$bulk_stmt, 'bind_param'], refValues($bind_params));
                
                if ($bulk_stmt->execute()) {
                    $action_text = str_replace('_', ' ', $bulk_action);
                    header("Location: admin_reviews.php?bulk_{$bulk_action}=1&count=" . count($selected_reviews));
                    exit();
                } else {
                    $error_message = "Error performing bulk action: " . $conn->error;
                }
                $bulk_stmt->close();
            } else {
                $error_message = "Prepare failed (bulk): " . $conn->error;
            }
        }
    } else {
        $error_message = "No valid reviews selected for bulk action.";
    }
}

// Get filter parameters
$filter_rating = $_GET['rating'] ?? '';
$filter_featured = $_GET['featured'] ?? '';
$search_term = $_GET['search'] ?? '';

// Build query with filters
$sql = "SELECT ur.*, u.username, u.email, u.company_name 
        FROM user_reviews ur 
        LEFT JOIN users u ON ur.user_id = u.user_id 
        WHERE 1=1";

$params = [];
$types = '';

// Add rating filter
if (!empty($filter_rating) && $filter_rating !== 'all') {
    $sql .= " AND ur.rating = ?";
    $params[] = intval($filter_rating);
    $types .= 'i';
}

// Add featured filter (only if column exists)
if ($has_featured_column && !empty($filter_featured) && $filter_featured !== 'all') {
    $is_featured = ($filter_featured === 'featured') ? 1 : 0;
    $sql .= " AND ur.is_featured = ?";
    $params[] = $is_featured;
    $types .= 'i';
}

// Add search filter
if (!empty($search_term)) {
    $sql .= " AND (u.username LIKE ? OR u.company_name LIKE ? OR ur.review_text LIKE ?)";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

// Modify ORDER BY clause to handle missing is_featured column
if ($has_featured_column) {
    $sql .= " ORDER BY ur.is_featured DESC, ur.created_at DESC";
} else {
    $sql .= " ORDER BY ur.created_at DESC";
}

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    // prepare failed
    $error_message = "Database error: " . $conn->error;
    // To avoid further errors, make an empty result set
    $result = new mysqli_result($conn); // attempt, but in some environments this may not be available
    // Fallback: run a minimal query to get empty result
    $result = $conn->query("SELECT * FROM user_reviews LIMIT 0");
} else {
    if (!empty($params)) {
        // bind params dynamically (bind_param requires references)
        $bind_params = array_merge([$types], $params);
        call_user_func_array([$stmt, 'bind_param'], refValues($bind_params));
    }
    $stmt->execute();
    $result = $stmt->get_result();
}

// Calculate statistics
$total_reviews = $result ? $result->num_rows : 0;
$avg_rating_sql = "SELECT AVG(rating) as avg_rating FROM user_reviews";
$avg_rating_result = $conn->query($avg_rating_sql);
$avg_rating_row = $avg_rating_result ? $avg_rating_result->fetch_assoc() : null;
$avg_rating = $avg_rating_row['avg_rating'] ?? 0;

// Count featured reviews (only if column exists)
if ($has_featured_column) {
    $featured_sql = "SELECT COUNT(*) as featured_count FROM user_reviews WHERE is_featured = 1";
    $featured_result = $conn->query($featured_sql);
    $featured_row = $featured_result ? $featured_result->fetch_assoc() : null;
    $featured_count = $featured_row['featured_count'] ?? 0;
} else {
    $featured_count = 0;
}

// Count reviews by rating
$rating_counts = array_fill(1, 5, 0);
$rating_sql = "SELECT rating, COUNT(*) as count FROM user_reviews GROUP BY rating";
$rating_result = $conn->query($rating_sql);
if ($rating_result) {
    while ($row = $rating_result->fetch_assoc()) {
        $rating_counts[$row['rating']] = $row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Reviews - Aqua Vessels</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #000000ff;
            --primary-dark: #000000ff;
            --secondary: #000000c2;
            --accent: #00000070;
            --light: #ffffffff;
            --dark: #000000ff;
            --gray: #000000be;
            --gray-light: #ffffffff;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
        }

        body {
            background: white;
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
            margin-bottom: 3rem;
            color: black;
            font-weight: 700;
            font-size: 2.5rem;
            letter-spacing: -1px;
        }



        /* Filters and Search */
        .filters-section {
            background: white;
            border-radius: 12px;
            height:150px ;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid var(--gray-light);
        }

        .filters-grid {
            display: flex;
            grid-template-columns: repeat(auto-fit, minmax(20px, 1fr));
            gap: 3rem;
            margin-bottom: 1rem;
           
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .filter-label {
            font-weight: 500;
            color: var(--dark);
            font-size: 0.9rem;
        }

        .filter-select, .filter-input {
            padding: 10px 10px;
            width: 250px;
            border: 1.5px solid black;
            border-radius: 6px;
            font-size: 0.9rem;
            background: white;
            color: var(--dark);
        }

        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
           
        }

        .filter-actions {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

 



        /* Rating Breakdown */
        .rating-breakdown {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.53);
            padding: 2rem;
            margin-bottom: 3rem;
            border: 1px solid white;
        }

        .rating-breakdown-title {
            color: black;
            margin-bottom: 1.5rem;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .rating-bars {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .rating-bar {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .rating-stars {
            color: var(--warning);
            width: 100px;
            font-size: 1.1rem;
        }

        .rating-bar-container {
            flex: 1;
            background: #d4d4d4ff;
            border-radius: 10px;
            height: 10px;
            overflow: hidden;
        }

        .rating-bar-fill {
            height: 100%;
            background: var(--warning);
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        .rating-count {
            width: 40px;
            text-align: right;
            color: var(--gray);
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Admin List Styles */
        .admin-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2rem;
        }

        .admin-card {
            background: white;
            border-radius: 12px;
            width:380px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
            padding: 2rem;
            transition: all 0.3s ease;
            border: 1px solid white;
            border-left: 4px solid black;
            position: relative;
        }

        .admin-card.featured {
            border-left-color: black;
            background: linear-gradient(135deg, #fff9db 0%, #fff3bf 100%);
        }

        .admin-card:hover {
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
            transform: translateY(-2px);
        }

        .admin-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid black;
        }

        .admin-card-title {
            color: black;
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-card-rating {
            color: var(--warning);
            font-size: 1.2rem;
        }

        .admin-card-date {
            color: black;
            font-size: 0.9rem;
            text-align: right;
        }

        .featured-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--warning);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .admin-card-content p {
            margin-bottom: 0.8rem;
            color:black;
            display: flex;
        }

        .admin-card-label {
            font-weight: 600;
            color: black;
            min-width: 100px;
            font-size: 0.9rem;
        }

        .admin-card-value {
            flex: 1;
            color: black;
            font-size: 0.9rem;
        }

        .review-content {
            background: var(--light);
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            border-left: 3px solid black;
        }

        .review-text {
            color: black;
            line-height: 1.5;
            font-style: italic;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            border: 1px solid var(--gray-light);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--gray-light);
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            color: black;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }

        .empty-state p {
            color: black ;
            font-size: 1rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-light);
        }

        .action-btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .action-btn.feature {
            background: var(--success);
            color: white;
        }

        .action-btn.feature:hover {
            background: #0da271;
        }

        .action-btn.unfeature {
            background: var(--warning);
            color: white;
        }

        .action-btn.unfeature:hover {
            background: #d97706;
        }

        .action-btn.delete {
            background: var(--error);
            color: white;
        }

        .action-btn.delete:hover {
            background: #dc2626;
        }

        /* Checkbox for bulk selection */
        .review-checkbox {
            position: absolute;
            top: 1rem;
            left: 1rem;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }

        .notification.success {
            background: var(--success);
        }

        .notification.error {
            background: var(--error);
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Confirmation Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--secondary);
        }

        .modal-message {
            margin-bottom: 1.5rem;
            color: var(--dark);
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .modal-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-btn.cancel {
            background: var(--gray-light);
            color: var(--dark);
        }

        .modal-btn.cancel:hover {
            background: var(--gray);
            color: white;
        }

        .modal-btn.confirm {
            background: var(--error);
            color: white;
        }

        .modal-btn.confirm:hover {
            background: #dc2626;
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
        @media (max-width: 1024px) {
            .admin-list {
                grid-template-columns: 1fr;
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
            
            .admin-card-header {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .admin-card-date {
                text-align: left;
            }
            
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .modal-actions {
                flex-direction: column;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .admin-card {
                padding: 1.5rem;
            }
            
            .rating-breakdown {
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
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title">User Reviews</h1>
            
            <!-- Rating Breakdown -->
            <div class="rating-breakdown">
                <h3 class="rating-breakdown-title">Rating Distribution</h3>
                <div class="rating-bars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="rating-bar">
                            <div class="rating-stars">
                                <?php 
                                    for ($j = 1; $j <= 5; $j++) {
                                        if ($j <= $i) {
                                            echo '<i class="fas fa-star"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                ?>
                            </div>
                            <div class="rating-bar-container">
                                <div class="rating-bar-fill" style="width: <?php echo $total_reviews > 0 ? ($rating_counts[$i] / $total_reviews) * 100 : 0; ?>%"></div>
                            </div>
                            <div class="rating-count">
                                <?php echo $rating_counts[$i]; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>       
            
            <!-- Filters Section -->
            <div class="filters-section">
                <form method="GET" action="" id="filterForm">
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label class="filter-label">Rating Filter</label>
                            <select name="rating" class="filter-select" onchange="document.getElementById('filterForm').submit()">
                                <option value="all" <?php echo $filter_rating === 'all' ? 'selected' : ''; ?>>All Ratings</option>
                                <option value="5" <?php echo $filter_rating === '5' ? 'selected' : ''; ?>>5 Stars</option>
                                <option value="4" <?php echo $filter_rating === '4' ? 'selected' : ''; ?>>4 Stars</option>
                                <option value="3" <?php echo $filter_rating === '3' ? 'selected' : ''; ?>>3 Stars</option>
                                <option value="2" <?php echo $filter_rating === '2' ? 'selected' : ''; ?>>2 Stars</option>
                                <option value="1" <?php echo $filter_rating === '1' ? 'selected' : ''; ?>>1 Star</option>
                            </select>
                        </div>
                        
                        
                        <div class="filter-group">
                            <label class="filter-label">Search</label>
                            <input type="text" name="search" class="filter-input" placeholder="Search by name, company, or review..." value="<?php echo htmlspecialchars($search_term); ?>">
                        </div>
                    
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary" style= "padding: 10px 20px"
            style= "border: none"
            style= "border-radius: 6px"
             style="font-weight: 500"
            style= "cursor: pointer"
             style="transition: all 0.3s ease"
            style= "text-decoration: none"
            style= "display: flex"
             style="align-items: center"
             style="gap: 3rem"
             style="font-size: 0.9rem">
                            <i class="fas fa-search"></i> Apply Filters
                            </button>
                            <a href="admin_reviews.php" class="btn btn-secondary" style= "padding: 10px 20px"
            style= "border: none"
            style= "border-radius: 6px"
             style="font-weight: 500"
            style= "cursor: pointer"
             style="transition: all 0.3s ease"
            style= "text-decoration: none"
            style= "display: flex"
             style="align-items: center"
             style="gap: 3rem"
             style="font-size: 0.9rem">
                            <i class="fas fa-times"></i> Clear Filters
                            </a>
                        </div>
                    </div>
                </form>
            </div>


            
 

            <!-- Reviews List -->
            <div class="admin-list">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while($review = $result->fetch_assoc()): ?>
                        <div class="admin-card <?php echo ($has_featured_column && $user_review['is_featured']) ? 'featured' : ''; ?>" id="review-<?php echo $user_review['review_id']; ?>">
                            <?php if ($has_featured_column && $review['is_featured']): ?>
                                <div class="featured-badge">Featured</div>
                            <?php endif; ?>
                            
                           
                            <div class="admin-card-header">
                                <div class="admin-card-title">
                                    <div class="admin-card-rating">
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
                                </div>
                                <div class="admin-card-date">
                                    <?php echo date('M j, Y g:i A', strtotime($review['created_at'])); ?>
                                </div>
                            </div>
                            <div class="admin-card-content">
                                <div class="user-info">
                                    <?php if ($review['username']): ?>
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($review['username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <p style="font-weight: 600; color: black; margin: 0;">
                                                <?php echo htmlspecialchars($review['username']); ?>
                                            </p>
                                            <?php if ($review['company_name']): ?>
                                                <p style="color: black; font-size: 0.8rem; margin: 0;">
                                                    <?php echo htmlspecialchars($review['company_name']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="user-avatar">
                                            👤
                                        </div>
                                        <div>
                                            <p style="font-weight: 600; color: var(--secondary); margin: 0;">
                                                Anonymous User
                                            </p>
                                            <p style="color: var(--gray); font-size: 0.8rem; margin: 0;">
                                                Not registered
                                            </p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <p><span class="admin-card-label">Rating:</span> 
                                   <span class="admin-card-value"><?php echo $review['rating']; ?> out of 5</span>
                                </p>
                                
                                <p><span class="admin-card-label">Last Updated:</span> 
                                   <span class="admin-card-value"><?php echo date('M j, Y g:i A', strtotime($review['updated_at'])); ?></span>
                                </p>
                                
                                <div class="review-content">
                                    <p class="review-text">"<?php echo htmlspecialchars($review['review_text']); ?>"</p>
                                </div>
                                
                               
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-comments"></i>
                        <h3>No Reviews Found</h3>
                        <p>There are no user reviews matching your current filters.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="footer">
        <p>&copy; 2025 Aqua Vessels. All rights reserved. | Privacy Policy | Terms of Service</p>
    </div>

    <script>
        // Handle delete button clicks
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.action-btn.delete');
            const deleteModal = document.getElementById('deleteModal');
            const cancelDeleteBtn = document.getElementById('cancelDelete');
            const confirmDeleteBtn = document.getElementById('confirmDelete');
            const bulkActions = document.getElementById('bulkActions');
            const bulkForm = document.getElementById('bulkForm');
            const selectedReviewsInput = document.getElementById('selectedReviews');
            const selectedCount = document.getElementById('selectedCount');
            let reviewIdToDelete = null;
            
            // Show delete confirmation modal
            deleteButtons.forEach(button => {
                button.addEventListener('click', function() {
                    reviewIdToDelete = this.getAttribute('data-review-id');
                    deleteModal.classList.add('active');
                    
                    // Update the confirm button href
                    confirmDeleteBtn.href = 'admin_reviews.php?delete_id=' + reviewIdToDelete;
                });
            });
            
            // Cancel delete
            cancelDeleteBtn.addEventListener('click', function() {
                deleteModal.classList.remove('active');
                reviewIdToDelete = null;
            });
            
            // Close modal when clicking outside
            deleteModal.addEventListener('click', function(e) {
                if (e.target === deleteModal) {
                    deleteModal.classList.remove('active');
                    reviewIdToDelete = null;
                }
            });
            
            // Handle bulk selection
            const checkboxes = document.querySelectorAll('.review-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateBulkActions);
            });
            
            function updateBulkActions() {
                const selectedCheckboxes = document.querySelectorAll('.review-checkbox:checked');
                const selectedIds = Array.from(selectedCheckboxes).map(cb => cb.value);
                
                if (selectedIds.length > 0) {
                    bulkActions.classList.add('active');
                    selectedCount.textContent = selectedIds.length + ' review' + (selectedIds.length > 1 ? 's' : '') + ' selected';
                    // put comma-separated ids into the hidden input (server normalizes)
                    selectedReviewsInput.value = selectedIds.join(',');
                } else {
                    bulkActions.classList.remove('active');
                    selectedReviewsInput.value = '';
                }
            }
            
            // Handle bulk form submission
            bulkForm.addEventListener('submit', function(e) {
                const selectedCheckboxes = document.querySelectorAll('.review-checkbox:checked');
                if (selectedCheckboxes.length === 0) {
                    e.preventDefault();
                    alert('Please select at least one review to perform this action.');
                    return false;
                }
                
                const action = document.querySelector('button[name="bulk_action"]:focus')?.value;
                if (!action) {
                    e.preventDefault();
                    return false;
                }
                
                if (action === 'delete') {
                    if (!confirm(`Are you sure you want to delete ${selectedCheckboxes.length} review(s)? This action cannot be undone.`)) {
                        e.preventDefault();
                        return false;
                    }
                }
            });
            
            // Auto-hide notifications after 5 seconds
            const notifications = document.querySelectorAll('.notification');
            notifications.forEach(notification => {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.remove();
                        }
                    }, 300);
                }, 5000);
            });
        });
    </script>
</body>
</html>

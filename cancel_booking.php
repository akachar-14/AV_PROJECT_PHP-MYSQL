<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: login.php");
    exit();
}

$booking_id = isset($_POST['booking_id']) ? trim($_POST['booking_id']) : '';
$user_id = $_SESSION['user_id'];

if (!empty($booking_id)) {
    // Check if booking belongs to user and can be cancelled (more than 24 hours before departure)
    $stmt = $conn->prepare("
        SELECT * FROM schedule 
        WHERE booking_id = ? AND user_id = ? AND status = 'confirmed' 
        AND departure_date > DATE_ADD(NOW(), INTERVAL 1 DAY)
    ");
    $stmt->bind_param("ss", $booking_id, $user_id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    
    if ($booking) {
        // Update booking status to cancelled
        $update_stmt = $conn->prepare("UPDATE schedule SET status = 'cancelled' WHERE booking_id = ?");
        $update_stmt->bind_param("s", $booking_id);
        
        if ($update_stmt->execute()) {
            $_SESSION['success'] = "Booking cancelled successfully!";
        } else {
            $_SESSION['error'] = "Error cancelling booking.";
        }
    } else {
        $_SESSION['error'] = "Booking cannot be cancelled or doesn't exist.";
    }
}

header("Location: user_dashboard.php");
exit();
?>
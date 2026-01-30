<?php
session_start();
require_once __DIR__ . '/../config.php';

// Check admin authentication
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: /klonglens/admin/');
    exit;
}

$booking_id = intval($_GET['id'] ?? 0);
if (!$booking_id) {
    header('Location: /klonglens/admin/bookings.php');
    exit;
}

// Update booking status to cancelled
$stmt = $mysqli->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status != 'cancelled'");
$stmt->bind_param('i', $booking_id);
$success = $stmt->execute();

if ($success && $stmt->affected_rows > 0) {
    $_SESSION['admin_message'] = "ยกเลิกการจอง #$booking_id เรียบร้อยแล้ว";
    $_SESSION['admin_message_type'] = "success";
} else {
    $_SESSION['admin_message'] = "ไม่สามารถยกเลิกการจองได้ อาจจะยกเลิกไปแล้วหรือไม่พบการจอง";
    $_SESSION['admin_message_type'] = "error";
}

// Redirect back
$redirect = $_GET['redirect'] ?? '/klonglens/admin/bookings.php';
header("Location: $redirect");
exit;
?>

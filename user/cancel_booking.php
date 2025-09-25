<?php
require_once '../includes/config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$booking_id = intval($data['booking_id'] ?? 0);
$user_id = $_SESSION['user_id'];

if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit();
}

// Check booking belongs to user and is pending
$stmt = $pdo->prepare("SELECT status_id FROM bookings WHERE id = ? AND user_id = ?");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Booking not found']);
    exit();
}

// Assuming status_id for 'pending' is 1 - adjust if different
if ($booking['status_id'] != 1) {
    echo json_encode(['success' => false, 'error' => 'Cannot cancel booking unless it is pending']);
    exit();
}

// Option 1: Delete booking
/*
$stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
$stmt->execute([$booking_id]);
*/

// Option 2: Mark status as cancelled if you have that status (recommended)
$cancelledStatusId = 5; // assign your cancelled status id here
try {
    $stmt = $pdo->prepare("UPDATE bookings SET status_id = ? WHERE id = ?");
    $stmt->execute([$cancelledStatusId, $booking_id]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

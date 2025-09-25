<?php
// api/close_trip.php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$booking_id = isset($input['booking_id']) ? (int) $input['booking_id'] : 0;
$end_mileage = isset($input['end_mileage']) ? trim($input['end_mileage']) : '';

if ($booking_id <= 0 || $end_mileage === '' || !ctype_digit($end_mileage)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Fetch booking details to verify ownership and status
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND status_id = 2");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    echo json_encode(['error' => 'Booking not found or cannot be closed']);
    exit;
}

if ((int) $end_mileage < (int) $booking['start_mileage']) {
    http_response_code(400);
    echo json_encode(['error' => 'End mileage cannot be less than start mileage']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Update booking with end mileage and mark completed
    $stmt = $pdo->prepare("UPDATE bookings SET end_mileage = ?, status_id = 4 WHERE id = ?");
    $stmt->execute([(int) $end_mileage, $booking_id]);

    // Set vehicle status to free (1)
    $stmt = $pdo->prepare("UPDATE vehicles SET status_id = 1 WHERE id = ?");
    $stmt->execute([$booking['vehicle_id']]);

    $pdo->commit();

    echo json_encode(['success' => 'Trip closed and mileage recorded']);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to close trip: ' . $e->getMessage()]);
}

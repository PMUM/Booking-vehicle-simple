<?php
require_once '../includes/config.php';
session_start();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$vehicle_id = intval($data['vehicle_id'] ?? 0);
$new_name = trim($data['new_name'] ?? '');

if ($vehicle_id <= 0 || $new_name === '') {
    echo json_encode(['success' => false, 'error' => 'Invalid vehicle ID or name']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE vehicles SET vehicle_name = ? WHERE id = ?");
    $stmt->execute([$new_name, $vehicle_id]);
    echo json_encode(['success' => true]);
} catch (PDOException $ex) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $ex->getMessage()]);
}

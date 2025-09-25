<?php
require_once '../includes/config.php';
session_start();

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$vehicle_id = (int) ($data['vehicle_id'] ?? 0);
$field = $data['field'] ?? '';
$value = trim($data['value'] ?? '');

$allowed_fields = ['vehicle_name', 'registration_number'];

if (!$vehicle_id || !in_array($field, $allowed_fields)) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE vehicles SET $field = ? WHERE id = ?");
    $stmt->execute([$value, $vehicle_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

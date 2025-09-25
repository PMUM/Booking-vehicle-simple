<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['vehicle_id'], $data['field'], $data['value'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit();
}

$allowed_fields = ['vehicle_name', 'registration_number'];
if (!in_array($data['field'], $allowed_fields)) {
    echo json_encode(['success' => false, 'error' => 'Field not allowed']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE vehicles SET {$data['field']} = ? WHERE id = ?");
    $stmt->execute([$data['value'], $data['vehicle_id']]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>

<?php
require_once '../includes/config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$kpi = $data['kpi'] ?? '';
$value = $data['value'] ?? null;

if ($kpi !== 'vehicleCount' || !is_int($value) || $value < 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid KPI or value']);
    exit();
}

// Example: storing KPI in a settings table; adjust as per your DB schema.

try {
    $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE name = 'total_vehicles'");
    $stmt->execute([$value]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'DB error: ' . $e->getMessage()]);
}

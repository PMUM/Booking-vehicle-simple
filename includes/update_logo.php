<?php
require_once '../includes/config.php';
session_start();

// Only allow logged-in admins (adjust as needed)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$newLogo = trim($data['logo_text'] ?? '');

if (!$newLogo) {
    echo json_encode(['success' => false, 'error' => 'Logo text cannot be empty']);
    exit();
}

// Save logo text as needed, e.g., in a settings table or config file
try {
    // Example: update in settings table
    $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE name = 'site_logo_text'");
    $stmt->execute([$newLogo]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'DB error: ' . $e->getMessage()]);
}

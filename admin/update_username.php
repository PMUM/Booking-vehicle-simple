<?php
require_once '../includes/config.php';
session_start();

// Ensure AJAX POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SERVER['HTTP_X_REQUESTED_WITH']) ||
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest'
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

// Parse JSON input
$input = json_decode(file_get_contents('php://input'), true);

$originalUsername = trim($input['original_username'] ?? '');
$newUsername = trim($input['new_username'] ?? '');

if (!$originalUsername || !$newUsername) {
    echo json_encode(['success' => false, 'error' => 'Username cannot be empty']);
    exit();
}

// Optionally: add any other username validation like length, format

try {
    // Check if original username exists
    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmtCheck->execute([$originalUsername]);
    $user = $stmtCheck->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'Original username not found']);
        exit();
    }

    // Update username
    $stmtUpdate = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
    $stmtUpdate->execute([$newUsername, $user['id']]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}

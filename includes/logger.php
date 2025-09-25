<?php
require_once 'config.php';

function logActivity($user_id, $action)
{
    global $pdo;

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
    $url = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';

    $stmt = $pdo->prepare("INSERT INTO user_activity_logs (user_id, action, ip_address, user_agent, url) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $action, $ip, substr($user_agent, 0, 255), $url]);
}

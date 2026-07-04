<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$channel_id = $data['channel_id'] ?? 0;
$action = $data['action'] ?? 'subscribe';

$result = toggleSubscription($channel_id, $_SESSION['user_id']);

// Get updated subscriber count
$user = getUserById($channel_id);

echo json_encode([
    'success' => true,
    'subscribed' => $action === 'subscribe',
    'subscriber_count' => $user['total_subscribers']
]);
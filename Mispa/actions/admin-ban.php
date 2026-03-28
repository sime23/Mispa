<?php
/**
 * Admin Ban User Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/AuditLog.php';

header('Content-Type: application/json');

requireAdmin();

$input = json_decode(file_get_contents('php://input'), true);
$userId = intval($input['user_id'] ?? 0);
$reason = trim($input['reason'] ?? '');

if (!$userId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID required.']);
    exit;
}

$currentUser = User::getCurrentUser();
$targetUser = User::getById($userId);

if (!$targetUser) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}

if ($targetUser->id === $currentUser->id) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You cannot ban yourself.']);
    exit;
}

try {
    $targetUser->ban($reason);
    
    // Log the action
    AuditLog::log($currentUser->id, 'user_banned', 'user', $targetUser->id, null, $reason);
    
    echo json_encode(['success' => true, 'message' => 'User banned successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









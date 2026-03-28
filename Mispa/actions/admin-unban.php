<?php
/**
 * Admin Unban User Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/AuditLog.php';

header('Content-Type: application/json');

requireAdmin();

$input = json_decode(file_get_contents('php://input'), true);
$userId = intval($input['user_id'] ?? 0);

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

try {
    $targetUser->unban();
    
    // Log the action
    AuditLog::log($currentUser->id, 'user_unbanned', 'user', $targetUser->id, null, null);
    
    echo json_encode(['success' => true, 'message' => 'User unbanned successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









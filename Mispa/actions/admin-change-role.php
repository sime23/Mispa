<?php
/**
 * Admin Change User Role Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/AuditLog.php';

header('Content-Type: application/json');

requireAdmin();

$input = json_decode(file_get_contents('php://input'), true);
$userId = intval($input['user_id'] ?? 0);
$newRole = $input['role'] ?? '';

if (!$userId || !in_array($newRole, ['user', 'moderator', 'admin'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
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
    echo json_encode(['success' => false, 'message' => 'You cannot change your own role.']);
    exit;
}

try {
    $oldRole = $targetUser->role;
    $targetUser->setRole($newRole);
    
    // Log the action
    AuditLog::log($currentUser->id, 'user_role_changed', 'user', $targetUser->id, $oldRole, $newRole);
    
    echo json_encode(['success' => true, 'message' => 'Role changed successfully.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









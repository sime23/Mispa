<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/AuditLog.php';

// Ensure JSON response
header('Content-Type: application/json');

try {
    requireAdmin();
    
    // Check if it's a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get JSON data
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!isset($data['user_id'])) {
        throw new Exception('User ID is required');
    }
    
    $userId = (int) $data['user_id'];
    $currentUser = User::getCurrentUser();
    
    if (!$currentUser || $currentUser->id === $userId) {
        throw new Exception('You cannot delete your own account');
    }
    
    $userToDelete = User::getById($userId);
    
    if (!$userToDelete) {
        throw new Exception('User not found');
    }
    
    // Delete user
    if ($userToDelete->delete()) {
        // Log action
        AuditLog::log(
            $currentUser->id,
            'user_deleted',
            'user',
            $userId,
            null,
            "Deleted user: {$userToDelete->username}"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'User successfully deleted'
        ]);
    } else {
        throw new Exception('Failed to delete user');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

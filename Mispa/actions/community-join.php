<?php
/**
 * Community Join/Leave Action Handler
 * Handles AJAX requests for joining/leaving communities
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Community.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
startSession();

if (!User::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to join communities.']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$communityId = intval($input['community_id'] ?? 0);
$action = $input['action'] ?? '';

if (!$communityId || !in_array($action, ['join', 'leave'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

$currentUser = User::getCurrentUser();
$community = Community::getById($communityId);

if (!$community) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Community not found.']);
    exit;
}

try {
    if ($action === 'join') {
        $result = $community->join($currentUser->id);
        echo json_encode([
            'success' => true,
            'message' => 'Joined community successfully!',
            'member_count' => $community->member_count
        ]);
    } else {
        $result = $community->leave($currentUser->id);
        echo json_encode([
            'success' => true,
            'message' => 'Left community successfully!',
            'member_count' => $community->member_count
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









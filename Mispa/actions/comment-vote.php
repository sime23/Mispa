<?php
/**
 * Comment Vote Action Handler
 * Handles AJAX voting requests for comments
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Comment.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
startSession();

if (!User::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to vote.']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$commentId = intval($input['id'] ?? 0);
$voteType = intval($input['vote'] ?? 0);

if (!$commentId || !in_array($voteType, [-1, 0, 1])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
    exit;
}

$currentUser = User::getCurrentUser();
$comment = Comment::getById($commentId);

if (!$comment) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Comment not found.']);
    exit;
}

try {
    $result = $comment->vote($currentUser->id, $voteType);
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









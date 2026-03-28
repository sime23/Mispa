<?php
/**
 * Comment Action Handler
 * Handles comment creation via AJAX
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
    echo json_encode(['success' => false, 'message' => 'Please log in to comment.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$postId = intval($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$parentId = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

if (!$postId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Post ID is required.']);
    exit;
}

if (empty($content)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Comment content is required.']);
    exit;
}

$currentUser = User::getCurrentUser();

try {
    $comment = Comment::create($currentUser->id, $postId, $content, $parentId);
    
    if ($comment) {
        echo json_encode([
            'success' => true,
            'message' => 'Comment posted successfully!',
            'comment' => [
                'id' => $comment->id,
                'content' => $comment->content,
                'username' => $currentUser->username,
                'created_at' => $comment->created_at
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create comment.']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









<?php
/**
 * Delete Comment Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Comment.php';
require_once __DIR__ . '/../includes/functions.php';

startSession();

if (!User::isLoggedIn()) {
    setFlashMessage('error', 'Please log in to delete comments.');
    redirect(baseUrl() . '/login.php');
}

$commentId = intval($_GET['id'] ?? 0);

if (!$commentId) {
    setFlashMessage('error', 'Comment not found.');
    redirect(baseUrl() . '/index.php');
}

$currentUser = User::getCurrentUser();
$comment = Comment::getById($commentId);

if (!$comment) {
    setFlashMessage('error', 'Comment not found.');
    redirect(baseUrl() . '/index.php');
}

// Check if user owns the comment
if ($comment->user_id !== $currentUser->id) {
    setFlashMessage('error', 'You can only delete your own comments.');
    redirect(baseUrl() . '/post.php?id=' . $comment->post_id);
}

$postId = $comment->post_id;

try {
    $comment->delete();
    setFlashMessage('success', 'Comment deleted successfully.');
    redirect(baseUrl() . '/post.php?id=' . $postId);
} catch (Exception $e) {
    setFlashMessage('error', 'Failed to delete comment: ' . $e->getMessage());
    redirect(baseUrl() . '/post.php?id=' . $postId);
}









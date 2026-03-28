<?php
/**
 * Delete Post Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Post.php';
require_once __DIR__ . '/../includes/functions.php';

startSession();

if (!User::isLoggedIn()) {
    setFlashMessage('error', 'Please log in to delete posts.');
    redirect(baseUrl() . '/login.php');
}

$postId = intval($_GET['id'] ?? 0);

if (!$postId) {
    setFlashMessage('error', 'Post not found.');
    redirect(baseUrl() . '/index.php');
}

$currentUser = User::getCurrentUser();
$post = Post::getById($postId);

if (!$post) {
    setFlashMessage('error', 'Post not found.');
    redirect(baseUrl() . '/index.php');
}

// Check if user owns the post
if ($post->user_id !== $currentUser->id) {
    setFlashMessage('error', 'You can only delete your own posts.');
    redirect(baseUrl() . '/post.php?id=' . $postId);
}

try {
    $post->delete();
    setFlashMessage('success', 'Post deleted successfully.');
    redirect(baseUrl() . '/index.php');
} catch (Exception $e) {
    setFlashMessage('error', 'Failed to delete post: ' . $e->getMessage());
    redirect(baseUrl() . '/post.php?id=' . $postId);
}









<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Post.php';
require_once __DIR__ . '/classes/Comment.php';

startSession();
$currentUser = User::getCurrentUser();

$postId = intval($_GET['id'] ?? 0);

if (!$postId) {
    setFlashMessage('error', 'Post not found.');
    redirect('./');
}

$post = Post::getById($postId, $currentUser?->id);

if (!$post) {
    setFlashMessage('error', 'Post not found.');
    redirect('./');
}

$pageTitle = truncate($post->title, 50);

// Get nested comments
$comments = $post->getComments();

// Handle comment submission
$commentError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser) {
    $content = trim($_POST['content'] ?? '');
    $parentId = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    
    if (empty($content)) {
        $commentError = 'Comment cannot be empty.';
    } else {
        try {
            Comment::create($currentUser->id, $postId, $content, $parentId);
            // Refresh comments
            $comments = $post->getComments();
            $post->updateCommentCount();
        } catch (Exception $e) {
            $commentError = $e->getMessage();
        }
    }
}

// Recursive function to render comments
function renderComment(Comment $comment, Post $post, ?User $currentUser, int $depth = 0): void {
    $maxDepth = 10;
    $indentClass = $depth > 0 ? 'ml-8 border-l-2 border-mispa-lightgray pl-4' : '';
    ?>
    <div class="comment <?= $indentClass ?>" id="comment-<?= $comment->id ?>">
        <div class="flex items-start space-x-2">
            <!-- Vote Section -->
            <div class="flex flex-col items-center space-y-0.5">
                <button id="upvote-comment-<?= $comment->id ?>" 
                        onclick="vote('comment', <?= $comment->id ?>, <?= $comment->user_vote === 1 ? 0 : 1 ?>, true)"
                        class="vote-arrow <?= $comment->user_vote === 1 ? 'text-mispa-orange' : 'text-gray-500 hover:text-mispa-orange' ?>">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M7.293 4.293a1 1 0 011.414 0l5 5a1 1 0 01-1.414 1.414L10 6.414l-3.293 3.293a1 1 0 01-1.414-1.414l5-5z"/>
                    </svg>
                </button>
                <span id="score-comment-<?= $comment->id ?>" class="text-xs font-bold <?= $comment->user_vote ? ($comment->user_vote === 1 ? 'text-mispa-orange' : 'text-blue-500') : 'text-mispa-text' ?>">
                    <?= formatNumber($comment->score) ?>
                </span>
                <button id="downvote-comment-<?= $comment->id ?>" 
                        onclick="vote('comment', <?= $comment->id ?>, <?= $comment->user_vote === -1 ? 0 : -1 ?>, true)"
                        class="vote-arrow <?= $comment->user_vote === -1 ? 'text-blue-500' : 'text-gray-500 hover:text-blue-500' ?>">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M12.707 15.707a1 1 0 01-1.414 0l-5-5a1 1 0 111.414-1.414L10 13.586l3.293-3.293a1 1 0 111.414 1.414l-5 5z"/>
                    </svg>
                </button>
            </div>
            
            <!-- Comment Content -->
            <div class="flex-1 min-w-0">
                <div class="flex items-center space-x-2 text-xs mb-1">
                    <a href="profile?u=<?= e($comment->username) ?>" class="font-semibold text-mispa-text hover:underline">
                        u/<?= e($comment->username) ?>
                    </a>
                    <span class="text-mispa-muted">•</span>
                    <span class="text-mispa-muted"><?= $comment->getTimeAgo() ?></span>
                </div>
                
                <div class="text-sm text-mispa-text mb-2">
                    <?= parseContent($comment->content) ?>
                </div>
                
                <!-- Comment Actions -->
                <div class="flex items-center space-x-3">
                    <?php if ($currentUser && $depth < $maxDepth): ?>
                        <button onclick="toggleReplyForm(<?= $comment->id ?>)" class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                            </svg>
                            <span>Reply</span>
                        </button>
                    <?php endif; ?>
                    <button class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                        </svg>
                        <span>Share</span>
                    </button>
                    <button class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                        </svg>
                        <span>Save</span>
                    </button>
                    <?php if ($currentUser && $currentUser->id !== $comment->user_id): ?>
                        <button onclick="showReportModal(null, <?= $comment->id ?>)" class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors" title="Report">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-8a2 2 0 012-2h14a2 2 0 012 2v8M3 7h18M3 11h18"/>
                            </svg>
                            <span>Report</span>
                        </button>
                    <?php endif; ?>
                    <?php if ($currentUser && $currentUser->id === $comment->user_id): ?>
                        <button onclick="if(confirm('Delete this comment?')) window.location.href='actions/delete-comment?id=<?= $comment->id ?>'" class="flex items-center space-x-1 text-xs text-red-400 hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Delete</span>
                        </button>
                    <?php endif; ?>
                </div>
                
                <!-- Reply Form -->
                <?php if ($currentUser && $depth < $maxDepth): ?>
                    <div id="reply-form-<?= $comment->id ?>" class="hidden mt-3">
                        <form onsubmit="submitComment(event, this)" class="space-y-2">
                            <input type="hidden" name="post_id" value="<?= $post->id ?>">
                            <input type="hidden" name="parent_id" value="<?= $comment->id ?>">
                            <textarea name="content" rows="3" required
                                      class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-sm text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none"
                                      placeholder="What are your thoughts?"></textarea>
                            <div class="flex justify-end space-x-2">
                                <button type="button" onclick="toggleReplyForm(<?= $comment->id ?>)" class="px-3 py-1.5 text-xs font-medium text-mispa-muted hover:bg-mispa-gray rounded transition-colors">
                                    Cancel
                                </button>
                                <button type="submit" class="px-3 py-1.5 bg-mispa-orange text-white text-xs font-medium rounded hover:bg-orange-600 transition-colors">
                                    Reply
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
                
                <!-- Nested Replies -->
                <?php if (!empty($comment->replies)): ?>
                    <div class="mt-3 space-y-3">
                        <?php foreach ($comment->replies as $reply): ?>
                            <?php renderComment($reply, $post, $currentUser, $depth + 1); ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Post Detail -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden mb-4">
    <div class="flex">
        <!-- Vote Section -->
        <div class="bg-mispa-darker p-2 flex flex-col items-center space-y-1 w-12 flex-shrink-0">
            <button id="upvote-post-<?= $post->id ?>" 
                    onclick="vote('post', <?= $post->id ?>, <?= $post->user_vote === 1 ? 0 : 1 ?>)"
                    class="vote-arrow <?= $post->user_vote === 1 ? 'text-mispa-orange' : 'text-gray-500 hover:text-mispa-orange' ?>">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M7.293 4.293a1 1 0 011.414 0l5 5a1 1 0 01-1.414 1.414L10 6.414l-3.293 3.293a1 1 0 01-1.414-1.414l5-5z"/>
                </svg>
            </button>
            <span id="score-post-<?= $post->id ?>" class="text-sm font-bold <?= $post->user_vote ? ($post->user_vote === 1 ? 'text-mispa-orange' : 'text-blue-500') : 'text-mispa-text' ?>">
                <?= formatNumber($post->score) ?>
            </span>
            <button id="downvote-post-<?= $post->id ?>" 
                    onclick="vote('post', <?= $post->id ?>, <?= $post->user_vote === -1 ? 0 : -1 ?>)"
                    class="vote-arrow <?= $post->user_vote === -1 ? 'text-blue-500' : 'text-gray-500 hover:text-blue-500' ?>">
                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M12.707 15.707a1 1 0 01-1.414 0l-5-5a1 1 0 111.414-1.414L10 13.586l-3.293-3.293a1 1 0 111.414 1.414l-5 5z"/>
                </svg>
            </button>
        </div>
        
        <!-- Content Section -->
        <div class="flex-1 p-4">
            <!-- Meta -->
            <div class="flex items-center space-x-2 text-xs text-mispa-muted mb-2">
                <a href="community?name=<?= e($post->community_name) ?>" class="font-semibold text-mispa-text hover:underline flex items-center">
                    <span class="w-5 h-5 bg-mispa-gray rounded-full flex items-center justify-center mr-1 text-[10px]">r/</span>
                    <?= e($post->community_name) ?>
                </a>
                <span>•</span>
                <span>Posted by</span>
                <a href="profile?u=<?= e($post->username) ?>" class="hover:underline">u/<?= e($post->username) ?></a>
                <span>•</span>
                <span><?= $post->getTimeAgo() ?></span>
            </div>
            
            <!-- Title -->
            <h1 class="text-xl font-semibold text-mispa-text mb-3"><?= e($post->title) ?></h1>
            
            <!-- Content -->
            <?php if ($post->post_type === 'link'): ?>
                <a href="<?= e($post->link_url) ?>" target="_blank" rel="noopener" class="inline-flex items-center text-mispa-orange hover:underline mb-4">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <?= e($post->link_url) ?>
                </a>
            <?php elseif ($post->post_type === 'image' && $post->image_path): ?>
                <div class="mb-4">
                    <img src="<?= baseUrl() ?>/<?= e($post->image_path) ?>" alt="<?= e($post->title) ?>" class="max-h-[600px] w-full object-contain bg-black/20 rounded-lg">
                </div>
            <?php else: ?>
                <div class="text-mispa-text leading-relaxed mb-4">
                    <?= parseContent($post->content) ?>
                </div>
            <?php endif; ?>
            
            <!-- Actions -->
            <div class="flex items-center space-x-4 pt-3 border-t border-mispa-lightgray">
                <span class="flex items-center space-x-1 text-xs text-mispa-muted">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                    <span><?= formatNumber($post->comment_count) ?> Comments</span>
                </span>
                <button class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                    </svg>
                    <span>Share</span>
                </button>
                <button class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                    <span>Save</span>
                </button>
                <?php if ($currentUser && $currentUser->id !== $post->user_id): ?>
                    <button onclick="showReportModal(<?= $post->id ?>, null)" class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors" title="Report">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-8a2 2 0 012-2h14a2 2 0 012 2v8M3 7h18M3 11h18"/>
                        </svg>
                        <span>Report</span>
                    </button>
                <?php endif; ?>
                <?php if ($currentUser && $currentUser->id === $post->user_id): ?>
                    <button onclick="if(confirm('Delete this post?')) window.location.href='actions/delete-post?id=<?= $post->id ?>'" class="flex items-center space-x-1 text-xs text-red-400 hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Delete</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Comments Section -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
    <h3 class="text-lg font-semibold text-mispa-text mb-4">
        <?= formatNumber($post->comment_count) ?> Comments
    </h3>
    
    <?php if ($commentError): ?>
        <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-4">
            <?= e($commentError) ?>
        </div>
    <?php endif; ?>
    
    <!-- Comment Form -->
    <?php if ($currentUser): ?>
        <form method="POST" action="" class="mb-6">
            <textarea name="content" rows="4" required
                      class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none"
                      placeholder="What are your thoughts?"></textarea>
            <div class="flex justify-end mt-2">
                <button type="submit" class="bg-mispa-orange text-white px-4 py-2 rounded-lg font-medium btn-primary">
                    Comment
                </button>
            </div>
        </form>
    <?php else: ?>
        <div class="bg-mispa-gray border border-mispa-lightgray rounded-lg p-4 mb-6 text-center">
            <p class="text-mispa-muted mb-3">Log in or sign up to leave a comment</p>
            <div class="flex justify-center space-x-3">
                <a href="login" class="bg-mispa-orange text-white px-4 py-2 rounded-lg font-medium">Log In</a>
                <a href="register" class="border border-mispa-orange text-mispa-orange px-4 py-2 rounded-lg font-medium hover:bg-mispa-orange hover:text-white transition-colors">Sign Up</a>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Comments List -->
    <div class="space-y-4">
        <?php if (empty($comments)): ?>
            <div class="text-center py-8">
                <svg class="w-12 h-12 text-mispa-muted mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <p class="text-mispa-muted">No comments yet. Be the first to share your thoughts!</p>
            </div>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <?php renderComment($comment, $post, $currentUser); ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









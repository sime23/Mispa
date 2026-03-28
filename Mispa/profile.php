<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Post.php';

startSession();
$currentUser = User::getCurrentUser();

$username = $_GET['u'] ?? '';

if (empty($username)) {
    if ($currentUser) {
        $username = $currentUser->username;
    } else {
        setFlashMessage('error', 'User not found.');
        redirect(baseUrl() . '/index.php');
    }
}

$user = User::getByUsername($username);

if (!$user) {
    setFlashMessage('error', 'User not found.');
    redirect(baseUrl() . '/index.php');
}

$pageTitle = 'u/' . $user->username;

// Get tab
$tab = $_GET['tab'] ?? 'posts';
if (!in_array($tab, ['posts', 'comments', 'communities'])) {
    $tab = 'posts';
}

// Get user's content
$posts = [];
$comments = [];
$joinedCommunities = [];

switch ($tab) {
    case 'posts':
        $posts = $user->getPosts(10);
        break;
    case 'comments':
        $comments = $user->getComments(10);
        break;
    case 'communities':
        $joinedCommunities = $user->getJoinedCommunities();
        break;
}

// Check if viewing own profile
$isOwnProfile = $currentUser && $currentUser->id === $user->id;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Profile Header -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden mb-4">
    <div class="h-32 bg-gradient-to-r from-orange-500 to-red-600"></div>
    
    <div class="px-6 py-4">
        <div class="flex items-start justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-orange-500 to-red-600 border-4 border-mispa-dark -mt-14 flex items-center justify-center text-white text-2xl font-bold">
                    <?= $user->getInitials() ?>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-white">u/<?= e($user->username) ?></h1>
                    <p class="text-sm text-mispa-muted"><?= formatNumber($user->karma) ?> karma • Joined <?= date('M Y', strtotime($user->created_at)) ?></p>
                </div>
            </div>
            
            <?php if ($isOwnProfile): ?>
                <a href="settings" class="px-4 py-2 border border-mispa-muted text-mispa-muted rounded-full text-sm font-medium hover:border-mispa-text hover:text-mispa-text transition-colors">
                    Edit Profile
                </a>
            <?php endif; ?>
        </div>
        
        <?php if ($user->bio): ?>
            <p class="mt-4 text-sm text-mispa-text"><?= e($user->bio) ?></p>
        <?php endif; ?>
    </div>
</div>

<!-- Tabs -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg mb-4">
    <div class="flex items-center px-4 border-b border-mispa-lightgray">
        <a href="profile?u=<?= e($user->username) ?>&tab=posts" class="px-4 py-3 text-sm font-medium border-b-2 transition-colors <?= $tab === 'posts' ? 'text-mispa-orange border-mispa-orange' : 'text-mispa-muted border-transparent hover:text-mispa-text' ?>">
            Posts
        </a>
        <a href="profile?u=<?= e($user->username) ?>&tab=comments" class="px-4 py-3 text-sm font-medium border-b-2 transition-colors <?= $tab === 'comments' ? 'text-mispa-orange border-mispa-orange' : 'text-mispa-muted border-transparent hover:text-mispa-text' ?>">
            Comments
        </a>
        <a href="profile?u=<?= e($user->username) ?>&tab=communities" class="px-4 py-3 text-sm font-medium border-b-2 transition-colors <?= $tab === 'communities' ? 'text-mispa-orange border-mispa-orange' : 'text-mispa-muted border-transparent hover:text-mispa-text' ?>">
            Communities
        </a>
    </div>
</div>

<!-- Content -->
<div class="space-y-4">
    <?php if ($tab === 'posts'): ?>
        <?php if (empty($posts)): ?>
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <h3 class="text-lg font-semibold text-mispa-text mb-2">No posts yet</h3>
                <p class="text-mispa-muted"><?= $isOwnProfile ? 'Create your first post!' : 'This user hasn\'t posted anything yet.' ?></p>
                <?php if ($isOwnProfile): ?>
                    <a href="create-post" class="inline-flex items-center space-x-2 bg-mispa-orange text-white px-4 py-2 rounded-full text-sm font-medium btn-primary mt-4">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Create Post</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <article class="bg-mispa-dark border border-mispa-lightgray rounded-lg post-card overflow-hidden">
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
                        <div class="flex-1 p-3 min-w-0">
                            <!-- Meta -->
                            <div class="flex items-center space-x-2 text-xs text-mispa-muted mb-2">
                                <a href="community?name=<?= e($post->community_name) ?>" class="font-semibold text-mispa-text hover:underline flex items-center">
                                    <span class="w-5 h-5 bg-mispa-gray rounded-full flex items-center justify-center mr-1 text-[10px]">r/</span>
                                    <?= e($post->community_name) ?>
                                </a>
                                <span>•</span>
                                <span><?= $post->getTimeAgo() ?></span>
                            </div>
                            
                            <!-- Title -->
                            <a href="post?id=<?= $post->id ?>" class="block">
                                <h2 class="text-lg font-medium text-mispa-text mb-2 hover:underline"><?= e($post->title) ?></h2>
                            </a>
                            
                            <!-- Content Preview -->
                            <?php if ($post->post_type === 'link'): ?>
                                <a href="<?= e($post->link_url) ?>" target="_blank" rel="noopener" class="inline-flex items-center text-sm text-mispa-orange hover:underline mb-2">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                    <?= e(truncate($post->link_url, 50)) ?>
                                </a>
                            <?php else: ?>
                                <p class="text-sm text-mispa-muted mb-2 line-clamp-3"><?= parseContent($post->getPreview(200)) ?></p>
                            <?php endif; ?>
                            
                            <!-- Actions -->
                            <div class="flex items-center space-x-4 mt-3">
                                <a href="post?id=<?= $post->id ?>" class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                    <span><?= formatNumber($post->comment_count) ?> Comments</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
        
    <?php elseif ($tab === 'comments'): ?>
        <?php if (empty($comments)): ?>
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <h3 class="text-lg font-semibold text-mispa-text mb-2">No comments yet</h3>
                <p class="text-mispa-muted"><?= $isOwnProfile ? 'Join the conversation!' : 'This user hasn\'t commented yet.' ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center space-x-2 text-xs text-mispa-muted mb-2">
                        <span>Commented on</span>
                        <a href="post?id=<?= $comment['post_id'] ?>" class="font-medium text-mispa-text hover:underline"><?= e($comment['post_title']) ?></a>
                        <span>in</span>
                        <a href="community?name=<?= e($comment['community_name']) ?>" class="hover:underline">r/<?= e($comment['community_name']) ?></a>
                        <span>•</span>
                        <span><?= timeAgo($comment['created_at']) ?></span>
                    </div>
                    <div class="text-sm text-mispa-text">
                        <?= parseContent($comment['content']) ?>
                    </div>
                    <div class="flex items-center space-x-4 mt-3">
                        <span class="flex items-center space-x-1 text-xs text-mispa-muted">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                            </svg>
                            <span><?= formatNumber($comment['score']) ?></span>
                        </span>
                        <a href="post?id=<?= $comment['post_id'] ?>#comment-<?= $comment['id'] ?>" class="flex items-center space-x-1 text-xs text-mispa-muted hover:bg-mispa-gray px-2 py-1 rounded transition-colors">
                            <span>View Context</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
    <?php elseif ($tab === 'communities'): ?>
        <?php if (empty($joinedCommunities)): ?>
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <h3 class="text-lg font-semibold text-mispa-text mb-2">No communities yet</h3>
                <p class="text-mispa-muted"><?= $isOwnProfile ? 'Join some communities to see them here!' : 'This user hasn\'t joined any communities yet.' ?></p>
                <?php if ($isOwnProfile): ?>
                    <a href="communities" class="inline-flex items-center space-x-2 bg-mispa-orange text-white px-4 py-2 rounded-full text-sm font-medium btn-primary mt-4">
                        <span>Browse Communities</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($joinedCommunities as $community): ?>
                    <a href="community?name=<?= e($community['name']) ?>" class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-mispa-orange transition-colors">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 rounded-full bg-mispa-gray flex items-center justify-center">
                                <span class="text-lg font-bold text-mispa-text">r/</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-mispa-text truncate">r/<?= e($community['name']) ?></h3>
                                <p class="text-xs text-mispa-muted"><?= formatNumber($community['member_count']) ?> members</p>
                            </div>
                        </div>
                        <?php if ($community['description']): ?>
                            <p class="mt-2 text-sm text-mispa-muted line-clamp-2"><?= e($community['description']) ?></p>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









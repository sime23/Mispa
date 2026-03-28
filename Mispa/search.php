<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Post.php';
require_once __DIR__ . '/classes/Community.php';

startSession();
$currentUser = User::getCurrentUser();

$query = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'posts';

if (!in_array($type, ['posts', 'communities'])) {
    $type = 'posts';
}

$pageTitle = 'Search';

$results = [];
$communities = [];

if (!empty($query)) {
    $pageTitle = 'Search: ' . $query;
    
    if ($type === 'posts') {
        $results = Post::search($query, 25, 0, $currentUser?->id);
    } else {
        $communities = Community::search($query, 25);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <!-- Search Header -->
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6 mb-4">
        <h1 class="text-xl font-bold text-white mb-4">Search Mispa</h1>
        
        <form action="search" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input type="text" name="q" value="<?= e($query) ?>" 
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 pl-10 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="Search posts, communities...">
                <svg class="w-5 h-5 text-mispa-muted absolute left-3 top-1/2 transform -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <select name="type" class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text focus:outline-none focus:border-mispa-orange transition-colors">
                <option value="posts" <?= $type === 'posts' ? 'selected' : '' ?>>Posts</option>
                <option value="communities" <?= $type === 'communities' ? 'selected' : '' ?>>Communities</option>
            </select>
            <button type="submit" class="bg-mispa-orange text-white px-6 py-3 rounded-lg font-medium btn-primary">
                Search
            </button>
        </form>
    </div>
    
    <!-- Results -->
    <?php if (!empty($query)): ?>
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-mispa-text">
                <?php if ($type === 'posts'): ?>
                    Posts matching "<?= e($query) ?>"
                <?php else: ?>
                    Communities matching "<?= e($query) ?>"
                <?php endif; ?>
            </h2>
            <p class="text-sm text-mispa-muted">
                <?php if ($type === 'posts'): ?>
                    <?= count($results) ?> result<?= count($results) !== 1 ? 's' : '' ?> found
                <?php else: ?>
                    <?= count($communities) ?> result<?= count($communities) !== 1 ? 's' : '' ?> found
                <?php endif; ?>
            </p>
        </div>
        
        <?php if ($type === 'posts'): ?>
            <?php if (empty($results)): ?>
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                    <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <h3 class="text-lg font-semibold text-mispa-text mb-2">No results found</h3>
                    <p class="text-mispa-muted">Try different keywords or check your spelling.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($results as $post): ?>
                        <article class="bg-mispa-dark border border-mispa-lightgray rounded-lg post-card overflow-hidden" id="post-<?= $post->id ?>">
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
                                        <span>Posted by</span>
                                        <a href="profile?u=<?= e($post->username) ?>" class="hover:underline">u/<?= e($post->username) ?></a>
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
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <?php if (empty($communities)): ?>
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                    <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <h3 class="text-lg font-semibold text-mispa-text mb-2">No communities found</h3>
                    <p class="text-mispa-muted">Try different keywords or check your spelling.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($communities as $community): ?>
                        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-mispa-orange transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 rounded-full bg-mispa-gray flex items-center justify-center">
                                        <span class="text-lg font-bold text-mispa-text">r/</span>
                                    </div>
                                    <div>
                                        <a href="community?name=<?= e($community['name']) ?>" class="font-semibold text-mispa-text hover:underline">r/<?= e($community['name']) ?></a>
                                        <p class="text-xs text-mispa-muted"><?= formatNumber($community['member_count']) ?> members</p>
                                    </div>
                                </div>
                                <?php if ($currentUser): ?>
                                    <?php 
                                    $comm = Community::getById($community['id']);
                                    $isMember = $comm->isMember($currentUser->id);
                                    ?>
                                    <button onclick="toggleCommunityMembership(<?= $community['id'] ?>, this)" 
                                            class="px-4 py-1.5 rounded-full text-xs font-medium transition-colors <?= $isMember ? 'border border-mispa-muted text-mispa-muted' : 'bg-mispa-orange text-white' ?>">
                                        <?= $isMember ? 'Leave' : 'Join' ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php if ($community['description']): ?>
                                <p class="mt-3 text-sm text-mispa-muted line-clamp-2"><?= e($community['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php else: ?>
        <!-- Empty State -->
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
            <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <h3 class="text-lg font-semibold text-mispa-text mb-2">Start Searching</h3>
            <p class="text-mispa-muted">Enter keywords above to find posts and communities.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Community.php';
require_once __DIR__ . '/classes/Post.php';

startSession();
$currentUser = User::getCurrentUser();


$communityName = $_GET['name'] ?? '';

if (empty($communityName)) {
    setFlashMessage('error', 'Community not found.');
    redirect(baseUrl() . '/index.php');
}

$community = Community::getByName($communityName);

if (!$community) {
    setFlashMessage('error', 'Community not found.');
    redirect(baseUrl() . '/index.php');
}

$pageTitle = $community->getDisplayName();

// Get sort parameter
$sort = $_GET['sort'] ?? 'hot';
if (!in_array($sort, ['hot', 'new', 'top'])) {
    $sort = 'hot';
}

// Get page for pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

// Get posts
$posts = $community->getPosts($sort, $limit, $offset, $currentUser?->id);

// Check membership
$isMember = $currentUser ? $community->isMember($currentUser->id) : false;

// Get total posts count
$db = getDB();
$stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE community_id = ?");
$stmt->execute([$community->id]);
$totalPosts = $stmt->fetchColumn();
$totalPages = ceil($totalPosts / $limit);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Community Header -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden mb-4">
    <?php if ($community->banner_url): ?>
        <div class="h-32 bg-cover bg-center" style="background-image: url('<?= e($community->banner_url) ?>')"></div>
    <?php else: ?>
        <div class="h-24 bg-gradient-to-r from-orange-500 to-red-600"></div>
    <?php endif; ?>
    
    <div class="px-6 py-4">
        <div class="flex items-start justify-between">
            <div class="flex items-center space-x-4">
                <?php if ($community->icon_url): ?>
                    <img src="<?= e($community->icon_url) ?>" alt="<?= e($community->name) ?>" class="w-16 h-16 rounded-full border-4 border-mispa-dark -mt-12">
                <?php else: ?>
                    <div class="w-16 h-16 rounded-full bg-mispa-gray border-4 border-mispa-dark -mt-12 flex items-center justify-center">
                        <span class="text-2xl font-bold text-mispa-text">r/</span>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl font-bold text-white"><?= e($community->getDisplayName()) ?></h1>
                    <p class="text-sm text-mispa-muted"><?= formatNumber($community->member_count) ?> members</p>
                </div>
            </div>
            
            <?php if ($currentUser): ?>
                <button onclick="toggleCommunityMembership(<?= $community->id ?>, this)" 
                        class="px-6 py-2 rounded-full font-medium text-sm transition-colors <?= $isMember ? 'border border-mispa-muted text-mispa-muted hover:border-red-500 hover:text-red-500' : 'bg-mispa-orange text-white hover:bg-orange-600' ?>">
                    <?= $isMember ? 'Leave' : 'Join' ?>
                </button>
            <?php else: ?>
                <a href="login" class="px-6 py-2 rounded-full font-medium text-sm bg-mispa-orange text-white hover:bg-orange-600 transition-colors">
                    Join
                </a>
            <?php endif; ?>
        </div>
        
        <?php if ($community->description): ?>
            <p class="mt-4 text-sm text-mispa-text"><?= e($community->description) ?></p>
        <?php endif; ?>
        
        <div class="flex items-center space-x-4 mt-4 text-xs text-mispa-muted">
            <span>Created <?= date('M j, Y', strtotime($community->created_at)) ?></span>
        </div>
    </div>
</div>

<!-- Sort Tabs -->
<div class="bg-mispa-dark border border-mispa-lightgray rounded-lg mb-4">
    <div class="flex items-center px-4 py-2 space-x-1">
        <a href="community?name=<?= e($community->name) ?>&sort=hot" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'hot' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
            </svg>
            <span>Hot</span>
        </a>
        <a href="community?name=<?= e($community->name) ?>&sort=new" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'new' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>New</span>
        </a>
        <a href="community?name=<?= e($community->name) ?>&sort=top" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'top' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
            </svg>
            <span>Top</span>
        </a>
    </div>
</div>

<!-- Create Post Box -->
<?php if ($currentUser): ?>
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-3 mb-4">
        <div class="flex items-center space-x-3">
            <?= getAvatarHtml($currentUser->avatar_url, $currentUser->username, 'sm') ?>
            <a href="create-post?community=<?= e($community->name) ?>" class="flex-1 bg-mispa-gray hover:bg-mispa-lightgray border border-mispa-lightgray rounded-full px-4 py-2 text-sm text-mispa-muted transition-colors">
                Create Post
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- Posts Feed -->
<div class="space-y-4">
    <?php if (empty($posts)): ?>
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
            <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
            </svg>
            <h3 class="text-lg font-semibold text-mispa-text mb-2">No posts yet</h3>
            <p class="text-mispa-muted mb-4">Be the first to post in this community!</p>
            <?php if ($currentUser): ?>
                <a href="create-post?community=<?= e($community->name) ?>" class="inline-flex items-center space-x-2 bg-mispa-orange text-white px-4 py-2 rounded-full text-sm font-medium btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Create Post</span>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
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
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="flex justify-center items-center space-x-2 mt-6">
                <?php if ($page > 1): ?>
                    <a href="community?name=<?= e($community->name) ?>&sort=<?= $sort ?>&page=<?= $page - 1 ?>" class="px-4 py-2 bg-mispa-dark border border-mispa-lightgray rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        Previous
                    </a>
                <?php endif; ?>
                
                <span class="text-mispa-muted">Page <?= $page ?> of <?= $totalPages ?></span>
                
                <?php if ($page < $totalPages): ?>
                    <a href="community?name=<?= e($community->name) ?>&sort=<?= $sort ?>&page=<?= $page + 1 ?>" class="px-4 py-2 bg-mispa-dark border border-mispa-lightgray rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









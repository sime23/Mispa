<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Community.php';

startSession();
$currentUser = User::getCurrentUser();

$pageTitle = 'Communities';

$sort = $_GET['sort'] ?? 'members';
if (!in_array($sort, ['members', 'new', 'name'])) {
    $sort = 'members';
}

$communities = Community::getAll($sort, 50);

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <!-- Header -->
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6 mb-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-white mb-2">Communities</h1>
                <p class="text-mispa-muted">Discover and join communities that interest you.</p>
            </div>
            <?php if ($currentUser): ?>
                <a href="create-community" class="bg-mispa-orange text-white px-4 py-2 rounded-full text-sm font-medium btn-primary flex items-center space-x-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Create Community</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Sort Tabs -->
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg mb-4">
        <div class="flex items-center px-4 py-2 space-x-1">
            <a href="communities?sort=members" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'members' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span>Most Members</span>
            </a>
            <a href="communities?sort=new" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'new' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Newest</span>
            </a>
            <a href="communities?sort=name" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-sm font-medium transition-colors <?= $sort === 'name' ? 'bg-mispa-gray text-mispa-orange' : 'text-mispa-muted hover:bg-mispa-gray hover:text-mispa-text' ?>">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                </svg>
                <span>Name</span>
            </a>
        </div>
    </div>
    
    <!-- Communities Grid -->
    <?php if (empty($communities)): ?>
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
            <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            <h3 class="text-lg font-semibold text-mispa-text mb-2">No communities yet</h3>
            <p class="text-mispa-muted mb-4">Be the first to create a community!</p>
            <?php if ($currentUser): ?>
                <a href="create-community" class="inline-flex items-center space-x-2 bg-mispa-orange text-white px-4 py-2 rounded-full text-sm font-medium btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Create Community</span>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($communities as $community): ?>
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-mispa-orange transition-colors">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center space-x-3">
                            <?php if ($community['icon_url']): ?>
                                <img src="<?= e($community['icon_url']) ?>" alt="<?= e($community['name']) ?>" class="w-12 h-12 rounded-full">
                            <?php else: ?>
                                <div class="w-12 h-12 rounded-full bg-mispa-gray flex items-center justify-center">
                                    <span class="text-lg font-bold text-mispa-text">r/</span>
                                </div>
                            <?php endif; ?>
                            <div class="flex-1 min-w-0">
                                <a href="community?name=<?= e($community['name']) ?>" class="font-semibold text-mispa-text hover:underline block truncate">r/<?= e($community['name']) ?></a>
                                <p class="text-xs text-mispa-muted"><?= formatNumber($community['member_count']) ?> members</p>
                            </div>
                        </div>
                        <?php if ($currentUser): ?>
                            <?php 
                            $comm = Community::getById($community['id']);
                            $isMember = $comm->isMember($currentUser->id);
                            ?>
                            <button onclick="toggleCommunityMembership(<?= $community['id'] ?>, this)" 
                                    class="px-4 py-1.5 rounded-full text-xs font-medium transition-colors <?= $isMember ? 'border border-mispa-muted text-mispa-muted hover:border-red-500 hover:text-red-500' : 'bg-mispa-orange text-white hover:bg-orange-600' ?>">
                                <?= $isMember ? 'Leave' : 'Join' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if ($community['description']): ?>
                        <p class="mt-3 text-sm text-mispa-muted line-clamp-2"><?= e($community['description']) ?></p>
                    <?php endif; ?>
                    <div class="mt-3 pt-3 border-t border-mispa-lightgray flex items-center justify-between text-xs text-mispa-muted">
                        <span>Created <?= date('M Y', strtotime($community['created_at'])) ?></span>
                        <a href="community?name=<?= e($community['name']) ?>" class="text-mispa-orange hover:underline">View Community →</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









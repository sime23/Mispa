<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Community.php';

startSession();
$currentUser = User::getCurrentUser();

$pageTitle = 'Create Community';

// Redirect if not logged in
if (!$currentUser) {
    setFlashMessage('error', 'Please log in to create a community.');
    redirect(baseUrl() . '/login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($name)) {
        $error = 'Please enter a community name.';
    } elseif (empty($description)) {
        $error = 'Please enter a description.';
    } else {
        try {
            $community = Community::create($name, $description, $currentUser->id);
            
            if ($community) {
                setFlashMessage('success', 'Community created successfully!');
                redirect(baseUrl() . '/community.php?name=' . $community->name);
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-mispa-orange rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white mb-2">Create a Community</h1>
            <p class="text-mispa-muted">Start a new community and invite others to join.</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-6">
            <!-- Community Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-mispa-text mb-2">Community Name</label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 transform -translate-y-1/2 text-mispa-muted">r/</span>
                    <input type="text" id="name" name="name" required 
                           class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 pl-8 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                           placeholder="communityname"
                           value="<?= e($_POST['name'] ?? '') ?>"
                           pattern="[a-z0-9_]{3,50}"
                           title="3-50 lowercase characters, numbers, and underscores only">
                </div>
                <p class="text-xs text-mispa-muted mt-1">3-50 characters, lowercase letters, numbers, and underscores only. This cannot be changed later.</p>
            </div>
            
            <!-- Description -->
            <div>
                <label for="description" class="block text-sm font-medium text-mispa-text mb-2">Description</label>
                <textarea id="description" name="description" rows="4" required maxlength="500"
                          class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none transition-colors"
                          placeholder="What is this community about?"><?= e($_POST['description'] ?? '') ?></textarea>
                <p class="text-xs text-mispa-muted mt-1">Maximum 500 characters</p>
            </div>
            
            <!-- Guidelines -->
            <div class="bg-mispa-gray rounded-lg p-4">
                <h3 class="text-sm font-semibold text-mispa-text mb-2">Community Guidelines</h3>
                <ul class="text-xs text-mispa-muted space-y-1">
                    <li>• Be respectful and inclusive</li>
                    <li>• No spam or self-promotion</li>
                    <li>• Keep content relevant to the community topic</li>
                    <li>• Follow our Terms of Service</li>
                </ul>
            </div>
            
            <!-- Submit Buttons -->
            <div class="flex items-center justify-between pt-4 border-t border-mispa-lightgray">
                <a href="<?= baseUrl() ?>/communities.php" class="text-mispa-muted hover:text-mispa-text transition-colors">Cancel</a>
                <div class="flex space-x-3">
                    <button type="submit" class="bg-mispa-orange text-white px-6 py-2 rounded-lg font-medium btn-primary">
                        Create Community
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









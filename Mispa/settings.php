<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';

startSession();
$currentUser = User::getCurrentUser();

$pageTitle = 'Settings';

// Redirect if not logged in
if (!$currentUser) {
    setFlashMessage('error', 'Please log in to access settings.');
    redirect('login');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim($_POST['bio'] ?? '');
    
    try {
        $currentUser->updateProfile($bio);
        $success = 'Profile updated successfully!';
        
        // Refresh user data
        $currentUser = User::getById($currentUser->id);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6">
        <h1 class="text-2xl font-bold text-white mb-6">Settings</h1>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="bg-green-500/10 border border-green-500 text-green-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <?= e($success) ?>
            </div>
        <?php endif; ?>
        
        <!-- Profile Section -->
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-mispa-text mb-4">Profile Information</h2>
            
            <form method="POST" action="" class="space-y-6">
                <!-- Avatar -->
                <div class="flex items-center space-x-4">
                    <?= getAvatarHtml($currentUser->avatar_url, $currentUser->username, 'lg') ?>
                    <div>
                        <p class="text-sm font-medium text-mispa-text">Profile Picture</p>
                        <p class="text-xs text-mispa-muted">Avatar upload coming soon</p>
                    </div>
                </div>
                
                <!-- Username (read-only) -->
                <div>
                    <label class="block text-sm font-medium text-mispa-text mb-2">Username</label>
                    <input type="text" value="<?= e($currentUser->username) ?>" disabled
                           class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-muted cursor-not-allowed">
                    <p class="text-xs text-mispa-muted mt-1">Username cannot be changed</p>
                </div>
                
                <!-- Email (read-only) -->
                <div>
                    <label class="block text-sm font-medium text-mispa-text mb-2">Email</label>
                    <input type="email" value="<?= e($currentUser->email) ?>" disabled
                           class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-muted cursor-not-allowed">
                </div>
                
                <!-- Bio -->
                <div>
                    <label for="bio" class="block text-sm font-medium text-mispa-text mb-2">Bio</label>
                    <textarea id="bio" name="bio" rows="4" maxlength="500"
                              class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none transition-colors"
                              placeholder="Tell us about yourself..."><?= e($currentUser->bio ?? '') ?></textarea>
                    <p class="text-xs text-mispa-muted mt-1">Maximum 500 characters</p>
                </div>
                
                <!-- Submit -->
                <div class="flex justify-end">
                    <button type="submit" class="bg-mispa-orange text-white px-6 py-2 rounded-lg font-medium btn-primary">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Account Stats -->
        <div class="border-t border-mispa-lightgray pt-6 mb-8">
            <h2 class="text-lg font-semibold text-mispa-text mb-4">Account Statistics</h2>
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-mispa-gray rounded-lg p-4 text-center">
                    <p class="text-2xl font-bold text-mispa-orange"><?= formatNumber($currentUser->karma) ?></p>
                    <p class="text-xs text-mispa-muted">Karma</p>
                </div>
                <div class="bg-mispa-gray rounded-lg p-4 text-center">
                    <p class="text-2xl font-bold text-mispa-orange">
                        <?php
                        $db = getDB();
                        $stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
                        $stmt->execute([$currentUser->id]);
                        echo formatNumber((int)$stmt->fetchColumn());
                        ?>
                    </p>
                    <p class="text-xs text-mispa-muted">Posts</p>
                </div>
                <div class="bg-mispa-gray rounded-lg p-4 text-center">
                    <p class="text-2xl font-bold text-mispa-orange">
                        <?php
                        $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?");
                        $stmt->execute([$currentUser->id]);
                        echo formatNumber((int)$stmt->fetchColumn());
                        ?>
                    </p>
                    <p class="text-xs text-mispa-muted">Comments</p>
                </div>
            </div>
        </div>
        
        <!-- Account Info -->
        <div class="border-t border-mispa-lightgray pt-6">
            <h2 class="text-lg font-semibold text-mispa-text mb-4">Account Information</h2>
            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-mispa-muted">Member Since</span>
                    <span class="text-mispa-text"><?= date('F j, Y', strtotime($currentUser->created_at)) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-mispa-muted">User ID</span>
                    <span class="text-mispa-text">#<?= $currentUser->id ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









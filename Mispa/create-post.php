<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/classes/Post.php';
require_once __DIR__ . '/classes/Community.php';

startSession();
$currentUser = User::getCurrentUser();

$pageTitle = 'Create Post';

// Redirect if not logged in
if (!$currentUser) {
    setFlashMessage('error', 'Please log in to create a post.');
    redirect('login');
}

$error = '';
$communities = Community::getAll('name', 100);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $communityId = intval($_POST['community_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $linkUrl = trim($_POST['link_url'] ?? '');
    $postType = $_POST['post_type'] ?? 'text';
    
    // Auto-detect image if one was uploaded, bypassing the form tab value.
    // This provides a fallback in case the frontend CSS/JS breaks and the user just uses the file input.
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $postType = 'image';
    }
    
    if (!$communityId) {
        $error = 'Please select a community.';
    } elseif (empty($title)) {
        $error = 'Please enter a title.';
    } elseif ($postType === 'link' && empty($linkUrl)) {
        $error = 'Please enter a URL for link posts.';
    } elseif ($postType === 'text' && empty($content)) {
        $error = 'Please enter content for text posts.';
    } else {
        try {
            $imagePath = null;
            if ($postType === 'image' && isset($_FILES['image'])) {
                $imagePath = uploadImage($_FILES['image']);
                if (!$imagePath) {
                    throw new Exception("Failed to upload image. Please try again.");
                }
            }
            
            $post = Post::create(
                $currentUser->id,
                $communityId,
                $title,
                $postType === 'text' ? $content : null,
                $postType === 'link' ? $linkUrl : null,
                $imagePath
            );
            
            if ($post) {
                setFlashMessage('success', 'Post created successfully!');
                redirect('post?id=' . $post->id);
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
        <h1 class="text-xl font-bold text-white mb-6">Create a Post</h1>
        
        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <?= e($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
            <!-- Community Selection -->
            <div>
                <label for="community_id" class="block text-sm font-medium text-mispa-text mb-2">Choose a community</label>
                <select id="community_id" name="community_id" required
                        class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text focus:outline-none focus:border-mispa-orange transition-colors">
                    <option value="">Select a community</option>
                    <?php foreach ($communities as $community): ?>
                        <option value="<?= $community['id'] ?>" <?= ($_POST['community_id'] ?? '') == $community['id'] ? 'selected' : '' ?>>
                            r/<?= e($community['name']) ?> (<?= formatNumber($community['member_count']) ?> members)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Post Type Tabs -->
            <div class="flex border-b border-mispa-lightgray">
                <button type="button" onclick="setPostType('text')" id="tab-text" 
                        class="flex-1 py-3 text-sm font-medium text-mispa-orange border-b-2 border-mispa-orange transition-colors">
                    <span class="flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Text</span>
                    </span>
                </button>
                <button type="button" onclick="setPostType('link')" id="tab-link" 
                        class="flex-1 py-3 text-sm font-medium text-mispa-muted border-b-2 border-transparent hover:text-mispa-text transition-colors">
                    <span class="flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                        </svg>
                        <span>Link</span>
                    </span>
                </button>
                <button type="button" onclick="setPostType('image')" id="tab-image" 
                        class="flex-1 py-3 text-sm font-medium text-mispa-muted border-b-2 border-transparent hover:text-mispa-text transition-colors">
                    <span class="flex items-center justify-center space-x-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Image</span>
                    </span>
                </button>

            </div>
            
            <input type="hidden" name="post_type" id="post_type" value="text">
            
            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-mispa-text mb-2">Title</label>
                <input type="text" id="title" name="title" required maxlength="300"
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="What's on your mind?"
                       value="<?= e($_POST['title'] ?? '') ?>">
                <p class="text-xs text-mispa-muted mt-1">Maximum 300 characters</p>
            </div>
            
            <!-- Text Content -->
            <div id="text-content-field" style="display: block;">
                <label for="content" class="block text-sm font-medium text-mispa-text mb-2">Content</label>
                <textarea id="content" name="content" rows="8"
                          class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none transition-colors"
                          placeholder="Write your post content here..."><?= e($_POST['content'] ?? '') ?></textarea>
            </div>
            
            <!-- Link URL -->
            <div id="link-content-field" class="hidden" style="display: none;">
                <label for="link_url" class="block text-sm font-medium text-mispa-text mb-2">URL</label>
                <input type="url" id="link_url" name="link_url"
                       class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-3 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors"
                       placeholder="https://example.com"
                       value="<?= e($_POST['link_url'] ?? '') ?>">
            </div>
            
            <!-- Image Upload -->
            <div id="image-content-field" class="hidden" style="display: none;">
                <label for="image" class="block text-sm font-medium text-mispa-text mb-2">Upload Image</label>
                <div class="border-2 border-dashed border-mispa-lightgray rounded-lg p-8 text-center hover:border-mispa-orange transition-colors cursor-pointer" onclick="document.getElementById('image').click()">
                    <input type="file" id="image" name="image" accept="image/*" class="hidden" onchange="previewImage(this)">
                    <div id="image-placeholder">
                        <svg class="w-12 h-12 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-mispa-text font-medium">Click to upload or drag and drop</p>
                        <p class="text-xs text-mispa-muted mt-2">PNG, JPG, GIF, WEBP up to 5MB</p>
                    </div>
                    <div id="image-preview-container" class="hidden">
                        <img id="image-preview" src="#" alt="Preview" class="max-h-64 mx-auto rounded-lg mb-4">
                        <button type="button" onclick="removeImage(event)" class="text-sm text-red-500 hover:text-red-400 font-medium">Remove image</button>
                    </div>
                </div>
            </div>

            
            <!-- Submit Buttons -->
            <div class="flex items-center justify-between pt-4 border-t border-mispa-lightgray">
                <a href="/" class="text-mispa-muted hover:text-mispa-text transition-colors">Cancel</a>
                <div class="flex space-x-3">
                    <button type="submit" class="bg-mispa-orange text-white px-6 py-2 rounded-lg font-medium btn-primary">
                        Post
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function setPostType(type) {
    document.getElementById('post_type').value = type;
    
    // Update tabs
    const textTab = document.getElementById('tab-text');
    const linkTab = document.getElementById('tab-link');
    const imageTab = document.getElementById('tab-image');
    
    [textTab, linkTab, imageTab].forEach(tab => {
        tab.classList.remove('text-mispa-orange', 'border-mispa-orange');
        tab.classList.add('text-mispa-muted', 'border-transparent');
    });
    
    const activeTab = document.getElementById('tab-' + type);
    activeTab.classList.add('text-mispa-orange', 'border-mispa-orange');
    activeTab.classList.remove('text-mispa-muted', 'border-transparent');
    
    // Update fields visibility using inline styles for resilience
    document.getElementById('text-content-field').style.display = (type === 'text') ? 'block' : 'none';
    document.getElementById('link-content-field').style.display = (type === 'link') ? 'block' : 'none';
    document.getElementById('image-content-field').style.display = (type === 'image') ? 'block' : 'none';
    
    // Also toggle the hidden class for good measure
    document.getElementById('text-content-field').classList.toggle('hidden', type !== 'text');
    document.getElementById('link-content-field').classList.toggle('hidden', type !== 'link');
    document.getElementById('image-content-field').classList.toggle('hidden', type !== 'image');
    
    document.getElementById('content').required = (type === 'text');
    document.getElementById('link_url').required = (type === 'link');
    document.getElementById('image').required = (type === 'image');
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('image-preview').src = e.target.result;
            document.getElementById('image-preview-container').classList.remove('hidden');
            document.getElementById('image-placeholder').classList.add('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function removeImage(e) {
    e.stopPropagation();
    document.getElementById('image').value = '';
    document.getElementById('image-preview-container').classList.add('hidden');
    document.getElementById('image-placeholder').classList.remove('hidden');
}


// Initialize based on any previously selected type
<?php if (($_POST['post_type'] ?? '') === 'link'): ?>
setPostType('link');
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>









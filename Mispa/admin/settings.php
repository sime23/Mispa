<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/SiteSettings.php';
require_once __DIR__ . '/../classes/AuditLog.php';

requireAdmin();

$pageTitle = 'Site Settings';
$currentUser = User::getCurrentUser();

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Update settings
        SiteSettings::set('site_name', $_POST['site_name'] ?? 'Mispa', $currentUser->id);
        SiteSettings::set('site_description', $_POST['site_description'] ?? '', $currentUser->id);
        SiteSettings::set('accent_color', $_POST['accent_color'] ?? '#FF4500', $currentUser->id);
        SiteSettings::set('maintenance_mode', isset($_POST['maintenance_mode']) ? 1 : 0, $currentUser->id);
        SiteSettings::set('allow_registration', isset($_POST['allow_registration']) ? 1 : 0, $currentUser->id);
        SiteSettings::set('posts_per_page', intval($_POST['posts_per_page'] ?? 25), $currentUser->id);
        SiteSettings::set('contact_email', $_POST['contact_email'] ?? '', $currentUser->id);
        
        // Log the action
        AuditLog::log($currentUser->id, 'settings_updated', 'setting', null, null, 'Multiple settings updated');
        
        $success = 'Settings saved successfully!';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get current settings
$settings = SiteSettings::getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mispa: {
                            orange: '<?= e($settings['accent_color']['value'] ?? '#FF4500') ?>',
                            dark: '#1A1A1B',
                            darker: '#000000',
                            gray: '#272729',
                            lightgray: '#343536',
                            text: '#D7DADC',
                            muted: '#818384'
                        }
                    }
                }
            }
        };
        const MISPA_BASE_URL = '<?= baseUrl() ?>';
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #000000; color: #D7DADC; }
        .admin-sidebar { min-height: calc(100vh - 48px); }
    </style>
</head>
<body class="min-h-screen">
    <!-- Admin Navigation -->
    <nav class="bg-mispa-darker border-b border-mispa-lightgray sticky top-0 z-50">
        <div class="px-4">
            <div class="flex items-center justify-between h-12">
                <div class="flex items-center space-x-4">
                    <a href="<?= baseUrl() ?>/admin/" class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-mispa-orange rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 0a10 10 0 1010 10A10 10 0 0010 0zm5.17 6.44a1.35 1.35 0 11-1.35-1.35 1.35 1.35 0 011.35 1.35z"/>
                            </svg>
                        </div>
                        <span class="text-lg font-bold text-white">Admin<span class="text-mispa-orange">Panel</span></span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="<?= baseUrl() ?>/" class="text-sm text-mispa-muted hover:text-white transition-colors">View Site</a>
                    <span class="text-mispa-muted">|</span>
                    <span class="text-sm text-mispa-text"><?= e($currentUser->username) ?></span>
                    <a href="<?= baseUrl() ?>/logout.php" class="text-sm text-red-400 hover:text-red-300 transition-colors">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-mispa-dark border-r border-mispa-lightgray admin-sidebar flex-shrink-0">
            <div class="p-4">
                <nav class="space-y-1">
                    <a href="<?= baseUrl() ?>/admin/dashboard.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?= baseUrl() ?>/admin/users.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <span>User Management</span>
                    </a>
                    <a href="<?= baseUrl() ?>/admin/settings.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-mispa-orange/20 text-mispa-orange border border-mispa-orange/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Site Settings</span>
                    </a>
                    <a href="<?= baseUrl() ?>/admin/audit-log.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>Audit Log</span>
                    </a>
                    <div class="pt-4 border-t border-mispa-lightgray">
                        <span class="px-3 text-xs font-semibold text-mispa-muted uppercase tracking-wider">Moderation</span>
                    </div>
                    <a href="<?= baseUrl() ?>/mod/queue.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Report Queue</span>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6">
            <h1 class="text-2xl font-bold text-white mb-6">Site Settings</h1>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500 text-green-400 px-4 py-3 rounded-lg mb-6">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500 text-red-400 px-4 py-3 rounded-lg mb-6">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="max-w-2xl space-y-6">
                <!-- General Settings -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">General Settings</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-mispa-text mb-2">Site Name</label>
                            <input type="text" name="site_name" value="<?= e($settings['site_name']['value'] ?? 'Mispa') ?>"
                                   class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-mispa-text mb-2">Site Description</label>
                            <textarea name="site_description" rows="2"
                                      class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange resize-none"><?= e($settings['site_description']['value'] ?? '') ?></textarea>
                            <p class="text-xs text-mispa-muted mt-1">Used for SEO meta description</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-mispa-text mb-2">Contact Email</label>
                            <input type="email" name="contact_email" value="<?= e($settings['contact_email']['value'] ?? '') ?>"
                                   class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        </div>
                    </div>
                </div>

                <!-- Appearance -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">Appearance</h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-mispa-text mb-2">Accent Color</label>
                            <div class="flex items-center space-x-3">
                                <input type="color" name="accent_color" value="<?= e($settings['accent_color']['value'] ?? '#FF4500') ?>"
                                       class="w-12 h-10 rounded bg-transparent border border-mispa-lightgray cursor-pointer">
                                <input type="text" value="<?= e($settings['accent_color']['value'] ?? '#FF4500') ?>" readonly
                                       class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-mispa-text w-32">
                            </div>
                            <p class="text-xs text-mispa-muted mt-1">Primary color used throughout the site</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-mispa-text mb-2">Posts Per Page</label>
                            <input type="number" name="posts_per_page" value="<?= e($settings['posts_per_page']['value'] ?? 25) ?>" min="5" max="100"
                                   class="w-32 bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        </div>
                    </div>
                </div>

                <!-- Site Options -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-6">
                    <h2 class="text-lg font-semibold text-white mb-4">Site Options</h2>
                    
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-mispa-text">Maintenance Mode</p>
                                <p class="text-xs text-mispa-muted">Only admins can access the site when enabled</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="maintenance_mode" class="sr-only peer" <?= ($settings['maintenance_mode']['value'] ?? false) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-mispa-gray peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-mispa-orange"></div>
                            </label>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-mispa-text">Allow Registration</p>
                                <p class="text-xs text-mispa-muted">Allow new users to register</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="allow_registration" class="sr-only peer" <?= ($settings['allow_registration']['value'] ?? true) ? 'checked' : '' ?>>
                                <div class="w-11 h-6 bg-mispa-gray peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-mispa-orange"></div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex justify-end">
                    <button type="submit" class="bg-mispa-orange text-white px-6 py-2 rounded-lg font-medium hover:bg-orange-600 transition-colors">
                        Save Settings
                    </button>
                </div>
            </form>
        </main>
    </div>
</body>
</html>









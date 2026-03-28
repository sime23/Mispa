<?php
declare(strict_types=1);
ob_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../includes/functions.php';

startSession();

if (!isset($currentUser)) {
    $currentUser = User::getCurrentUser();
}
$flashMessage = getFlashMessage();

// Get trending communities for sidebar
require_once __DIR__ . '/../classes/Community.php';
require_once __DIR__ . '/../classes/SiteSettings.php';
$trendingCommunities = Community::getTrending(5);
$siteSettings = SiteSettings::getAll();
$accentColor = $siteSettings['accent_color']['value'] ?? '#FF4500';
if (empty($accentColor) || !str_starts_with($accentColor, '#')) {
    $accentColor = '#FF4500';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>Mispa</title>
    <base href="<?= baseUrl() ?>/">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        mispa: {
                            orange: '<?= e($accentColor) ?>',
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
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #000000;
            color: #D7DADC;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #1A1A1B;
        }
        ::-webkit-scrollbar-thumb {
            background: #343536;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #4a4a4b;
        }
        
        /* Vote arrows */
        .vote-arrow {
            transition: all 0.2s ease;
        }
        .vote-arrow:hover {
            transform: scale(1.1);
        }
        .vote-arrow.active-up {
            color: #FF4500;
        }
        .vote-arrow.active-down {
            color: #3B82F6;
        }
        
        /* Comment thread lines */
        .comment-thread-line {
            position: absolute;
            left: 19px;
            top: 48px;
            bottom: 0;
            width: 2px;
            background-color: #343536;
        }
        .comment-thread-line:hover {
            background-color: #FF4500;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.3s ease-out;
        }
        
        /* Loading spinner */
        .spinner {
            border: 2px solid #343536;
            border-top: 2px solid #FF4500;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Dropdown menu */
        .dropdown-menu {
            transform-origin: top right;
            transition: transform 0.1s ease-out, opacity 0.1s ease-out;
        }
        .dropdown-menu.hidden {
            transform: scale(0.95);
            opacity: 0;
            pointer-events: none;
        }
        
        /* Post card hover */
        .post-card {
            transition: background-color 0.2s ease;
        }
        .post-card:hover {
            background-color: #272729;
        }
        
        /* Button hover effects */
        .btn-primary {
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(255, 69, 0, 0.3);
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .main-content {
                width: 100%;
            }
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Navigation -->
    <nav class="sticky top-0 z-50 bg-mispa-darker border-b border-mispa-lightgray">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between h-12">
                <!-- Logo -->
                <a href="./" class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-mispa-orange rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10 0a10 10 0 1010 10A10 10 0 0010 0zm5.17 6.44a1.35 1.35 0 11-1.35-1.35 1.35 1.35 0 011.35 1.35zM10 14.55a4.92 4.92 0 01-3.14-1.12l.67-.9a3.85 3.85 0 004.94 0l.67.9A4.92 4.92 0 0110 14.55zm-4.27-5a1.35 1.35 0 111.35 1.35 1.35 1.35 0 01-1.35-1.35z"/>
                        </svg>
                    </div>
                    <span class="text-xl font-bold text-white hidden sm:block">Mispa</span>
                </a>
                
                <!-- Search Bar -->
                <div class="flex-1 max-w-xl mx-4">
                    <form action="search" method="GET" class="relative">
                        <input type="text" name="q" placeholder="Search Mispa..." 
                               value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>"
                               class="w-full bg-mispa-gray border border-mispa-lightgray rounded-full py-1.5 px-4 pl-10 text-sm text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange transition-colors">
                        <svg class="w-4 h-4 text-mispa-muted absolute left-3.5 top-1/2 transform -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </form>
                </div>
                
                <!-- Right Side -->
                <div class="flex items-center space-x-3">
                    <?php if ($currentUser): ?>
                        <!-- Create Post Button -->
                        <a href="create-post" class="hidden sm:flex items-center space-x-1 bg-mispa-orange text-white px-4 py-1.5 rounded-full text-sm font-medium btn-primary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>Create Post</span>
                        </a>
                        
                        <!-- User Menu -->
                        <div class="relative" id="user-menu-container">
                            <button onclick="toggleUserMenu()" class="flex items-center space-x-2 hover:bg-mispa-gray rounded-full p-1 pr-3 transition-colors">
                                <?= getAvatarHtml($currentUser->avatar_url, $currentUser->username, 'sm') ?>
                                <span class="text-sm font-medium hidden sm:block"><?= e($currentUser->username) ?></span>
                                <svg class="w-4 h-4 text-mispa-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            
                            <!-- Dropdown -->
                            <div id="user-menu" class="dropdown-menu hidden absolute right-0 mt-2 w-56 bg-mispa-dark border border-mispa-lightgray rounded-lg shadow-xl py-2">
                                <div class="px-4 py-2 border-b border-mispa-lightgray">
                                    <p class="text-sm font-medium text-white"><?= e($currentUser->username) ?></p>
                                    <p class="text-xs text-mispa-muted"><?= formatNumber($currentUser->karma) ?> karma</p>
                                    <?php if ($currentUser->isStaff()): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium <?= $currentUser->getRoleBadgeClass() ?> mt-1">
                                            <?= $currentUser->getRoleLabel() ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <a href="profile?u=<?= e($currentUser->username) ?>" class="block px-4 py-2 text-sm text-mispa-text hover:bg-mispa-gray transition-colors">
                                    Profile
                                </a>
                                <a href="settings" class="block px-4 py-2 text-sm text-mispa-text hover:bg-mispa-gray transition-colors">
                                    Settings
                                </a>
                                <?php if ($currentUser->isModerator()): ?>
                                    <div class="border-t border-mispa-lightgray mt-1 pt-1">
                                        <a href="mod/queue" class="block px-4 py-2 text-sm text-mispa-orange hover:bg-mispa-gray transition-colors">
                                            <span class="flex items-center">
                                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                </svg>
                                                Mod Queue
                                            </span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <?php if ($currentUser->isAdmin()): ?>
                                    <div class="border-t border-mispa-lightgray mt-1 pt-1">
                                        <a href="admin/dashboard" class="block px-4 py-2 text-sm text-mispa-orange hover:bg-mispa-gray transition-colors">
                                            <span class="flex items-center">
                                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                                </svg>
                                                Admin Dashboard
                                            </span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <div class="border-t border-mispa-lightgray mt-1 pt-2">
                                    <a href="logout" class="block px-4 py-2 text-sm text-red-400 hover:bg-mispa-gray transition-colors">
                                        Log Out
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login" class="text-sm font-medium text-mispa-text hover:text-white transition-colors">Log In</a>
                        <a href="register" class="bg-mispa-orange text-white px-4 py-1.5 rounded-full text-sm font-medium btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Flash Messages -->
    <?php if ($flashMessage): ?>
        <div class="fixed top-16 right-4 z-50 animate-fade-in" id="flash-message">
            <div class="<?= $flashMessage['type'] === 'error' ? 'bg-red-500' : 'bg-green-500' ?> text-white px-4 py-3 rounded-lg shadow-lg flex items-center space-x-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <?php if ($flashMessage['type'] === 'error'): ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    <?php else: ?>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    <?php endif; ?>
                </svg>
                <span class="text-sm font-medium"><?= e($flashMessage['message']) ?></span>
                <button onclick="document.getElementById('flash-message').remove()" class="ml-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const flash = document.getElementById('flash-message');
                if (flash) flash.remove();
            }, 5000);
        </script>
    <?php endif; ?>
    
    <!-- Main Content Wrapper -->
    <div class="max-w-7xl mx-auto px-4 py-4">
        <div class="flex gap-6">
            <!-- Main Content Area -->
            <main class="flex-1 main-content">









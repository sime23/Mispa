<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Post.php';
require_once __DIR__ . '/../classes/Report.php';
require_once __DIR__ . '/../classes/AuditLog.php';
require_once __DIR__ . '/../classes/SiteSettings.php';

requireAdmin();

$pageTitle = 'Admin Dashboard';
$currentUser = User::getCurrentUser();

// Get statistics
$db = getDB();
$totalUsers = User::getCount();
$totalPosts = (int) $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalComments = (int) $db->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$totalCommunities = (int) $db->query("SELECT COUNT(*) FROM communities")->fetchColumn();
$pendingReports = Report::getPendingCount();
$bannedUsers = User::getBannedCount();

// Today's stats
$postsToday = (int) $db->query("SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$usersToday = (int) $db->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$reportsToday = (int) $db->query("SELECT COUNT(*) FROM reports WHERE DATE(created_at) = CURDATE()")->fetchColumn();

// Recent activity
$recentLogs = AuditLog::getRecent(5);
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
                            orange: '#FF4500',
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
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #000000; color: #D7DADC; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #1A1A1B; }
        ::-webkit-scrollbar-thumb { background: #343536; border-radius: 4px; }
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
                    <a href="<?= baseUrl() ?>/admin/dashboard.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-mispa-orange/20 text-mispa-orange border border-mispa-orange/30">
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
                    <a href="<?= baseUrl() ?>/admin/settings.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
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
                        <?php if ($pendingReports > 0): ?>
                            <span class="ml-auto bg-mispa-orange text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingReports ?></span>
                        <?php endif; ?>
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6">
            <h1 class="text-2xl font-bold text-white mb-6">Dashboard</h1>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <!-- Total Users -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-mispa-muted">Total Users</p>
                            <p class="text-2xl font-bold text-white"><?= number_format($totalUsers) ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-green-400 mt-2">+<?= $usersToday ?> today</p>
                </div>

                <!-- Total Posts -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-mispa-muted">Total Posts</p>
                            <p class="text-2xl font-bold text-white"><?= number_format($totalPosts) ?></p>
                        </div>
                        <div class="w-12 h-12 bg-purple-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-green-400 mt-2">+<?= $postsToday ?> today</p>
                </div>

                <!-- Pending Reports -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-mispa-muted">Pending Reports</p>
                            <p class="text-2xl font-bold <?= $pendingReports > 0 ? 'text-mispa-orange' : 'text-white' ?>"><?= number_format($pendingReports) ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-mispa-muted mt-2">+<?= $reportsToday ?> today</p>
                </div>

                <!-- Banned Users -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-mispa-muted">Banned Users</p>
                            <p class="text-2xl font-bold text-white"><?= number_format($bannedUsers) ?></p>
                        </div>
                        <div class="w-12 h-12 bg-red-500/20 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-mispa-muted mt-2">of <?= number_format($totalUsers) ?> total</p>
                </div>
            </div>

            <!-- Additional Stats -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Communities & Comments -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <h3 class="text-lg font-semibold text-white mb-4">Content Overview</h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-mispa-muted">Communities</span>
                            <span class="text-white font-semibold"><?= number_format($totalCommunities) ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-mispa-muted">Comments</span>
                            <span class="text-white font-semibold"><?= number_format($totalComments) ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-mispa-muted">Active Users (24h)</span>
                            <span class="text-white font-semibold">
                                <?php
                                $activeUsers = (int) $db->query("
                                    SELECT COUNT(DISTINCT user_id) FROM (
                                        SELECT user_id FROM posts WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                                        UNION
                                        SELECT user_id FROM comments WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                                    ) as active_users
                                ")->fetchColumn();
                                echo number_format($activeUsers);
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="lg:col-span-2 bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-white">Recent Activity</h3>
                        <a href="<?= baseUrl() ?>/admin/audit-log.php" class="text-sm text-mispa-orange hover:underline">View All</a>
                    </div>
                    <?php if (empty($recentLogs)): ?>
                        <p class="text-mispa-muted text-center py-4">No recent activity</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recentLogs as $log): ?>
                                <div class="flex items-start space-x-3 p-3 bg-mispa-gray rounded-lg">
                                    <span class="text-lg"><?= $log->getActionIcon() ?></span>
                                    <div class="flex-1">
                                        <p class="text-sm text-mispa-text">
                                            <span class="font-semibold"><?= e($log->username) ?></span>
                                            <span class="<?= $log->getActionColorClass() ?>"><?= $log->getActionLabel() ?></span>
                                        </p>
                                        <?php if ($log->new_value): ?>
                                            <p class="text-xs text-mispa-muted mt-1"><?= e(truncate($log->new_value, 60)) ?></p>
                                        <?php endif; ?>
                                        <p class="text-xs text-mispa-muted mt-1"><?= $log->getTimeAgo() ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                <h3 class="text-lg font-semibold text-white mb-4">Quick Actions</h3>
                <div class="flex flex-wrap gap-3">
                    <a href="<?= baseUrl() ?>/admin/users.php" class="inline-flex items-center space-x-2 bg-mispa-gray hover:bg-mispa-lightgray text-mispa-text px-4 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <span>Manage Users</span>
                    </a>
                    <a href="<?= baseUrl() ?>/mod/queue.php" class="inline-flex items-center space-x-2 bg-mispa-gray hover:bg-mispa-lightgray text-mispa-text px-4 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Review Reports</span>
                    </a>
                    <a href="<?= baseUrl() ?>/admin/settings.php" class="inline-flex items-center space-x-2 bg-mispa-gray hover:bg-mispa-lightgray text-mispa-text px-4 py-2 rounded-lg transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Site Settings</span>
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>









<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/AuditLog.php';

requireAdmin();

$pageTitle = 'Audit Log';
$currentUser = User::getCurrentUser();

// Get filter parameters
$action = $_GET['action'] ?? '';
$targetType = $_GET['target_type'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;

// Get logs
$logs = AuditLog::getAll($action ?: null, $targetType ?: null, $limit, $offset);

// Get total count for pagination
$db = getDB();
$sql = "SELECT COUNT(*) FROM audit_logs WHERE 1=1";
$params = [];
if ($action) {
    $sql .= " AND action = ?";
    $params[] = $action;
}
if ($targetType) {
    $sql .= " AND target_type = ?";
    $params[] = $targetType;
}
$stmt = $db->prepare($sql);
$stmt->execute($params);
$totalLogs = $stmt->fetchColumn();
$totalPages = ceil($totalLogs / $limit);

// Get action types for filter
$actionTypes = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
$targetTypes = $db->query("SELECT DISTINCT target_type FROM audit_logs ORDER BY target_type")->fetchAll(PDO::FETCH_COLUMN);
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
                    <a href="<?= baseUrl() ?>/admin/settings.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Site Settings</span>
                    </a>
                    <a href="<?= baseUrl() ?>/admin/audit-log.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-mispa-orange/20 text-mispa-orange border border-mispa-orange/30">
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
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-white">Audit Log</h1>
                <span class="text-mispa-muted"><?= number_format($totalLogs) ?> total entries</span>
            </div>

            <!-- Filters -->
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 mb-6">
                <form method="GET" action="" class="flex flex-wrap gap-4">
                    <select name="action" class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        <option value="">All Actions</option>
                        <?php foreach ($actionTypes as $act): ?>
                            <option value="<?= e($act) ?>" <?= $action === $act ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $act))) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="target_type" class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        <option value="">All Target Types</option>
                        <?php foreach ($targetTypes as $type): ?>
                            <option value="<?= e($type) ?>" <?= $targetType === $type ? 'selected' : '' ?>><?= e(ucwords($type)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="bg-mispa-orange text-white px-4 py-2 rounded-lg hover:bg-orange-600 transition-colors">
                        Filter
                    </button>
                    <?php if ($action || $targetType): ?>
                        <a href="<?= baseUrl() ?>/admin/audit-log.php" class="bg-mispa-gray text-mispa-text px-4 py-2 rounded-lg hover:bg-mispa-lightgray transition-colors">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden">
                <table class="w-full">
                    <thead class="bg-mispa-gray">
                        <tr>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Time</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">User</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Action</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Target</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mispa-lightgray">
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-mispa-gray/50 transition-colors">
                                <td class="px-4 py-3 text-sm text-mispa-muted whitespace-nowrap">
                                    <?= date('M j, Y H:i', strtotime($log->created_at)) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="<?= baseUrl() ?>/profile.php?u=<?= e($log->username) ?>" target="_blank" class="text-mispa-text hover:underline">
                                        <?= e($log->username) ?>
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center space-x-1 <?= $log->getActionColorClass() ?>">
                                        <span><?= $log->getActionIcon() ?></span>
                                        <span><?= $log->getActionLabel() ?></span>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-mispa-muted">
                                    <?= e(ucwords($log->target_type)) ?>
                                    <?php if ($log->target_id): ?>
                                        #<?= $log->target_id ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-mispa-muted">
                                    <?php if ($log->new_value): ?>
                                        <?= e(truncate($log->new_value, 50)) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($logs)): ?>
                    <div class="text-center py-8">
                        <p class="text-mispa-muted">No audit log entries found.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="flex justify-center items-center space-x-2 mt-6">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-4 py-2 bg-mispa-dark border border-mispa-lightgray rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                            Previous
                        </a>
                    <?php endif; ?>
                    
                    <span class="text-mispa-muted">Page <?= $page ?> of <?= $totalPages ?></span>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-4 py-2 bg-mispa-dark border border-mispa-lightgray rounded-lg text-mispa-text hover:bg-mispa-gray transition-colors">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>









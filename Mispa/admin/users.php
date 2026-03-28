<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/AuditLog.php';

requireAdmin();

$pageTitle = 'User Management';
$currentUser = User::getCurrentUser();

// Get filter parameters
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? 'all';
$status = $_GET['status'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

// Get users
$users = User::getAll($search, $role, $status, $limit, $offset);

// Get total count for pagination
$db = getDB();
$sql = "SELECT COUNT(*) FROM users WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (username LIKE ? OR email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($role !== 'all') {
    $sql .= " AND role = ?";
    $params[] = $role;
}
if ($status !== 'all') {
    $sql .= " AND is_banned = ?";
    $params[] = $status === 'banned' ? 1 : 0;
}
$stmt = $db->prepare($sql);
$stmt->execute($params);
$totalUsers = $stmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);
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
        const MISPA_BASE_URL = '<?= baseUrl() ?>';
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #000000; color: #D7DADC; }
        .admin-sidebar { min-height: calc(100vh - 48px); }
        .modal { display: none; }
        .modal.active { display: flex; }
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
                    <a href="<?= baseUrl() ?>/admin/users.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-mispa-orange/20 text-mispa-orange border border-mispa-orange/30">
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
                    </a>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-white">User Management</h1>
                <span class="text-mispa-muted"><?= number_format($totalUsers) ?> total users</span>
            </div>

            <!-- Filters -->
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 mb-6">
                <form method="GET" action="" class="flex flex-wrap gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search users..."
                               class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange">
                    </div>
                    <select name="role" class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        <option value="all">All Roles</option>
                        <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option>
                        <option value="moderator" <?= $role === 'moderator' ? 'selected' : '' ?>>Moderator</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <select name="status" class="bg-mispa-gray border border-mispa-lightgray rounded-lg px-4 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        <option value="all">All Status</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="banned" <?= $status === 'banned' ? 'selected' : '' ?>>Banned</option>
                    </select>
                    <button type="submit" class="bg-mispa-orange text-white px-4 py-2 rounded-lg hover:bg-orange-600 transition-colors">
                        Filter
                    </button>
                    <?php if ($search || $role !== 'all' || $status !== 'all'): ?>
                        <a href="<?= baseUrl() ?>/admin/users.php" class="bg-mispa-gray text-mispa-text px-4 py-2 rounded-lg hover:bg-mispa-lightgray transition-colors">
                            Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Users Table -->
            <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden">
                <table class="w-full">
                    <thead class="bg-mispa-gray">
                        <tr>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">User</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Role</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Karma</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Joined</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Status</th>
                            <th class="text-left px-4 py-3 text-sm font-semibold text-mispa-text">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mispa-lightgray">
                        <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-mispa-gray/50 transition-colors" id="user-row-<?= $user->id ?>">
                                <td class="px-4 py-3">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-red-600 flex items-center justify-center text-white font-semibold">
                                            <?= $user->getInitials() ?>
                                        </div>
                                        <div>
                                            <p class="font-medium text-mispa-text"><?= e($user->username) ?></p>
                                            <p class="text-xs text-mispa-muted"><?= e($user->email) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $user->getRoleBadgeClass() ?>">
                                        <?= $user->getRoleLabel() ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-mispa-text"><?= number_format($user->karma) ?></td>
                                <td class="px-4 py-3 text-mispa-muted text-sm"><?= date('M j, Y', strtotime($user->created_at)) ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($user->is_banned): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-500/20 text-red-400 border border-red-500/50">
                                            Banned
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-500/20 text-green-400 border border-green-500/50">
                                            Active
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center space-x-2">
                                        <!-- Change Role -->
                                        <select onchange="changeRole(<?= $user->id ?>, this.value)" 
                                                class="bg-mispa-gray border border-mispa-lightgray rounded px-2 py-1 text-xs text-mispa-text focus:outline-none focus:border-mispa-orange"
                                                <?= $user->id === $currentUser->id ? 'disabled' : '' ?>>
                                            <option value="user" <?= $user->role === 'user' ? 'selected' : '' ?>>User</option>
                                            <option value="moderator" <?= $user->role === 'moderator' ? 'selected' : '' ?>>Moderator</option>
                                            <option value="admin" <?= $user->role === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        
                                        <!-- Ban/Unban -->
                                        <?php if ($user->id !== $currentUser->id): ?>
                                            <?php if ($user->is_banned): ?>
                                                <button onclick="unbanUser(<?= $user->id ?>)" class="text-green-400 hover:text-green-300 p-1" title="Unban">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                </button>
                                            <?php else: ?>
                                                <button onclick="showBanModal(<?= $user->id ?>, '<?= e($user->username) ?>')" class="text-red-400 hover:text-red-300 p-1" title="Ban">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <!-- View Profile -->
                                        <a href="<?= baseUrl() ?>/profile.php?u=<?= e($user->username) ?>" target="_blank" class="text-mispa-muted hover:text-mispa-text p-1" title="View Profile">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                            </svg>
                                        </a>
                                        
                                        <!-- Delete User -->
                                        <?php if ($user->id !== $currentUser->id): ?>
                                            <button onclick="deleteUser(<?= $user->id ?>, '<?= e($user->username) ?>')" class="text-red-500 hover:text-red-400 p-1 ml-2" title="Delete User">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($users)): ?>
                    <div class="text-center py-8">
                        <p class="text-mispa-muted">No users found matching your criteria.</p>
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

    <!-- Ban Modal -->
    <div id="banModal" class="modal fixed inset-0 z-50 items-center justify-center bg-black/80">
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg w-full max-w-md mx-4">
            <div class="p-4 border-b border-mispa-lightgray flex items-center justify-between">
                <h3 class="text-lg font-semibold text-white">Ban User</h3>
                <button onclick="closeBanModal()" class="text-mispa-muted hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <p class="text-mispa-muted mb-4">Banning user: <span id="banUsername" class="text-white font-semibold"></span></p>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-mispa-text mb-2">Reason (optional)</label>
                    <textarea id="banReason" rows="3" class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none" placeholder="Enter ban reason..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button onclick="closeBanModal()" class="px-4 py-2 text-mispa-muted hover:text-white transition-colors">Cancel</button>
                    <button onclick="confirmBan()" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">Ban User</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let banUserId = null;

        function showBanModal(userId, username) {
            banUserId = userId;
            document.getElementById('banUsername').textContent = username;
            document.getElementById('banModal').classList.add('active');
        }

        function closeBanModal() {
            banUserId = null;
            document.getElementById('banModal').classList.remove('active');
            document.getElementById('banReason').value = '';
        }

        async function confirmBan() {
            if (!banUserId) return;
            
            const reason = document.getElementById('banReason').value;
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/admin-ban.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: banUserId, reason: reason })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to ban user');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred');
            }
        }

        async function unbanUser(userId) {
            if (!confirm('Are you sure you want to unban this user?')) return;
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/admin-unban.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to unban user');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred');
            }
        }

        async function changeRole(userId, newRole) {
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/admin-change-role.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId, role: newRole })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to change role');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred');
            }
        }

        async function deleteUser(userId, username) {
            if (!confirm('Are you absolutely sure you want to delete user ' + username + '? This action cannot be undone and will delete all their posts and comments.')) return;
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/admin-delete-user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to delete user');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while trying to delete the user.');
            }
        }
    </script>
</body>
</html>









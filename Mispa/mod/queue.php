<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/Report.php';
require_once __DIR__ . '/../classes/AuditLog.php';

requireModerator();

$pageTitle = 'Report Queue';
$currentUser = User::getCurrentUser();

// Get filter parameters
$status = $_GET['status'] ?? 'pending';
if (!in_array($status, ['all', 'pending', 'resolved', 'dismissed'])) {
    $status = 'pending';
}

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

// Get reports
$reports = Report::getAll($status, $limit, $offset);

// Get counts
$pendingCount = Report::getPendingCount();
$db = getDB();
$resolvedCount = (int) $db->query("SELECT COUNT(*) FROM reports WHERE status = 'resolved'")->fetchColumn();
$dismissedCount = (int) $db->query("SELECT COUNT(*) FROM reports WHERE status = 'dismissed'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - Moderator</title>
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
    <!-- Moderator Navigation -->
    <nav class="bg-mispa-darker border-b border-mispa-lightgray sticky top-0 z-50">
        <div class="px-4">
            <div class="flex items-center justify-between h-12">
                <div class="flex items-center space-x-4">
                    <a href="<?= baseUrl() ?>/mod/index.php" class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-mispa-orange rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 0a10 10 0 1010 10A10 10 0 0010 0zm5.17 6.44a1.35 1.35 0 11-1.35-1.35 1.35 1.35 0 011.35 1.35z"/>
                            </svg>
                        </div>
                        <span class="text-lg font-bold text-white">Mod<span class="text-mispa-orange">Panel</span></span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="<?= baseUrl() ?>/" class="text-sm text-mispa-muted hover:text-white transition-colors">View Site</a>
                    <?php if ($currentUser->isAdmin()): ?>
                        <span class="text-mispa-muted">|</span>
                        <a href="<?= baseUrl() ?>/admin/index.php" class="text-sm text-mispa-orange hover:underline">Admin Panel</a>
                    <?php endif; ?>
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
                    <a href="<?= baseUrl() ?>/mod/queue.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-mispa-orange/20 text-mispa-orange border border-mispa-orange/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Report Queue</span>
                        <?php if ($pendingCount > 0): ?>
                            <span class="ml-auto bg-mispa-orange text-white text-xs px-2 py-0.5 rounded-full"><?= $pendingCount ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ($currentUser->isAdmin()): ?>
                        <div class="pt-4 border-t border-mispa-lightgray">
                            <span class="px-3 text-xs font-semibold text-mispa-muted uppercase tracking-wider">Admin</span>
                        </div>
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
                    <?php endif; ?>
                </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6">
            <h1 class="text-2xl font-bold text-white mb-6">Report Queue</h1>

            <!-- Stats -->
            <div class="grid grid-cols-3 gap-4 mb-6">
                <a href="<?= baseUrl() ?>/mod/queue.php?status=pending" class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-mispa-orange transition-colors <?= $status === 'pending' ? 'border-mispa-orange' : '' ?>">
                    <p class="text-sm text-mispa-muted">Pending</p>
                    <p class="text-2xl font-bold text-mispa-orange"><?= number_format($pendingCount) ?></p>
                </a>
                <a href="<?= baseUrl() ?>/mod/queue.php?status=resolved" class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-green-500 transition-colors <?= $status === 'resolved' ? 'border-green-500' : '' ?>">
                    <p class="text-sm text-mispa-muted">Resolved</p>
                    <p class="text-2xl font-bold text-green-400"><?= number_format($resolvedCount) ?></p>
                </a>
                <a href="<?= baseUrl() ?>/mod/queue.php?status=dismissed" class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 hover:border-gray-500 transition-colors <?= $status === 'dismissed' ? 'border-gray-500' : '' ?>">
                    <p class="text-sm text-mispa-muted">Dismissed</p>
                    <p class="text-2xl font-bold text-gray-400"><?= number_format($dismissedCount) ?></p>
                </a>
            </div>

            <!-- Reports List -->
            <div class="space-y-4">
                <?php if (empty($reports)): ?>
                    <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-8 text-center">
                        <svg class="w-16 h-16 text-mispa-muted mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="text-lg font-semibold text-mispa-text mb-2">No reports found</h3>
                        <p class="text-mispa-muted">There are no <?= $status ?> reports at this time.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reports as $report): ?>
                        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4" id="report-<?= $report->id ?>">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?= $report->getStatusBadgeClass() ?>">
                                        <?= ucfirst($report->status) ?>
                                    </span>
                                    <span class="text-sm text-mispa-muted">Reported <?= $report->getTimeAgo() ?></span>
                                </div>
                                <span class="text-sm text-mispa-muted">by u/<?= e($report->reporter_username) ?></span>
                            </div>

                            <div class="bg-mispa-gray rounded-lg p-4 mb-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="text-mispa-orange font-medium"><?= $report->getReasonLabel() ?></span>
                                    <span class="text-mispa-muted">•</span>
                                    <a href="<?= $report->getContentUrl() ?>" target="_blank" class="text-mispa-text hover:underline text-sm">
                                        <?= e($report->getContentPreview(80)) ?>
                                    </a>
                                </div>
                                <?php if ($report->details): ?>
                                    <p class="text-sm text-mispa-muted">"<?= e($report->details) ?>"</p>
                                <?php endif; ?>
                                <p class="text-xs text-mispa-muted mt-2">Content by u/<?= e($report->content_author) ?></p>
                            </div>

                            <?php if ($report->status === 'pending'): ?>
                                <div class="flex items-center space-x-3">
                                    <button onclick="showActionModal(<?= $report->id ?>, 'delete')" class="flex items-center space-x-2 bg-red-500/20 text-red-400 hover:bg-red-500/30 px-3 py-1.5 rounded-lg text-sm transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        <span>Delete Content</span>
                                    </button>
                                    <button onclick="showActionModal(<?= $report->id ?>, 'warn')" class="flex items-center space-x-2 bg-yellow-500/20 text-yellow-400 hover:bg-yellow-500/30 px-3 py-1.5 rounded-lg text-sm transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                        <span>Warn User</span>
                                    </button>
                                    <button onclick="showActionModal(<?= $report->id ?>, 'dismiss')" class="flex items-center space-x-2 bg-gray-500/20 text-gray-400 hover:bg-gray-500/30 px-3 py-1.5 rounded-lg text-sm transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        <span>Dismiss</span>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="text-sm text-mispa-muted">
                                    <p>Resolved by <?= e($report->resolver_username) ?> on <?= date('M j, Y H:i', strtotime($report->resolved_at)) ?></p>
                                    <?php if ($report->resolution_note): ?>
                                        <p class="mt-1">Note: "<?= e($report->resolution_note) ?>"</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Action Modal -->
    <div id="actionModal" class="modal fixed inset-0 z-50 items-center justify-center bg-black/80">
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg w-full max-w-md mx-4">
            <div class="p-4 border-b border-mispa-lightgray flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-semibold text-white">Action</h3>
                <button onclick="closeActionModal()" class="text-mispa-muted hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-mispa-text mb-2">Note (optional)</label>
                    <textarea id="actionNote" rows="3" class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none" placeholder="Add a note about this action..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button onclick="closeActionModal()" class="px-4 py-2 text-mispa-muted hover:text-white transition-colors">Cancel</button>
                    <button id="confirmBtn" onclick="confirmAction()" class="px-4 py-2 bg-mispa-orange text-white rounded-lg hover:bg-orange-600 transition-colors">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentReportId = null;
        let currentAction = null;

        function showActionModal(reportId, action) {
            currentReportId = reportId;
            currentAction = action;
            
            const titles = {
                'delete': 'Delete Content',
                'warn': 'Warn User',
                'dismiss': 'Dismiss Report'
            };
            
            document.getElementById('modalTitle').textContent = titles[action];
            document.getElementById('actionModal').classList.add('active');
        }

        function closeActionModal() {
            currentReportId = null;
            currentAction = null;
            document.getElementById('actionModal').classList.remove('active');
            document.getElementById('actionNote').value = '';
        }

        async function confirmAction() {
            if (!currentReportId || !currentAction) return;
            
            const note = document.getElementById('actionNote').value;
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/mod-resolve-report', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        report_id: currentReportId, 
                        action: currentAction,
                        note: note 
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to process action');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred');
            }
        }
    </script>
</body>
</html>









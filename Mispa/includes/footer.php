            </main>
            
            <!-- Sidebar -->
            <aside class="w-80 sidebar flex-shrink-0">
                <!-- Trending Communities -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg overflow-hidden mb-4">
                    <div class="bg-gradient-to-r from-orange-500 to-red-600 px-4 py-3">
                        <h3 class="text-white font-semibold text-sm">Trending Communities</h3>
                    </div>
                    <div class="divide-y divide-mispa-lightgray">
                        <?php foreach ($trendingCommunities as $index => $community): ?>
                            <a href="community?name=<?= e($community['name']) ?>" class="flex items-center px-4 py-3 hover:bg-mispa-gray transition-colors">
                                <span class="text-mispa-muted text-sm w-6"><?= $index + 1 ?></span>
                                <div class="w-8 h-8 bg-mispa-gray rounded-full flex items-center justify-center mr-3">
                                    <span class="text-xs font-bold text-mispa-text">r/</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-mispa-text truncate">r/<?= e($community['name']) ?></p>
                                    <p class="text-xs text-mispa-muted"><?= formatNumber($community['member_count']) ?> members</p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="p-3 border-t border-mispa-lightgray">
                        <a href="communities" class="block text-center text-sm text-mispa-orange hover:underline">View All Communities</a>
                    </div>
                </div>
                
                <!-- Community Stats -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4 mb-4">
                    <h3 class="text-mispa-text font-semibold text-sm mb-3">Community Stats</h3>
                    <?php
                    $db = getDB();
                    $totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
                    $totalPosts = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
                    $totalComments = $db->query("SELECT COUNT(*) FROM comments")->fetchColumn();
                    $totalCommunities = $db->query("SELECT COUNT(*) FROM communities")->fetchColumn();
                    ?>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="text-center">
                            <p class="text-2xl font-bold text-mispa-orange"><?= formatNumber((int)$totalUsers) ?></p>
                            <p class="text-xs text-mispa-muted">Users</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-mispa-orange"><?= formatNumber((int)$totalPosts) ?></p>
                            <p class="text-xs text-mispa-muted">Posts</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-mispa-orange"><?= formatNumber((int)$totalComments) ?></p>
                            <p class="text-xs text-mispa-muted">Comments</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-mispa-orange"><?= formatNumber((int)$totalCommunities) ?></p>
                            <p class="text-xs text-mispa-muted">Communities</p>
                        </div>
                    </div>
                </div>
                
                <!-- About -->
                <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg p-4">
                    <h3 class="text-mispa-text font-semibold text-sm mb-2">About Mispa</h3>
                    <p class="text-xs text-mispa-muted leading-relaxed">
                        A mispa-inspired discussion platform built with PHP 8.x, MySQL, and Tailwind CSS. 
                        Create posts, join communities, and engage in discussions.
                    </p>
                    <div class="mt-3 pt-3 border-t border-mispa-lightgray flex items-center justify-between text-xs text-mispa-muted">
                        <a href="#" class="hover:text-mispa-text">Privacy Policy</a>
                        <a href="#" class="hover:text-mispa-text">Terms of Service</a>
                    </div>
                    <p class="mt-3 text-xs text-mispa-muted text-center">
                        &copy; <?= date('Y') ?> Mispa. All rights reserved.
                    </p>
                </div>
            </aside>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // User menu toggle
        function toggleUserMenu() {
            const menu = document.getElementById('user-menu');
            menu.classList.toggle('hidden');
        }
        
        // Close user menu when clicking outside
        document.addEventListener('click', function(e) {
            const container = document.getElementById('user-menu-container');
            const menu = document.getElementById('user-menu');
            if (container && !container.contains(e.target)) {
                menu?.classList.add('hidden');
            }
        });
        
        // Voting functionality
        async function vote(type, id, voteType, isComment = false) {
            const endpoint = isComment ? '/actions/comment-vote' : '/actions/vote';
            
            try {
                const response = await fetch(MISPA_BASE_URL + endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        vote: voteType
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Update score display
                    const scoreElement = document.getElementById(`score-${type}-${id}`);
                    if (scoreElement) {
                        scoreElement.textContent = data.score;
                        scoreElement.classList.remove('text-mispa-orange', 'text-blue-500');
                        if (data.user_vote === 1) {
                            scoreElement.classList.add('text-mispa-orange');
                        } else if (data.user_vote === -1) {
                            scoreElement.classList.add('text-blue-500');
                        }
                    }
                    
                    // Update arrow colors
                    const upArrow = document.getElementById(`upvote-${type}-${id}`);
                    const downArrow = document.getElementById(`downvote-${type}-${id}`);
                    
                    if (upArrow) {
                        upArrow.classList.remove('text-mispa-orange');
                        upArrow.classList.add('text-gray-500');
                        if (data.user_vote === 1) {
                            upArrow.classList.remove('text-gray-500');
                            upArrow.classList.add('text-mispa-orange');
                        }
                    }
                    
                    if (downArrow) {
                        downArrow.classList.remove('text-blue-500');
                        downArrow.classList.add('text-gray-500');
                        if (data.user_vote === -1) {
                            downArrow.classList.remove('text-gray-500');
                            downArrow.classList.add('text-blue-500');
                        }
                    }
                }
            } catch (error) {
                console.error('Vote error:', error);
            }
        }
        
        // Comment reply toggle
        function toggleReplyForm(commentId) {
            const form = document.getElementById(`reply-form-${commentId}`);
            if (form) {
                form.classList.toggle('hidden');
                if (!form.classList.contains('hidden')) {
                    form.querySelector('textarea')?.focus();
                }
            }
        }
        
        // Submit comment via AJAX
        async function submitComment(event, form) {
            event.preventDefault();
            
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn?.textContent;
            
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<div class="spinner inline-block mr-2"></div> Posting...';
            }
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/comment', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Reload page to show new comment
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to post comment');
                }
            } catch (error) {
                console.error('Comment error:', error);
                alert('An error occurred. Please try again.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        }
        
        // Join/Leave community
        async function toggleCommunityMembership(communityId, button) {
            const isJoining = button.textContent.trim() === 'Join';
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/community-join', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        community_id: communityId,
                        action: isJoining ? 'join' : 'leave'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (isJoining) {
                        button.textContent = 'Leave';
                        button.classList.remove('bg-mispa-orange', 'text-white');
                        button.classList.add('bg-transparent', 'border', 'border-mispa-muted', 'text-mispa-muted');
                    } else {
                        button.textContent = 'Join';
                        button.classList.remove('bg-transparent', 'border', 'border-mispa-muted', 'text-mispa-muted');
                        button.classList.add('bg-mispa-orange', 'text-white');
                    }
                }
            } catch (error) {
                console.error('Membership error:', error);
            }
        }
        
        // Mobile menu toggle (for responsive)
        function toggleMobileMenu() {
            const sidebar = document.querySelector('.sidebar');
            sidebar?.classList.toggle('mobile-open');
        }
        
        // Report functionality
        let reportPostId = null;
        let reportCommentId = null;
        
        function showReportModal(postId = null, commentId = null) {
            reportPostId = postId;
            reportCommentId = commentId;
            const modal = document.getElementById('reportModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        
        function closeReportModal() {
            reportPostId = null;
            reportCommentId = null;
            const modal = document.getElementById('reportModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('reportReason').value = '';
            document.getElementById('reportDetails').value = '';
        }
        
        async function submitReport() {
            const reason = document.getElementById('reportReason').value;
            const details = document.getElementById('reportDetails').value;
            
            if (!reason) {
                alert('Please select a reason for your report.');
                return;
            }
            
            try {
                const response = await fetch(MISPA_BASE_URL + '/actions/submit-report', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        post_id: reportPostId,
                        comment_id: reportCommentId,
                        reason: reason,
                        details: details
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    closeReportModal();
                } else {
                    alert(data.message || 'Failed to submit report');
                }
            } catch (error) {
                console.error('Report error:', error);
                alert('An error occurred. Please try again.');
            }
        }
    </script>
    
    <!-- Report Modal -->
    <div id="reportModal" class="fixed inset-0 z-50 items-center justify-center bg-black/80 hidden">
        <div class="bg-mispa-dark border border-mispa-lightgray rounded-lg w-full max-w-md mx-4">
            <div class="p-4 border-b border-mispa-lightgray flex items-center justify-between">
                <h3 class="text-lg font-semibold text-white">Report Content</h3>
                <button onclick="closeReportModal()" class="text-mispa-muted hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-mispa-text mb-2">Reason</label>
                    <select id="reportReason" class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-mispa-text focus:outline-none focus:border-mispa-orange">
                        <option value="">Select a reason</option>
                        <option value="spam">Spam</option>
                        <option value="harassment">Harassment or Bullying</option>
                        <option value="hate_speech">Hate Speech</option>
                        <option value="misinformation">Misinformation</option>
                        <option value="violence">Violence or Threats</option>
                        <option value="sexual_content">Sexual Content</option>
                        <option value="self_harm">Self-Harm or Suicide</option>
                        <option value="copyright">Copyright Violation</option>
                        <option value="impersonation">Impersonation</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-mispa-text mb-2">Additional Details (optional)</label>
                    <textarea id="reportDetails" rows="3" maxlength="500" class="w-full bg-mispa-gray border border-mispa-lightgray rounded-lg px-3 py-2 text-mispa-text placeholder-mispa-muted focus:outline-none focus:border-mispa-orange resize-none" placeholder="Provide more details about your report..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button onclick="closeReportModal()" class="px-4 py-2 text-mispa-muted hover:text-white transition-colors">Cancel</button>
                    <button onclick="submitReport()" class="px-4 py-2 bg-mispa-orange text-white rounded-lg hover:bg-orange-600 transition-colors">Submit Report</button>
                </div>
            </div>
        </div>
    </div>
</body>
<?php
ob_end_flush();
?>









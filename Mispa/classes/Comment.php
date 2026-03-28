<?php
/**
 * Comment Class
 * Handles nested comments and threading
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Comment {
    public ?int $id = null;
    public int $user_id = 0;
    public int $post_id = 0;
    public ?int $parent_id = null;
    public string $content = '';
    public int $score = 0;
    public string $created_at = '';
    public string $updated_at = '';
    
    // Additional fields from joins
    public ?string $username = null;
    public ?int $user_vote = null;
    
    // Nested comments
    public array $replies = [];
    
    /**
     * Create a new comment
     */
    public static function create(int $user_id, int $post_id, string $content, 
                                   ?int $parent_id = null): ?self {
        $db = getDB();
        
        // Validate
        if (strlen($content) < 2 || strlen($content) > 10000) {
            throw new Exception("Comment must be between 2 and 10000 characters.");
        }
        
        // Verify post exists
        $stmt = $db->prepare("SELECT id FROM posts WHERE id = ?");
        $stmt->execute([$post_id]);
        if (!$stmt->fetch()) {
            throw new Exception("Post not found.");
        }
        
        // If parent_id provided, verify it exists and belongs to same post
        if ($parent_id) {
            $stmt = $db->prepare("SELECT id FROM comments WHERE id = ? AND post_id = ?");
            $stmt->execute([$parent_id, $post_id]);
            if (!$stmt->fetch()) {
                throw new Exception("Parent comment not found.");
            }
        }
        
        // Insert comment
        $stmt = $db->prepare("
            INSERT INTO comments (user_id, post_id, parent_id, content) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $post_id, $parent_id, $content]);
        
        $comment = new self();
        $comment->id = (int) $db->lastInsertId();
        $comment->user_id = $user_id;
        $comment->post_id = $post_id;
        $comment->parent_id = $parent_id;
        $comment->content = $content;
        $comment->score = 0;
        $comment->created_at = date('Y-m-d H:i:s');
        
        // Update post comment count
        $stmt = $db->prepare("
            UPDATE posts SET comment_count = (SELECT COUNT(*) FROM comments WHERE post_id = ?) 
            WHERE id = ?
        ");
        $stmt->execute([$post_id, $post_id]);
        
        return $comment;
    }
    
    /**
     * Get comment by ID
     */
    public static function getById(int $id, ?int $current_user_id = null): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT c.*, u.username,
                   v.vote_type as user_vote
            FROM comments c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN votes v ON c.id = v.comment_id AND v.user_id = ?
            WHERE c.id = ?
        ");
        $stmt->execute([$current_user_id ?? 0, $id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $comment = new self();
        $comment->hydrate($data);
        
        return $comment;
    }
    
    /**
     * Get all comments for a post (nested structure)
     */
    public static function getByPost(int $post_id, ?int $current_user_id = null): array {
        $db = getDB();
        
        // Get all comments for this post
        $stmt = $db->prepare("
            SELECT c.*, u.username,
                   v.vote_type as user_vote
            FROM comments c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN votes v ON c.id = v.comment_id AND v.user_id = ?
            WHERE c.post_id = ?
            ORDER BY c.score DESC, c.created_at ASC
        ");
        $stmt->execute([$current_user_id ?? 0, $post_id]);
        
        $comments = [];
        $commentMap = [];
        
        // First pass: create all comment objects
        while ($data = $stmt->fetch()) {
            $comment = new self();
            $comment->hydrate($data);
            $commentMap[$comment->id] = $comment;
        }
        
        // Second pass: build tree structure
        foreach ($commentMap as $comment) {
            if ($comment->parent_id === null) {
                // Top-level comment
                $comments[] = $comment;
            } else if (isset($commentMap[$comment->parent_id])) {
                // Reply to another comment
                $commentMap[$comment->parent_id]->replies[] = $comment;
            }
        }
        
        return $comments;
    }
    
    /**
     * Get flat comments for a post (for AJAX loading)
     */
    public static function getByPostFlat(int $post_id, ?int $current_user_id = null): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT c.*, u.username,
                   v.vote_type as user_vote
            FROM comments c
            JOIN users u ON c.user_id = u.id
            LEFT JOIN votes v ON c.id = v.comment_id AND v.user_id = ?
            WHERE c.post_id = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$current_user_id ?? 0, $post_id]);
        
        $comments = [];
        while ($data = $stmt->fetch()) {
            $comment = new self();
            $comment->hydrate($data);
            $comments[] = $comment;
        }
        
        return $comments;
    }
    
    /**
     * Vote on comment
     */
    public function vote(int $user_id, int $vote_type): array {
        $db = getDB();
        
        if (!in_array($vote_type, [1, -1, 0])) {
            throw new Exception("Invalid vote type.");
        }
        
        $db->beginTransaction();
        
        try {
            // Check existing vote
            $stmt = $db->prepare("SELECT vote_type FROM votes WHERE user_id = ? AND comment_id = ?");
            $stmt->execute([$user_id, $this->id]);
            $existing = $stmt->fetch();
            
            $scoreChange = 0;
            
            if ($vote_type === 0) {
                // Remove vote
                if ($existing) {
                    $stmt = $db->prepare("DELETE FROM votes WHERE user_id = ? AND comment_id = ?");
                    $stmt->execute([$user_id, $this->id]);
                    $scoreChange = -$existing['vote_type'];
                }
            } else {
                if ($existing) {
                    if ($existing['vote_type'] === $vote_type) {
                        // Same vote - remove it (toggle off)
                        $stmt = $db->prepare("DELETE FROM votes WHERE user_id = ? AND comment_id = ?");
                        $stmt->execute([$user_id, $this->id]);
                        $scoreChange = -$vote_type;
                        $vote_type = 0;
                    } else {
                        // Change vote
                        $stmt = $db->prepare("UPDATE votes SET vote_type = ? WHERE user_id = ? AND comment_id = ?");
                        $stmt->execute([$vote_type, $user_id, $this->id]);
                        $scoreChange = $vote_type - $existing['vote_type'];
                    }
                } else {
                    // New vote
                    $stmt = $db->prepare("INSERT INTO votes (user_id, comment_id, vote_type) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $this->id, $vote_type]);
                    $scoreChange = $vote_type;
                }
            }
            
            // Update comment score
            if ($scoreChange !== 0) {
                $stmt = $db->prepare("UPDATE comments SET score = score + ? WHERE id = ?");
                $stmt->execute([$scoreChange, $this->id]);
                $this->score += $scoreChange;
            }
            
            $db->commit();
            
            return [
                'success' => true,
                'score' => $this->score,
                'user_vote' => $vote_type
            ];
            
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
    
    /**
     * Update comment
     */
    public function update(string $content): bool {
        $db = getDB();
        
        if (strlen($content) < 2 || strlen($content) > 10000) {
            throw new Exception("Comment must be between 2 and 10000 characters.");
        }
        
        $stmt = $db->prepare("UPDATE comments SET content = ? WHERE id = ?");
        return $stmt->execute([$content, $this->id]);
    }
    
    /**
     * Delete comment
     */
    public function delete(): bool {
        $db = getDB();
        
        // Delete all child comments first
        $stmt = $db->prepare("DELETE FROM comments WHERE parent_id = ?");
        $stmt->execute([$this->id]);
        
        // Delete this comment
        $stmt = $db->prepare("DELETE FROM comments WHERE id = ?");
        $result = $stmt->execute([$this->id]);
        
        // Update post comment count
        $stmt = $db->prepare("
            UPDATE posts SET comment_count = (SELECT COUNT(*) FROM comments WHERE post_id = ?) 
            WHERE id = ?
        ");
        $stmt->execute([$this->post_id, $this->post_id]);
        
        return $result;
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->user_id = (int) $data['user_id'];
        $this->post_id = (int) $data['post_id'];
        $this->parent_id = $data['parent_id'] !== null ? (int) $data['parent_id'] : null;
        $this->content = $data['content'];
        $this->score = (int) $data['score'];
        $this->created_at = $data['created_at'];
        $this->updated_at = $data['updated_at'] ?? '';
        
        if (isset($data['username'])) {
            $this->username = $data['username'];
        }
        if (isset($data['user_vote'])) {
            $this->user_vote = $data['user_vote'] !== null ? (int) $data['user_vote'] : null;
        }
    }
    
    /**
     * Get time ago string
     */
    public function getTimeAgo(): string {
        return timeAgo($this->created_at);
    }
    
    /**
     * Get depth level for indentation
     */
    public function getDepth(): int {
        return $this->parent_id ? 1 : 0;
    }
    
    /**
     * Check if comment has replies
     */
    public function hasReplies(): bool {
        return !empty($this->replies);
    }
    
    /**
     * Get reply count recursively
     */
    public function getReplyCount(): int {
        $count = count($this->replies);
        foreach ($this->replies as $reply) {
            $count += $reply->getReplyCount();
        }
        return $count;
    }
}










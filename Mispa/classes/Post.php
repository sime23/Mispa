<?php
/**
 * Post Class
 * Handles post creation, retrieval, and management
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Post {
    public ?int $id = null;
    public int $user_id = 0;
    public int $community_id = 0;
    public string $title = '';
    public ?string $content = null;
    public ?string $link_url = null;
    public ?string $image_path = null;
    public string $post_type = 'text';
    public int $score = 0;
    public int $comment_count = 0;
    public string $created_at = '';
    public string $updated_at = '';
    
    // Additional fields from joins
    public ?string $username = null;
    public ?string $community_name = null;
    public ?int $user_vote = null;
    
    /**
     * Create a new post
     */
    public static function create(int $user_id, int $community_id, string $title, 
                                   ?string $content = null, ?string $link_url = null, ?string $image_path = null): ?self {
        $db = getDB();
        
        // Validate
        if (strlen($title) < 5 || strlen($title) > 300) {
            throw new Exception("Title must be between 5 and 300 characters.");
        }
        
        $post_type = 'text';
        if ($link_url) $post_type = 'link';
        if ($image_path) $post_type = 'image';
        
        if ($post_type === 'text' && (empty($content) || strlen($content) < 10)) {
            throw new Exception("Text posts must have content of at least 10 characters.");
        }
        
        if ($post_type === 'link' && !filter_var($link_url, FILTER_VALIDATE_URL)) {
            throw new Exception("Invalid URL provided.");
        }
        
        // Insert post
        $stmt = $db->prepare("
            INSERT INTO posts (user_id, community_id, title, content, link_url, image_path, post_type) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $community_id, $title, $content, $link_url, $image_path, $post_type]);
        
        $post = new self();
        $post->id = (int) $db->lastInsertId();
        $post->user_id = $user_id;
        $post->community_id = $community_id;
        $post->title = $title;
        $post->content = $content;
        $post->link_url = $link_url;
        $post->image_path = $image_path;
        $post->post_type = $post_type;
        $post->score = 0;
        $post->comment_count = 0;
        $post->created_at = date('Y-m-d H:i:s');
        
        return $post;
    }
    
    /**
     * Get post by ID
     */
    public static function getById(int $id, ?int $current_user_id = null): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT p.*, u.username, c.name as community_name,
                   v.vote_type as user_vote
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN communities c ON p.community_id = c.id
            LEFT JOIN votes v ON p.id = v.post_id AND v.user_id = ?
            WHERE p.id = ?
        ");
        $stmt->execute([$current_user_id ?? 0, $id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $post = new self();
        $post->hydrate($data);
        
        return $post;
    }
    
    /**
     * Get posts for homepage feed
     */
    public static function getFeed(string $sort = 'hot', int $limit = 25, int $offset = 0, 
                                    ?int $current_user_id = null): array {
        $db = getDB();
        
        $orderBy = match($sort) {
            'new' => 'p.created_at DESC',
            'top' => 'p.score DESC',
            default => '((p.score * 10) / (TIMESTAMPDIFF(HOUR, p.created_at, NOW()) + 2)) DESC, p.created_at DESC'
        };
        
        $stmt = $db->prepare("
            SELECT p.*, u.username, c.name as community_name,
                   v.vote_type as user_vote
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN communities c ON p.community_id = c.id
            LEFT JOIN votes v ON p.id = v.post_id AND v.user_id = ?
            ORDER BY {$orderBy}
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$current_user_id ?? 0, $limit, $offset]);
        
        $posts = [];
        while ($data = $stmt->fetch()) {
            $post = new self();
            $post->hydrate($data);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    /**
     * Get posts by community
     */
    public static function getByCommunity(int $community_id, string $sort = 'hot', 
                                          int $limit = 25, int $offset = 0,
                                          ?int $current_user_id = null): array {
        $db = getDB();
        
        $orderBy = match($sort) {
            'new' => 'p.created_at DESC',
            'top' => 'p.score DESC',
            default => '((p.score * 10) / (TIMESTAMPDIFF(HOUR, p.created_at, NOW()) + 2)) DESC, p.created_at DESC'
        };
        
        $stmt = $db->prepare("
            SELECT p.*, u.username, c.name as community_name,
                   v.vote_type as user_vote
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN communities c ON p.community_id = c.id
            LEFT JOIN votes v ON p.id = v.post_id AND v.user_id = ?
            WHERE p.community_id = ?
            ORDER BY {$orderBy}
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$current_user_id ?? 0, $community_id, $limit, $offset]);
        
        $posts = [];
        while ($data = $stmt->fetch()) {
            $post = new self();
            $post->hydrate($data);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    /**
     * Get posts by user
     */
    public static function getByUser(int $user_id, int $limit = 10, int $offset = 0): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT p.*, u.username, c.name as community_name
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN communities c ON p.community_id = c.id
            WHERE p.user_id = ?
            ORDER BY p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$user_id, $limit, $offset]);
        
        $posts = [];
        while ($data = $stmt->fetch()) {
            $post = new self();
            $post->hydrate($data);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    /**
     * Search posts
     */
    public static function search(string $query, int $limit = 25, int $offset = 0,
                                   ?int $current_user_id = null): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT p.*, u.username, c.name as community_name,
                   v.vote_type as user_vote
            FROM posts p
            JOIN users u ON p.user_id = u.id
            JOIN communities c ON p.community_id = c.id
            LEFT JOIN votes v ON p.id = v.post_id AND v.user_id = ?
            WHERE MATCH(p.title, p.content) AGAINST(? IN BOOLEAN MODE)
               OR p.title LIKE ? OR p.content LIKE ?
            ORDER BY p.score DESC, p.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$current_user_id ?? 0, $query, $searchTerm, $searchTerm, $limit, $offset]);
        
        $posts = [];
        while ($data = $stmt->fetch()) {
            $post = new self();
            $post->hydrate($data);
            $posts[] = $post;
        }
        
        return $posts;
    }
    
    /**
     * Vote on post
     */
    public function vote(int $user_id, int $vote_type): array {
        $db = getDB();
        
        if (!in_array($vote_type, [1, -1, 0])) {
            throw new Exception("Invalid vote type.");
        }
        
        $db->beginTransaction();
        
        try {
            // Check existing vote
            $stmt = $db->prepare("SELECT vote_type FROM votes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$user_id, $this->id]);
            $existing = $stmt->fetch();
            
            $scoreChange = 0;
            
            if ($vote_type === 0) {
                // Remove vote
                if ($existing) {
                    $stmt = $db->prepare("DELETE FROM votes WHERE user_id = ? AND post_id = ?");
                    $stmt->execute([$user_id, $this->id]);
                    $scoreChange = -$existing['vote_type'];
                }
            } else {
                if ($existing) {
                    if ($existing['vote_type'] === $vote_type) {
                        // Same vote - remove it (toggle off)
                        $stmt = $db->prepare("DELETE FROM votes WHERE user_id = ? AND post_id = ?");
                        $stmt->execute([$user_id, $this->id]);
                        $scoreChange = -$vote_type;
                        $vote_type = 0;
                    } else {
                        // Change vote
                        $stmt = $db->prepare("UPDATE votes SET vote_type = ? WHERE user_id = ? AND post_id = ?");
                        $stmt->execute([$vote_type, $user_id, $this->id]);
                        $scoreChange = $vote_type - $existing['vote_type'];
                    }
                } else {
                    // New vote
                    $stmt = $db->prepare("INSERT INTO votes (user_id, post_id, vote_type) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $this->id, $vote_type]);
                    $scoreChange = $vote_type;
                }
            }
            
            // Update post score
            if ($scoreChange !== 0) {
                $stmt = $db->prepare("UPDATE posts SET score = score + ? WHERE id = ?");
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
     * Update post
     */
    public function update(?string $content = null): bool {
        $db = getDB();
        
        if ($content !== null) {
            $stmt = $db->prepare("UPDATE posts SET content = ? WHERE id = ?");
            return $stmt->execute([$content, $this->id]);
        }
        
        return false;
    }
    
    /**
     * Delete post
     */
    public function delete(): bool {
        $db = getDB();
        
        $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Update comment count
     */
    public function updateCommentCount(): void {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
        $stmt->execute([$this->id]);
        $count = (int) $stmt->fetchColumn();
        
        $stmt = $db->prepare("UPDATE posts SET comment_count = ? WHERE id = ?");
        $stmt->execute([$count, $this->id]);
        
        $this->comment_count = $count;
    }
    
    /**
     * Get comments for this post
     */
    public function getComments(): array {
        require_once __DIR__ . '/Comment.php';
        return Comment::getByPost($this->id);
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->user_id = (int) $data['user_id'];
        $this->community_id = (int) $data['community_id'];
        $this->title = $data['title'];
        $this->content = $data['content'];
        $this->link_url = $data['link_url'];
        $this->image_path = $data['image_path'] ?? null;
        $this->post_type = $data['post_type'];
        $this->score = (int) $data['score'];
        $this->comment_count = (int) $data['comment_count'];
        $this->created_at = $data['created_at'];
        $this->updated_at = $data['updated_at'] ?? '';
        
        if (isset($data['username'])) {
            $this->username = $data['username'];
        }
        if (isset($data['community_name'])) {
            $this->community_name = $data['community_name'];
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
     * Get URL
     */
    public function getUrl(): string {
        return '/post.php?id=' . $this->id;
    }
    
    /**
     * Get short content for preview
     */
    public function getPreview(int $length = 200): string {
        if ($this->post_type === 'link') {
            return $this->link_url ?? '';
        }
        if ($this->post_type === 'image') {
            return 'Image Post';
        }
        $content = strip_tags($this->content ?? '');
        if (strlen($content) > $length) {
            return substr($content, 0, $length) . '...';
        }
        return $content;
    }
}










<?php
/**
 * Community Class
 * Handles Community functionality
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Community {
    public ?int $id = null;
    public string $name = '';
    public ?string $description = null;
    public ?string $icon_url = null;
    public ?string $banner_url = null;
    public int $creator_id = 0;
    public int $member_count = 0;
    public string $created_at = '';
    
    /**
     * Create a new community
     */
    public static function create(string $name, string $description, int $creator_id): ?self {
        $db = getDB();
        
        // Validate name
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z0-9_]{3,50}$/', $name)) {
            throw new Exception("Community name must be 3-50 characters, lowercase letters, numbers, and underscores only.");
        }
        
        if (strlen($description) > 500) {
            throw new Exception("Description must be 500 characters or less.");
        }
        
        // Check if name exists
        $stmt = $db->prepare("SELECT id FROM communities WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            throw new Exception("Community name already exists.");
        }
        
        // Insert community
        $stmt = $db->prepare("INSERT INTO communities (name, description, creator_id) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description, $creator_id]);
        
        $community = new self();
        $community->id = (int) $db->lastInsertId();
        $community->name = $name;
        $community->description = $description;
        $community->creator_id = $creator_id;
        $community->member_count = 0;
        $community->created_at = date('Y-m-d H:i:s');
        
        // Auto-join creator
        $community->join($creator_id);
        
        return $community;
    }
    
    /**
     * Get community by ID
     */
    public static function getById(int $id): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM communities WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $community = new self();
        $community->hydrate($data);
        
        return $community;
    }
    
    /**
     * Get community by name
     */
    public static function getByName(string $name): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM communities WHERE name = ?");
        $stmt->execute([strtolower(trim($name))]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $community = new self();
        $community->hydrate($data);
        
        return $community;
    }
    
    /**
     * Get all communities
     */
    public static function getAll(string $sort = 'member_count', int $limit = 50): array {
        $db = getDB();
        
        $allowedSorts = ['member_count', 'created_at', 'name'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'member_count';
        }
        
        $stmt = $db->prepare("SELECT * FROM communities ORDER BY {$sort} DESC LIMIT ?");
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Search communities
     */
    public static function search(string $query, int $limit = 20): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT * FROM communities 
            WHERE name LIKE ? OR description LIKE ?
            ORDER BY member_count DESC
            LIMIT ?
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$searchTerm, $searchTerm, $limit]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get trending communities
     */
    public static function getTrending(int $limit = 5): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT c.*, COUNT(p.id) as recent_posts
            FROM communities c
            LEFT JOIN posts p ON c.id = p.community_id 
                AND p.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            GROUP BY c.id
            ORDER BY recent_posts DESC, c.member_count DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Join community
     */
    public function join(int $user_id): bool {
        $db = getDB();
        
        try {
            $stmt = $db->prepare("INSERT IGNORE INTO community_members (user_id, community_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $this->id]);
            
            if ($stmt->rowCount() > 0) {
                // Update member count
                $stmt = $db->prepare("UPDATE communities SET member_count = member_count + 1 WHERE id = ?");
                $stmt->execute([$this->id]);
                $this->member_count++;
                return true;
            }
        } catch (PDOException $e) {
            // Already a member
        }
        
        return false;
    }
    
    /**
     * Leave community
     */
    public function leave(int $user_id): bool {
        $db = getDB();
        
        $stmt = $db->prepare("DELETE FROM community_members WHERE user_id = ? AND community_id = ?");
        $stmt->execute([$user_id, $this->id]);
        
        if ($stmt->rowCount() > 0) {
            // Update member count
            $stmt = $db->prepare("UPDATE communities SET member_count = member_count - 1 WHERE id = ?");
            $stmt->execute([$this->id]);
            $this->member_count--;
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if user is a member
     */
    public function isMember(int $user_id): bool {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT id FROM community_members WHERE user_id = ? AND community_id = ?");
        $stmt->execute([$user_id, $this->id]);
        
        return (bool) $stmt->fetch();
    }
    
    /**
     * Get posts in this community
     */
    public function getPosts(string $sort = 'hot', int $limit = 25, int $offset = 0): array {
        require_once __DIR__ . '/Post.php';
        return Post::getByCommunity($this->id, $sort, $limit, $offset);
    }
    
    /**
     * Update community
     */
    public function update(?string $description = null, ?string $icon_url = null, ?string $banner_url = null): bool {
        $db = getDB();
        
        $updates = [];
        $params = [];
        
        if ($description !== null) {
            $updates[] = "description = ?";
            $params[] = $description;
        }
        
        if ($icon_url !== null) {
            $updates[] = "icon_url = ?";
            $params[] = $icon_url;
        }
        
        if ($banner_url !== null) {
            $updates[] = "banner_url = ?";
            $params[] = $banner_url;
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $this->id;
        $sql = "UPDATE communities SET " . implode(", ", $updates) . " WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->name = $data['name'];
        $this->description = $data['description'];
        $this->icon_url = $data['icon_url'];
        $this->banner_url = $data['banner_url'];
        $this->creator_id = (int) $data['creator_id'];
        $this->member_count = (int) $data['member_count'];
        $this->created_at = $data['created_at'];
    }
    
    /**
     * Get display name (capitalized)
     */
    public function getDisplayName(): string {
        return 'r/' . $this->name;
    }
    
    /**
     * Get URL
     */
    public function getUrl(): string {
        return '/community.php?name=' . urlencode($this->name);
    }
}









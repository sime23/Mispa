<?php
/**
 * User Class
 * Handles user authentication and profile management
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class User {
    public ?int $id = null;
    public string $username = '';
    public string $email = '';
    public ?string $avatar_url = null;
    public ?string $bio = null;
    public int $karma = 0;
    public string $role = 'user';
    public bool $is_banned = false;
    public ?string $banned_at = null;
    public ?string $banned_reason = null;
    public string $created_at = '';
    
    private ?string $password_hash = null;
    
    /**
     * Role constants
     */
    public const ROLE_USER = 'user';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_ADMIN = 'admin';
    
    /**
     * Register a new user
     */
    public static function register(string $username, string $email, string $password): ?self {
        $db = getDB();
        
        // Validate inputs
        if (strlen($username) < 3 || strlen($username) > 50) {
            throw new Exception("Username must be between 3 and 50 characters.");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address.");
        }
        
        if (strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters long.");
        }
        
        // Check if username or email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            throw new Exception("Username or email already exists.");
        }
        
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Insert user
        $stmt = $db->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $passwordHash]);
        
        $user = new self();
        $user->id = (int) $db->lastInsertId();
        $user->username = $username;
        $user->email = $email;
        $user->created_at = date('Y-m-d H:i:s');
        
        return $user;
    }
    
    /**
     * Login user
     */
    public static function login(string $usernameOrEmail, string $password): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
        $data = $stmt->fetch();
        
        if (!$data || !password_verify($password, $data['password_hash'])) {
            return null;
        }
        
        // Check if user is banned
        if ($data['is_banned']) {
            throw new Exception("Your account has been banned. Reason: " . ($data['banned_reason'] ?: 'No reason provided'));
        }
        
        $user = new self();
        $user->hydrate($data);
        
        // Update session with role
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['user_role'] = $user->role;
        
        return $user;
    }
    
    /**
     * Get user by ID
     */
    public static function getById(int $id): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $user = new self();
        $user->hydrate($data);
        
        return $user;
    }
    
    /**
     * Get user by username
     */
    public static function getByUsername(string $username): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $user = new self();
        $user->hydrate($data);
        
        return $user;
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool {
        return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
    }
    
    /**
     * Get current logged in user
     */
    public static function getCurrentUser(): ?self {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        return self::getById($_SESSION['user_id']);
    }
    
    /**
     * Logout user
     */
    public static function logout(): void {
        session_destroy();
        $_SESSION = [];
    }
    
    /**
     * Update user profile
     */
    public function updateProfile(?string $bio = null, ?string $avatar_url = null): bool {
        $db = getDB();
        
        $updates = [];
        $params = [];
        
        if ($bio !== null) {
            $updates[] = "bio = ?";
            $params[] = substr($bio, 0, 500);
        }
        
        if ($avatar_url !== null) {
            $updates[] = "avatar_url = ?";
            $params[] = $avatar_url;
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $this->id;
        $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Update karma
     */
    public function updateKarma(): void {
        $db = getDB();
        
        $stmt = $db->prepare("
            UPDATE users 
            SET karma = (
                SELECT COALESCE(SUM(score), 0) FROM posts WHERE user_id = ?
            ) + (
                SELECT COALESCE(SUM(score), 0) FROM comments WHERE user_id = ?
            )
            WHERE id = ?
        ");
        $stmt->execute([$this->id, $this->id, $this->id]);
        
        // Refresh karma value
        $stmt = $db->prepare("SELECT karma FROM users WHERE id = ?");
        $stmt->execute([$this->id]);
        $this->karma = (int) $stmt->fetchColumn();
    }
    
    /**
     * Get user's posts
     */
    public function getPosts(int $limit = 10, int $offset = 0): array {
        require_once __DIR__ . '/Post.php';
        return Post::getByUser($this->id, $limit, $offset);
    }
    
    /**
     * Get user's comments
     */
    public function getComments(int $limit = 10, int $offset = 0): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT c.*, p.title as post_title, p.id as post_id,
                   comm.name as community_name
            FROM comments c
            JOIN posts p ON c.post_id = p.id
            JOIN communities comm ON p.community_id = comm.id
            WHERE c.user_id = ?
            ORDER BY c.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$this->id, $limit, $offset]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get user's joined communities
     */
    public function getJoinedCommunities(): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT c.*, cm.joined_at
            FROM communities c
            JOIN community_members cm ON c.id = cm.community_id
            WHERE cm.user_id = ?
            ORDER BY cm.joined_at DESC
        ");
        $stmt->execute([$this->id]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->username = $data['username'];
        $this->email = $data['email'];
        $this->password_hash = $data['password_hash'];
        $this->avatar_url = $data['avatar_url'];
        $this->bio = $data['bio'];
        $this->karma = (int) $data['karma'];
        $this->role = $data['role'] ?? 'user';
        $this->is_banned = (bool) ($data['is_banned'] ?? 0);
        $this->banned_at = $data['banned_at'] ?? null;
        $this->banned_reason = $data['banned_reason'] ?? null;
        $this->created_at = $data['created_at'];
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin(): bool {
        return $this->role === self::ROLE_ADMIN;
    }
    
    /**
     * Check if user is moderator
     */
    public function isModerator(): bool {
        return $this->role === self::ROLE_MODERATOR || $this->role === self::ROLE_ADMIN;
    }
    
    /**
     * Check if user is staff (admin or moderator)
     */
    public function isStaff(): bool {
        return $this->isModerator();
    }
    
    /**
     * Ban user
     */
    public function ban(?string $reason = null): bool {
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET is_banned = 1, banned_at = CURRENT_TIMESTAMP, banned_reason = ? WHERE id = ?");
        return $stmt->execute([$reason, $this->id]);
    }
    
    /**
     * Unban user
     */
    public function unban(): bool {
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET is_banned = 0, banned_at = NULL, banned_reason = NULL WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
    
    /**
     * Change user role
     */
    public function setRole(string $role): bool {
        if (!in_array($role, [self::ROLE_USER, self::ROLE_MODERATOR, self::ROLE_ADMIN])) {
            throw new Exception("Invalid role.");
        }
        
        $db = getDB();
        $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
        return $stmt->execute([$role, $this->id]);
    }
    
    /**
     * Get all users with filtering
     */
    public static function getAll(string $search = '', string $role = 'all', string $status = 'all', int $limit = 50, int $offset = 0): array {
        $db = getDB();
        
        $sql = "SELECT * FROM users WHERE 1=1";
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
        
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $users = [];
        while ($data = $stmt->fetch()) {
            $user = new self();
            $user->hydrate($data);
            $users[] = $user;
        }
        
        return $users;
    }
    
    /**
     * Get user count
     */
    public static function getCount(): int {
        $db = getDB();
        return (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }
    
    /**
     * Get banned user count
     */
    public static function getBannedCount(): int {
        $db = getDB();
        return (int) $db->query("SELECT COUNT(*) FROM users WHERE is_banned = 1")->fetchColumn();
    }
    
    /**
     * Get role badge class
     */
    public function getRoleBadgeClass(): string {
        return match($this->role) {
            self::ROLE_ADMIN => 'bg-red-500/20 text-red-400 border-red-500/50',
            self::ROLE_MODERATOR => 'bg-green-500/20 text-green-400 border-green-500/50',
            default => 'bg-gray-500/20 text-gray-400 border-gray-500/50'
        };
    }
    
    /**
     * Get role label
     */
    public function getRoleLabel(): string {
        return match($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_MODERATOR => 'Moderator',
            default => 'User'
        };
    }
    
    /**
     * Get initials for avatar placeholder
     */
    public function getInitials(): string {
        return strtoupper(substr($this->username, 0, 2));
    }
    
    /**
     * Get avatar URL or placeholder
     */
    public function getAvatarUrl(): string {
        if ($this->avatar_url) {
            return htmlspecialchars($this->avatar_url);
        }
        return '';
    }

    /**
     * Delete user
     */
    public function delete(): bool {
        $db = getDB();
        
        // Log the action before deletion (optional but good practice)
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$this->id]);
    }
}









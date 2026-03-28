<?php
/**
 * AuditLog Class
 * Tracks moderator and admin actions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class AuditLog {
    public ?int $id = null;
    public int $user_id = 0;
    public string $action = '';
    public string $target_type = '';
    public ?int $target_id = null;
    public ?string $old_value = null;
    public ?string $new_value = null;
    public ?string $ip_address = null;
    public ?string $user_agent = null;
    public string $created_at = '';
    
    // Joined field
    public ?string $username = null;
    
    /**
     * Log an action
     */
    public static function log(int $user_id, string $action, string $target_type, 
                                ?int $target_id = null, ?string $old_value = null, 
                                ?string $new_value = null): ?self {
        $db = getDB();
        
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $stmt = $db->prepare("
            INSERT INTO audit_logs (user_id, action, target_type, target_id, old_value, new_value, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$user_id, $action, $target_type, $target_id, $old_value, $new_value, $ip_address, $user_agent]);
        
        $log = new self();
        $log->id = (int) $db->lastInsertId();
        $log->user_id = $user_id;
        $log->action = $action;
        $log->target_type = $target_type;
        $log->target_id = $target_id;
        $log->old_value = $old_value;
        $log->new_value = $new_value;
        $log->ip_address = $ip_address;
        $log->user_agent = $user_agent;
        $log->created_at = date('Y-m-d H:i:s');
        
        return $log;
    }
    
    /**
     * Get all logs with filtering
     */
    public static function getAll(?string $action = null, ?string $target_type = null, 
                                   int $limit = 50, int $offset = 0): array {
        $db = getDB();
        
        $sql = "
            SELECT al.*, u.username
            FROM audit_logs al
            JOIN users u ON al.user_id = u.id
        ";
        
        $params = [];
        $conditions = [];
        
        if ($action) {
            $conditions[] = "al.action = ?";
            $params[] = $action;
        }
        
        if ($target_type) {
            $conditions[] = "al.target_type = ?";
            $params[] = $target_type;
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $logs = [];
        while ($data = $stmt->fetch()) {
            $log = new self();
            $log->hydrate($data);
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get logs for a specific user
     */
    public static function getByUser(int $user_id, int $limit = 50): array {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT al.*, u.username
            FROM audit_logs al
            JOIN users u ON al.user_id = u.id
            WHERE al.user_id = ?
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$user_id, $limit]);
        
        $logs = [];
        while ($data = $stmt->fetch()) {
            $log = new self();
            $log->hydrate($data);
            $logs[] = $log;
        }
        
        return $logs;
    }
    
    /**
     * Get recent logs
     */
    public static function getRecent(int $limit = 10): array {
        return self::getAll(null, null, $limit);
    }
    
    /**
     * Get action counts for statistics
     */
    public static function getActionCounts(string $period = 'today'): array {
        $db = getDB();
        
        $dateFilter = match($period) {
            'today' => 'DATE(created_at) = CURDATE()',
            'week' => 'created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)',
            'month' => 'created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)',
            default => '1=1'
        };
        
        $stmt = $db->query("
            SELECT action, COUNT(*) as count
            FROM audit_logs
            WHERE {$dateFilter}
            GROUP BY action
            ORDER BY count DESC
        ");
        
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    /**
     * Get action label for display
     */
    public function getActionLabel(): string {
        return match($this->action) {
            'user_banned' => 'Banned User',
            'user_unbanned' => 'Unbanned User',
            'user_role_changed' => 'Changed User Role',
            'user_warned' => 'Warned User',
            'post_deleted' => 'Deleted Post',
            'comment_deleted' => 'Deleted Comment',
            'report_resolved' => 'Resolved Report',
            'report_dismissed' => 'Dismissed Report',
            'setting_updated' => 'Updated Setting',
            'community_created' => 'Created Community',
            'community_deleted' => 'Deleted Community',
            default => ucwords(str_replace('_', ' ', $this->action))
        };
    }
    
    /**
     * Get action icon
     */
    public function getActionIcon(): string {
        return match($this->action) {
            'user_banned' => '🚫',
            'user_unbanned' => '✅',
            'user_role_changed' => '👤',
            'user_warned' => '⚠️',
            'post_deleted', 'comment_deleted' => '🗑️',
            'report_resolved' => '✓',
            'report_dismissed' => '✗',
            'setting_updated' => '⚙️',
            default => '📝'
        };
    }
    
    /**
     * Get action color class
     */
    public function getActionColorClass(): string {
        return match($this->action) {
            'user_banned', 'post_deleted', 'comment_deleted' => 'text-red-400',
            'user_unbanned', 'report_resolved' => 'text-green-400',
            'user_warned' => 'text-yellow-400',
            'user_role_changed' => 'text-blue-400',
            'setting_updated' => 'text-purple-400',
            default => 'text-gray-400'
        };
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->user_id = (int) $data['user_id'];
        $this->action = $data['action'];
        $this->target_type = $data['target_type'];
        $this->target_id = $data['target_id'] !== null ? (int) $data['target_id'] : null;
        $this->old_value = $data['old_value'];
        $this->new_value = $data['new_value'];
        $this->ip_address = $data['ip_address'];
        $this->user_agent = $data['user_agent'];
        $this->created_at = $data['created_at'];
        
        if (isset($data['username'])) {
            $this->username = $data['username'];
        }
    }
    
    /**
     * Get time ago
     */
    public function getTimeAgo(): string {
        return timeAgo($this->created_at);
    }
}









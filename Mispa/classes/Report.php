<?php
/**
 * Report Class
 * Handles content reporting system
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class Report {
    public ?int $id = null;
    public int $reporter_id = 0;
    public ?int $post_id = null;
    public ?int $comment_id = null;
    public string $reason = '';
    public ?string $details = null;
    public string $status = 'pending';
    public ?int $resolved_by = null;
    public ?string $resolved_at = null;
    public ?string $resolution_note = null;
    public string $created_at = '';
    
    // Joined fields
    public ?string $reporter_username = null;
    public ?string $resolver_username = null;
    public ?string $post_title = null;
    public ?string $comment_content = null;
    public ?string $content_author = null;
    
    /**
     * Report reasons
     */
    public const REASONS = [
        'spam' => 'Spam',
        'harassment' => 'Harassment or Bullying',
        'hate_speech' => 'Hate Speech',
        'misinformation' => 'Misinformation',
        'violence' => 'Violence or Threats',
        'sexual_content' => 'Sexual Content',
        'self_harm' => 'Self-Harm or Suicide',
        'copyright' => 'Copyright Violation',
        'impersonation' => 'Impersonation',
        'other' => 'Other'
    ];
    
    /**
     * Create a new report
     */
    public static function create(int $reporter_id, string $reason, ?string $details = null, 
                                   ?int $post_id = null, ?int $comment_id = null): ?self {
        $db = getDB();
        
        // Validate
        if (empty($reason)) {
            throw new Exception("Report reason is required.");
        }
        
        if (!$post_id && !$comment_id) {
            throw new Exception("Must specify either post_id or comment_id.");
        }
        
        if ($post_id && $comment_id) {
            throw new Exception("Cannot report both post and comment at once.");
        }
        
        // Check if user already reported this content
        $stmt = $db->prepare("
            SELECT id FROM reports 
            WHERE reporter_id = ? AND status = 'pending'
            AND ((post_id = ? AND post_id IS NOT NULL) OR (comment_id = ? AND comment_id IS NOT NULL))
        ");
        $stmt->execute([$reporter_id, $post_id, $comment_id]);
        if ($stmt->fetch()) {
            throw new Exception("You have already reported this content.");
        }
        
        // Insert report
        $stmt = $db->prepare("
            INSERT INTO reports (reporter_id, post_id, comment_id, reason, details) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$reporter_id, $post_id, $comment_id, $reason, $details]);
        
        $report = new self();
        $report->id = (int) $db->lastInsertId();
        $report->reporter_id = $reporter_id;
        $report->post_id = $post_id;
        $report->comment_id = $comment_id;
        $report->reason = $reason;
        $report->details = $details;
        $report->status = 'pending';
        $report->created_at = date('Y-m-d H:i:s');
        
        return $report;
    }
    
    /**
     * Get report by ID
     */
    public static function getById(int $id): ?self {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT r.*, 
                   u1.username as reporter_username,
                   u2.username as resolver_username,
                   p.title as post_title,
                   c.content as comment_content,
                   u3.username as content_author
            FROM reports r
            JOIN users u1 ON r.reporter_id = u1.id
            LEFT JOIN users u2 ON r.resolved_by = u2.id
            LEFT JOIN posts p ON r.post_id = p.id
            LEFT JOIN comments c ON r.comment_id = c.id
            LEFT JOIN users u3 ON (p.user_id = u3.id OR c.user_id = u3.id)
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        $report = new self();
        $report->hydrate($data);
        
        return $report;
    }
    
    /**
     * Get all reports with filtering
     */
    public static function getAll(string $status = 'all', int $limit = 50, int $offset = 0): array {
        $db = getDB();
        
        $sql = "
            SELECT r.*, 
                   u1.username as reporter_username,
                   u2.username as resolver_username,
                   p.title as post_title,
                   c.content as comment_content,
                   COALESCE(u3.username, u4.username) as content_author
            FROM reports r
            JOIN users u1 ON r.reporter_id = u1.id
            LEFT JOIN users u2 ON r.resolved_by = u2.id
            LEFT JOIN posts p ON r.post_id = p.id
            LEFT JOIN comments c ON r.comment_id = c.id
            LEFT JOIN users u3 ON p.user_id = u3.id
            LEFT JOIN users u4 ON c.user_id = u4.id
        ";
        
        $params = [];
        if ($status !== 'all') {
            $sql .= " WHERE r.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY r.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        $reports = [];
        while ($data = $stmt->fetch()) {
            $report = new self();
            $report->hydrate($data);
            $reports[] = $report;
        }
        
        return $reports;
    }
    
    /**
     * Get pending reports count
     */
    public static function getPendingCount(): int {
        $db = getDB();
        $stmt = $db->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
        return (int) $stmt->fetchColumn();
    }
    
    /**
     * Resolve a report
     */
    public function resolve(int $resolver_id, string $resolution, ?string $note = null): bool {
        $db = getDB();
        
        if (!in_array($resolution, ['resolved', 'dismissed'])) {
            throw new Exception("Invalid resolution status.");
        }
        
        $stmt = $db->prepare("
            UPDATE reports 
            SET status = ?, resolved_by = ?, resolved_at = CURRENT_TIMESTAMP, resolution_note = ?
            WHERE id = ?
        ");
        
        return $stmt->execute([$resolution, $resolver_id, $note, $this->id]);
    }
    
    /**
     * Get the reported content URL
     */
    public function getContentUrl(): string {
        if ($this->post_id) {
            return '/post.php?id=' . $this->post_id;
        } elseif ($this->comment_id) {
            // Need to get post_id from comment
            $db = getDB();
            $stmt = $db->prepare("SELECT post_id FROM comments WHERE id = ?");
            $stmt->execute([$this->comment_id]);
            $post_id = $stmt->fetchColumn();
            return '/post.php?id=' . $post_id . '#comment-' . $this->comment_id;
        }
        return '#';
    }
    
    /**
     * Get content preview
     */
    public function getContentPreview(int $length = 100): string {
        if ($this->post_title) {
            return 'Post: ' . $this->post_title;
        } elseif ($this->comment_content) {
            $content = strip_tags($this->comment_content);
            if (strlen($content) > $length) {
                return 'Comment: ' . substr($content, 0, $length) . '...';
            }
            return 'Comment: ' . $content;
        }
        return 'Unknown content';
    }
    
    /**
     * Get reason label
     */
    public function getReasonLabel(): string {
        return self::REASONS[$this->reason] ?? $this->reason;
    }
    
    /**
     * Get status badge class
     */
    public function getStatusBadgeClass(): string {
        return match($this->status) {
            'pending' => 'bg-yellow-500/20 text-yellow-400 border-yellow-500/50',
            'resolved' => 'bg-green-500/20 text-green-400 border-green-500/50',
            'dismissed' => 'bg-gray-500/20 text-gray-400 border-gray-500/50',
            default => 'bg-gray-500/20 text-gray-400'
        };
    }
    
    /**
     * Hydrate object from database row
     */
    private function hydrate(array $data): void {
        $this->id = (int) $data['id'];
        $this->reporter_id = (int) $data['reporter_id'];
        $this->post_id = $data['post_id'] !== null ? (int) $data['post_id'] : null;
        $this->comment_id = $data['comment_id'] !== null ? (int) $data['comment_id'] : null;
        $this->reason = $data['reason'];
        $this->details = $data['details'];
        $this->status = $data['status'];
        $this->resolved_by = $data['resolved_by'] !== null ? (int) $data['resolved_by'] : null;
        $this->resolved_at = $data['resolved_at'];
        $this->resolution_note = $data['resolution_note'];
        $this->created_at = $data['created_at'];
        
        if (isset($data['reporter_username'])) {
            $this->reporter_username = $data['reporter_username'];
        }
        if (isset($data['resolver_username'])) {
            $this->resolver_username = $data['resolver_username'];
        }
        if (isset($data['post_title'])) {
            $this->post_title = $data['post_title'];
        }
        if (isset($data['comment_content'])) {
            $this->comment_content = $data['comment_content'];
        }
        if (isset($data['content_author'])) {
            $this->content_author = $data['content_author'];
        }
    }
    
    /**
     * Get time ago
     */
    public function getTimeAgo(): string {
        return timeAgo($this->created_at);
    }
}









<?php
/**
 * Moderator Resolve Report Action Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_middleware.php';
require_once __DIR__ . '/../classes/Report.php';
require_once __DIR__ . '/../classes/Post.php';
require_once __DIR__ . '/../classes/Comment.php';
require_once __DIR__ . '/../classes/AuditLog.php';

header('Content-Type: application/json');

requireModerator();

$input = json_decode(file_get_contents('php://input'), true);

if ($input === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input.']);
    exit;
}

$reportId = intval($input['report_id'] ?? 0);
$action = $input['action'] ?? '';
$note = trim($input['note'] ?? '');

if (!$reportId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid report ID.']);
    exit;
}

if (!in_array($action, ['delete', 'warn', 'dismiss'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    exit;
}

$currentUser = User::getCurrentUser();
$report = Report::getById($reportId);

if (!$report) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Report #' . $reportId . ' not found.']);
    exit;
}

try {
    $db = getDB();
    $db->beginTransaction();
    
    switch ($action) {
        case 'delete':
            // Delete the reported content
            if ($report->post_id) {
                $post = Post::getById($report->post_id);
                if ($post) {
                    $post->delete();
                    AuditLog::log($currentUser->id, 'post_deleted', 'post', $post->id, null, 'Deleted via report #' . $reportId);
                }
            } elseif ($report->comment_id) {
                $comment = Comment::getById($report->comment_id);
                if ($comment) {
                    $comment->delete();
                    AuditLog::log($currentUser->id, 'comment_deleted', 'comment', $comment->id, null, 'Deleted via report #' . $reportId);
                }
            }
            $report->resolve($currentUser->id, 'resolved', $note);
            AuditLog::log($currentUser->id, 'report_resolved', 'report', $report->id, null, 'Content deleted. ' . $note);
            break;
            
        case 'warn':
            // Resolve report
            $report->resolve($currentUser->id, 'resolved', $note);
            
            // Get user to warn
            $targetUserId = 0;
            if ($report->post_id) {
                $post = Post::getById($report->post_id);
                if ($post) $targetUserId = $post->user_id;
            } elseif ($report->comment_id) {
                $comment = Comment::getById($report->comment_id);
                if ($comment) $targetUserId = $comment->user_id;
            }
            
            if ($targetUserId > 0) {
                // Insert into user_warnings table
                $stmt = $db->prepare("
                    INSERT INTO user_warnings (user_id, warned_by, reason, post_id, comment_id) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $targetUserId, 
                    $currentUser->id, 
                    $note ?: $report->getReasonLabel(),
                    $report->post_id,
                    $report->comment_id
                ]);
                
                AuditLog::log($currentUser->id, 'user_warned', 'user', $targetUserId, null, 'User warned via report #' . $reportId . '. ' . $note);
            } else {
                AuditLog::log($currentUser->id, 'user_warned', 'user', null, null, 'User warned via report #' . $reportId . ' (But content was already gone). ' . $note);
            }
            break;
            
        case 'dismiss':
            $report->resolve($currentUser->id, 'dismissed', $note);
            AuditLog::log($currentUser->id, 'report_dismissed', 'report', $report->id, null, $note);
            break;
    }
    
    $db->commit();
    
    echo json_encode(['success' => true, 'message' => 'Report resolved successfully.']);
} catch (Exception $e) {
    $db->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









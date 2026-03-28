<?php
/**
 * Submit Report Action Handler
 * For users to report posts/comments
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Report.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

startSession();

if (!User::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to report content.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$postId = !empty($input['post_id']) ? intval($input['post_id']) : null;
$commentId = !empty($input['comment_id']) ? intval($input['comment_id']) : null;
$reason = $input['reason'] ?? '';
$details = trim($input['details'] ?? '');

if (!$reason) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please select a reason.']);
    exit;
}

if (!$postId && !$commentId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No content specified.']);
    exit;
}

$currentUser = User::getCurrentUser();

try {
    $report = Report::create($currentUser->id, $reason, $details, $postId, $commentId);
    
    echo json_encode([
        'success' => true,
        'message' => 'Thank you for your report. Our moderators will review it.',
        'report_id' => $report->id
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}









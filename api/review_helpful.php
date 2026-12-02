<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$reviewId = (int) ($input['review_id'] ?? 0);
if ($reviewId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid review ID']);
    exit;
}

$pdo = get_db();
$pdo->prepare('UPDATE reviews SET helpful_count = helpful_count + 1 WHERE id = ?')->execute([$reviewId]);
$stmt = $pdo->prepare('SELECT helpful_count FROM reviews WHERE id = ?');
$stmt->execute([$reviewId]);
$cnt = (int) $stmt->fetchColumn();

echo json_encode(['success' => true, 'helpful_count' => $cnt]);

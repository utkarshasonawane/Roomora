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

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$propertyId = (int) ($input['property_id'] ?? 0);
if ($propertyId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid property ID']);
    exit;
}

$pdo = get_db();
$check = $pdo->prepare('SELECT id FROM wishlists WHERE student_id = ? AND property_id = ?');
$check->execute([$user['id'], $propertyId]);
$existing = $check->fetchColumn();

if ($existing) {
    $pdo->prepare('DELETE FROM wishlists WHERE id = ?')->execute([$existing]);
    echo json_encode(['success' => true, 'saved' => false]);
} else {
    $pdo->prepare('INSERT INTO wishlists (student_id, property_id) VALUES (?, ?)')->execute([$user['id'], $propertyId]);
    echo json_encode(['success' => true, 'saved' => true]);
}

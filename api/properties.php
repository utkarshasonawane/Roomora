<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

$pdo = get_db();
$filters = [
    'q'             => trim($_GET['q'] ?? ''),
    'city'          => trim($_GET['city'] ?? ''),
    'college'       => trim($_GET['college'] ?? ''),
    'property_type' => trim($_GET['property_type'] ?? ''),
    'min_rent'      => trim($_GET['min_rent'] ?? ''),
    'max_rent'      => trim($_GET['max_rent'] ?? ''),
    'sort'          => trim($_GET['sort'] ?? 'featured'),
];

$rows = search_properties($pdo, $filters);
echo json_encode(['success' => true, 'count' => count($rows), 'properties' => $rows]);

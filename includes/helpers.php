<?php
/**
 * ROOMORA - Common Utility & Query Helpers
 */

/**
 * HTML-escape output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format Indian Rupee amount.
 */
function format_inr(int|float $amount): string
{
    $num = (int) round($amount);
    $str = (string) $num;
    if (strlen($str) <= 3) {
        return '₹' . $str;
    }
    $last3 = substr($str, -3);
    $rest = substr($str, 0, -3);
    $restFormatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    return '₹' . $restFormatted . ',' . $last3;
}

/**
 * Calculate Haversine distance in kilometers between two coordinates.
 */
function calculate_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 2);
}

/**
 * Estimate travel time text from distance in km.
 */
function estimate_travel_time(float $km): string
{
    if ($km <= 1.2) {
        $mins = max(2, (int) round($km * 12));
        return $mins . ' min walk';
    }
    $mins = max(4, (int) round($km * 3.2));
    return $mins . ' min drive';
}

/**
 * Render star icons as HTML.
 */
function render_stars(float $rating): string
{
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.4 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = '<span class="stars-row" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    for ($i = 0; $i < $full; $i++) {
        $html .= '<span class="star filled">&#9733;</span>';
    }
    if ($half) {
        $html .= '<span class="star filled">&#9733;</span>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $html .= '<span class="star empty">&#9733;</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Create a user notification.
 */
function create_notification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $link]);
}

/**
 * Count unread notifications for a user.
 */
function count_unread_notifications(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Fetch student wishlisted property IDs.
 */
function get_user_wishlist_ids(PDO $pdo, ?int $userId): array
{
    if (!$userId) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT property_id FROM wishlists WHERE student_id = ?');
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Search approved properties with rich filters and optional college distance sorting.
 */
function search_properties(PDO $pdo, array $filters = []): array
{
    $where = ["p.approval_status = 'approved'", 'p.is_active = 1'];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = '(p.title LIKE ? OR p.city LIKE ? OR p.locality LIKE ? OR p.nearby_college LIKE ? OR p.address LIKE ?)';
        $term = '%' . trim($filters['q']) . '%';
        array_push($params, $term, $term, $term, $term, $term);
    }
    if (!empty($filters['city'])) {
        $where[] = 'p.city = ?';
        $params[] = $filters['city'];
    }
    if (!empty($filters['property_type'])) {
        $where[] = 'p.property_type = ?';
        $params[] = $filters['property_type'];
    }
    if (!empty($filters['sharing_type'])) {
        $where[] = 'p.sharing_type = ?';
        $params[] = $filters['sharing_type'];
    }
    if (!empty($filters['gender'])) {
        $where[] = 'p.gender_preference = ?';
        $params[] = $filters['gender'];
    }
    if (!empty($filters['min_rent'])) {
        $where[] = 'p.monthly_rent >= ?';
        $params[] = (int) $filters['min_rent'];
    }
    if (!empty($filters['max_rent'])) {
        $where[] = 'p.monthly_rent <= ?';
        $params[] = (int) $filters['max_rent'];
    }
    if (!empty($filters['max_deposit'])) {
        $where[] = 'p.security_deposit <= ?';
        $params[] = (int) $filters['max_deposit'];
    }
    if (!empty($filters['furnished'])) {
        $where[] = 'p.furnished_status = ?';
        $params[] = $filters['furnished'];
    }
    if (!empty($filters['availability'])) {
        $where[] = 'p.availability_status = ?';
        $params[] = $filters['availability'];
    }
    if (!empty($filters['food'])) {
        $where[] = 'p.food_included = 1';
    }
    if (!empty($filters['facilities']) && is_array($filters['facilities'])) {
        foreach ($filters['facilities'] as $fac) {
            $where[] = 'p.facilities LIKE ?';
            $params[] = '%' . $fac . '%';
        }
    }

    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT
            p.*,
            u.name AS owner_name,
            u.phone AS owner_phone,
            COALESCE(
                (SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1),
                'uploads/properties/demo-pg-1.svg'
            ) AS primary_image,
            COALESCE((SELECT ROUND(AVG(r.overall_rating), 1) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active'), 0) AS avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active') AS review_count
        FROM properties p
        JOIN users u ON u.id = p.owner_id
        WHERE {$whereSql}
    ";

    $sort = $filters['sort'] ?? 'featured';
    switch ($sort) {
        case 'rent_asc':
            $sql .= ' ORDER BY p.monthly_rent ASC';
            break;
        case 'rent_desc':
            $sql .= ' ORDER BY p.monthly_rent DESC';
            break;
        case 'rating':
            $sql .= ' ORDER BY avg_rating DESC, review_count DESC';
            break;
        case 'newest':
            $sql .= ' ORDER BY p.created_at DESC';
            break;
        default:
            $sql .= ' ORDER BY p.is_featured DESC, avg_rating DESC, p.created_at DESC';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Attach distance from selected college if provided
    $collegeName = $filters['college'] ?? '';
    $colleges = ROOMORA_COLLEGES;
    if ($collegeName !== '' && isset($colleges[$collegeName])) {
        $cLat = $colleges[$collegeName]['lat'];
        $cLng = $colleges[$collegeName]['lng'];
        foreach ($rows as &$row) {
            $row['distance_km'] = calculate_distance_km((float) $row['latitude'], (float) $row['longitude'], $cLat, $cLng);
            $row['travel_time'] = estimate_travel_time($row['distance_km']);
        }
        unset($row);

        if ($sort === 'nearest') {
            usort($rows, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
        }
    } elseif ($sort === 'nearest' && !empty($filters['ref_lat']) && !empty($filters['ref_lng'])) {
        $cLat = (float) $filters['ref_lat'];
        $cLng = (float) $filters['ref_lng'];
        foreach ($rows as &$row) {
            $row['distance_km'] = calculate_distance_km((float) $row['latitude'], (float) $row['longitude'], $cLat, $cLng);
            $row['travel_time'] = estimate_travel_time($row['distance_km']);
        }
        unset($row);
        usort($rows, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
    }

    return $rows;
}

/**
 * Record property view in session recently viewed list.
 */
function track_recently_viewed(int $propertyId): void
{
    if (!isset($_SESSION['recently_viewed']) || !is_array($_SESSION['recently_viewed'])) {
        $_SESSION['recently_viewed'] = [];
    }
    $list = array_values(array_filter($_SESSION['recently_viewed'], fn($id) => (int) $id !== $propertyId));
    array_unshift($list, $propertyId);
    $_SESSION['recently_viewed'] = array_slice($list, 0, 8);
}

/**
 * Build WhatsApp deep link for contacting owner.
 */
function whatsapp_link(?string $phone, string $propertyTitle): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    if ($digits === '') {
        $digits = '919800000000';
    }
    $text = rawurlencode("Hi! I found your listing \"$propertyTitle\" on ROOMORA and would like to know more about availability and visiting.");
    return "https://wa.me/{$digits}?text={$text}";
}

<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Interactive Map Search — ROOMORA';
$activePage = 'map';
$loadMaps = true;

$pdo = get_db();
$user = current_user();
$wishlistIds = get_user_wishlist_ids($pdo, $user ? (int) $user['id'] : null);

$college = trim($_GET['college'] ?? 'NMIMS Shirpur');
$city = trim($_GET['city'] ?? '');
$maxRent = trim($_GET['max_rent'] ?? '');

$filters = [
    'college'  => $college,
    'city'     => $city,
    'max_rent' => $maxRent,
    'sort'     => $college !== '' ? 'nearest' : 'featured',
];

$properties = search_properties($pdo, $filters);

$colleges = ROOMORA_COLLEGES;
$centerLat = 21.3510;
$centerLng = 74.8780;
$collegePin = null;

if ($college !== '' && isset($colleges[$college])) {
    $centerLat = $colleges[$college]['lat'];
    $centerLng = $colleges[$college]['lng'];
    $collegePin = [
        'name' => $college,
        'lat'  => $centerLat,
        'lng'  => $centerLng,
    ];
} elseif (!empty($properties)) {
    $centerLat = (float) $properties[0]['latitude'];
    $centerLng = (float) $properties[0]['longitude'];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding: 28px 0;">
    <div class="container">
        <div class="card" style="padding: 18px; margin-bottom: 20px; border: 1.5px solid #171717;">
            <form method="GET" action="map-search.php" style="display: grid; grid-template-columns: 1.5fr 1fr 1fr auto; gap: 12px; align-items: end;">
                <div class="form-group">
                    <label class="form-label" for="m_college">Select College / Campus</label>
                    <select id="m_college" name="college" class="form-control">
                        <option value="">All Campuses</option>
                        <?php foreach ($colleges as $cName => $cInfo): ?>
                            <option value="<?= e($cName) ?>" <?= $college === $cName ? 'selected' : '' ?>>
                                <?= e($cName) ?> (<?= e($cInfo['city']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="m_city">Filter City</label>
                    <select id="m_city" name="city" class="form-control">
                        <option value="">All Cities</option>
                        <?php foreach (ROOMORA_CITIES as $c): ?>
                            <option value="<?= e($c) ?>" <?= $city === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="m_rent">Max Monthly Rent</label>
                    <select id="m_rent" name="max_rent" class="form-control">
                        <option value="">Any Budget</option>
                        <option value="5000" <?= $maxRent === '5000' ? 'selected' : '' ?>>Up to ₹5,000</option>
                        <option value="8000" <?= $maxRent === '8000' ? 'selected' : '' ?>>Up to ₹8,000</option>
                        <option value="12000" <?= $maxRent === '12000' ? 'selected' : '' ?>>Up to ₹12,000</option>
                        <option value="20000" <?= $maxRent === '20000' ? 'selected' : '' ?>>Up to ₹20,000</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Update Map</button>
            </form>
        </div>

        <div class="map-split-layout">
            <div style="max-height: 620px; overflow-y: auto; padding-right: 4px; display: flex; flex-direction: column; gap: 14px;">
                <?php if (empty($properties)): ?>
                    <div class="card" style="padding: 32px; text-align: center;">
                        <h3>No stays match these map filters</h3>
                        <p class="text-muted" style="margin-top: 6px;">Try choosing "All Campuses" or increasing your budget.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($properties as $prop): ?>
                        <div class="card" style="padding: 16px; display: grid; grid-template-columns: 140px 1fr; gap: 14px; align-items: center;">
                            <a href="property.php?id=<?= (int) $prop['id'] ?>">
                                <img src="<?= e($prop['primary_image']) ?>" alt="<?= e($prop['title']) ?>" style="width: 140px; height: 112px; object-fit: cover; border-radius: 10px;">
                            </a>
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span class="price-tag" style="font-size: 16px;"><?= e(format_inr((int) $prop['monthly_rent'])) ?>/mo</span>
                                    <span class="badge badge-dark"><?= e($prop['property_type']) ?></span>
                                </div>
                                <h3 style="font-size: 16px; margin-top: 6px;">
                                    <a href="property.php?id=<?= (int) $prop['id'] ?>"><?= e($prop['title']) ?></a>
                                </h3>
                                <p class="text-muted" style="font-size: 13px; margin: 3px 0 8px;">
                                    <?= e($prop['locality']) ?>, <?= e($prop['city']) ?>
                                </p>
                                <?php if (isset($prop['distance_km'])): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                        <span class="distance-chip">&#128205; <?= e(number_format((float) $prop['distance_km'], 1)) ?> km from <?= e($college) ?> (<?= e($prop['travel_time']) ?>)</span>
                                        <a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&origin=<?= urlencode($centerLat . ',' . $centerLng) ?>&destination=<?= urlencode($prop['latitude'] . ',' . $prop['longitude']) ?>" style="font-size: 12.5px; font-weight: 700; text-decoration: underline;">
                                            Directions &rarr;
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="position: sticky; top: 88px;">
                <div id="splitDiscoveryMap" class="map-container" style="height: 600px;"></div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const props = <?= json_encode(array_map(function ($p) {
        return [
            'id' => (int) $p['id'],
            'title' => $p['title'],
            'city' => $p['city'],
            'locality' => $p['locality'],
            'monthly_rent' => (int) $p['monthly_rent'],
            'latitude' => (float) $p['latitude'],
            'longitude' => (float) $p['longitude'],
            'distance_km' => $p['distance_km'] ?? null,
            'travel_time' => $p['travel_time'] ?? null,
        ];
    }, $properties), JSON_UNESCAPED_SLASHES) ?>;

    renderRoomoraPropertyMap(
        'splitDiscoveryMap',
        props,
        <?= json_encode($centerLat) ?>,
        <?= json_encode($centerLng) ?>,
        <?= json_encode($collegePin) ?>
    );
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

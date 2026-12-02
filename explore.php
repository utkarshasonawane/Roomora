<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Explore Student Stays — ROOMORA';
$activePage = 'explore';
$loadMaps = true;

$pdo = get_db();
$user = current_user();
$wishlistIds = get_user_wishlist_ids($pdo, $user ? (int) $user['id'] : null);

$filters = [
    'q'             => trim($_GET['q'] ?? ''),
    'city'          => trim($_GET['city'] ?? ''),
    'college'       => trim($_GET['college'] ?? ''),
    'property_type' => trim($_GET['property_type'] ?? ''),
    'sharing_type'  => trim($_GET['sharing_type'] ?? ''),
    'gender'        => trim($_GET['gender'] ?? ''),
    'min_rent'      => trim($_GET['min_rent'] ?? ''),
    'max_rent'      => trim($_GET['max_rent'] ?? ''),
    'max_deposit'   => trim($_GET['max_deposit'] ?? ''),
    'furnished'     => trim($_GET['furnished'] ?? ''),
    'availability'  => trim($_GET['availability'] ?? ''),
    'food'          => isset($_GET['food']) ? '1' : '',
    'facilities'    => $_GET['facilities'] ?? [],
    'sort'          => trim($_GET['sort'] ?? 'featured'),
];

$properties = search_properties($pdo, $filters);

// Map center & college pin
$centerLat = 18.5204;
$centerLng = 73.8567;
$collegePin = null;
$colleges = ROOMORA_COLLEGES;

if ($filters['college'] !== '' && isset($colleges[$filters['college']])) {
    $centerLat = $colleges[$filters['college']]['lat'];
    $centerLng = $colleges[$filters['college']]['lng'];
    $collegePin = [
        'name' => $filters['college'],
        'lat'  => $centerLat,
        'lng'  => $centerLng,
    ];
} elseif (!empty($properties)) {
    $centerLat = (float) $properties[0]['latitude'];
    $centerLng = (float) $properties[0]['longitude'];
}

$initialView = ($_GET['view'] ?? 'list') === 'map' ? 'map' : 'list';

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 32px;">
    <div class="container">
        <div class="section-header" style="margin-bottom: 22px;">
            <div>
                <span class="section-kicker">Smart Search</span>
                <h1 class="section-title">Explore PGs, Hostels &amp; Rooms</h1>
            </div>
            <a href="map-search.php" class="btn btn-outline btn-sm">Full Split Map View &rarr;</a>
        </div>

        <div class="explore-layout">
            <aside class="filter-sidebar">
                <form method="GET" action="explore.php" id="filterForm">
                    <input type="hidden" name="view" id="viewHiddenInput" value="<?= e($initialView) ?>">
                    <input type="hidden" name="sort" id="sortHidden" value="<?= e($filters['sort']) ?>">

                    <div class="filter-section">
                        <label class="form-label" for="f_q">Keyword / Locality</label>
                        <input type="text" id="f_q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Area, title, college...">
                    </div>

                    <div class="filter-section">
                        <label class="form-label" for="f_city">City</label>
                        <select id="f_city" name="city" class="form-control">
                            <option value="">All Cities</option>
                            <?php foreach (ROOMORA_CITIES as $c): ?>
                                <option value="<?= e($c) ?>" <?= $filters['city'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label" for="f_college" style="margin-top: 12px; display: block;">College Distance Finder</label>
                        <select id="f_college" name="college" class="form-control">
                            <option value="">Select College (Optional)</option>
                            <?php foreach ($colleges as $cName => $cData): ?>
                                <option value="<?= e($cName) ?>" <?= $filters['college'] === $cName ? 'selected' : '' ?>>
                                    <?= e($cName) ?> (<?= e($cData['city']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-section">
                        <label class="form-label">Monthly Rent Budget (₹)</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 6px;">
                            <input type="number" name="min_rent" class="form-control" placeholder="Min ₹" value="<?= e($filters['min_rent']) ?>">
                            <input type="number" name="max_rent" class="form-control" placeholder="Max ₹" value="<?= e($filters['max_rent']) ?>">
                        </div>
                        <label class="form-label" for="f_deposit" style="margin-top: 10px; display: block;">Max Deposit (₹)</label>
                        <input type="number" id="f_deposit" name="max_deposit" class="form-control" placeholder="e.g. 15000" value="<?= e($filters['max_deposit']) ?>">
                    </div>

                    <div class="filter-section">
                        <label class="form-label" for="f_type">Accommodation Type</label>
                        <select id="f_type" name="property_type" class="form-control">
                            <option value="">All Types</option>
                            <?php foreach (['PG', 'Hostel', 'Private Room', 'Shared Room', 'Flat'] as $t): ?>
                                <option value="<?= e($t) ?>" <?= $filters['property_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label" for="f_sharing" style="margin-top: 10px; display: block;">Sharing</label>
                        <select id="f_sharing" name="sharing_type" class="form-control">
                            <option value="">Any Sharing</option>
                            <?php foreach (['Single', 'Double', 'Triple', 'Private'] as $s): ?>
                                <option value="<?= e($s) ?>" <?= $filters['sharing_type'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label" for="f_gender" style="margin-top: 10px; display: block;">Gender Preference</label>
                        <select id="f_gender" name="gender" class="form-control">
                            <option value="">Any</option>
                            <?php foreach (['Male', 'Female', 'Unisex'] as $g): ?>
                                <option value="<?= e($g) ?>" <?= $filters['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <label class="form-label" for="f_avail" style="margin-top: 10px; display: block;">Availability</label>
                        <select id="f_avail" name="availability" class="form-control">
                            <option value="">Any Status</option>
                            <?php foreach (['Available', 'Limited Seats'] as $av): ?>
                                <option value="<?= e($av) ?>" <?= $filters['availability'] === $av ? 'selected' : '' ?>><?= e($av) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-section">
                        <label class="form-label">Facilities</label>
                        <div class="checkbox-grid">
                            <label class="checkbox-item">
                                <input type="checkbox" name="food" value="1" <?= $filters['food'] === '1' ? 'checked' : '' ?>>
                                <span>Food / Mess Included</span>
                            </label>
                            <?php foreach (['Wi-Fi', 'AC', 'Attached Bathroom', 'Laundry', 'Parking', 'CCTV', 'Washing Machine'] as $fac): ?>
                                <label class="checkbox-item">
                                    <input type="checkbox" name="facilities[]" value="<?= e($fac) ?>" <?= in_array($fac, (array) $filters['facilities'], true) ? 'checked' : '' ?>>
                                    <span><?= e($fac) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn btn-primary" style="flex: 1;">Apply Filters</button>
                        <a href="explore.php" class="btn btn-outline">Reset</a>
                    </div>
                </form>
            </aside>

            <div>
                <div class="explore-topbar">
                    <div>
                        <strong><?= count($properties) ?></strong> verified stay<?= count($properties) === 1 ? '' : 's' ?> found
                        <?php if ($filters['college']): ?>
                            <span class="badge badge-yellow" style="margin-left: 8px;">Near <?= e($filters['college']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <select class="form-control" style="width: auto;" onchange="document.getElementById('sortHidden').value=this.value; document.getElementById('filterForm').submit();">
                            <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Sort: Featured</option>
                            <option value="rent_asc" <?= $filters['sort'] === 'rent_asc' ? 'selected' : '' ?>>Rent: Low to High</option>
                            <option value="rent_desc" <?= $filters['sort'] === 'rent_desc' ? 'selected' : '' ?>>Rent: High to Low</option>
                            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                            <option value="nearest" <?= $filters['sort'] === 'nearest' ? 'selected' : '' ?>>Nearest to College</option>
                            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Recently Added</option>
                        </select>

                        <div class="view-switcher">
                            <button type="button" class="view-btn <?= $initialView === 'list' ? 'active' : '' ?>" id="btnListView" onclick="switchExploreView('list')">List View</button>
                            <button type="button" class="view-btn <?= $initialView === 'map' ? 'active' : '' ?>" id="btnMapView" onclick="switchExploreView('map')">Map View</button>
                        </div>
                    </div>
                </div>

                <div id="exploreListContainer" style="display: <?= $initialView === 'list' ? 'block' : 'none' ?>;">
                    <?php if (empty($properties)): ?>
                        <div class="card" style="padding: 48px; text-align: center;">
                            <h3>No matching stays found</h3>
                            <p class="text-muted" style="margin: 10px 0 18px;">Try expanding your budget range or clearing some facility filters.</p>
                            <a href="explore.php" class="btn btn-primary">Show All Verified Stays</a>
                        </div>
                    <?php else: ?>
                        <div class="grid-2">
                            <?php foreach ($properties as $prop): ?>
                                <?php include __DIR__ . '/includes/property-card.php'; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="exploreMapContainer" style="display: <?= $initialView === 'map' ? 'block' : 'none' ?>;">
                    <div id="exploreMap" class="map-container"></div>
                    <p class="text-muted" style="font-size: 13px; margin-top: 10px;">
                        Click any yellow rent marker to view property details.
                        <?php if (GOOGLE_MAPS_API_KEY === ''): ?>
                            Showing OpenStreetMap interactive mode (add your Google Maps API key in <code>config/config.php</code> to enable Google Places &amp; Routes).
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
const explorePropertiesData = <?= json_encode(array_map(function ($p) {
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

let exploreMapBooted = false;
function bootExploreMap() {
    if (exploreMapBooted) return;
    exploreMapBooted = true;
    renderRoomoraPropertyMap(
        'exploreMap',
        explorePropertiesData,
        <?= json_encode($centerLat) ?>,
        <?= json_encode($centerLng) ?>,
        <?= json_encode($collegePin) ?>
    );
}

function switchExploreView(mode) {
    const listEl = document.getElementById('exploreListContainer');
    const mapEl = document.getElementById('exploreMapContainer');
    const btnList = document.getElementById('btnListView');
    const btnMap = document.getElementById('btnMapView');
    const hidden = document.getElementById('viewHiddenInput');
    if (hidden) hidden.value = mode;

    if (mode === 'map') {
        listEl.style.display = 'none';
        mapEl.style.display = 'block';
        btnList.classList.remove('active');
        btnMap.classList.add('active');
        setTimeout(bootExploreMap, 60);
    } else {
        mapEl.style.display = 'none';
        listEl.style.display = 'block';
        btnMap.classList.remove('active');
        btnList.classList.add('active');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (<?= json_encode($initialView === 'map') ?>) {
        bootExploreMap();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

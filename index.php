<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'ROOMORA — Find Your Perfect Student Stay';
$activePage = 'home';

$pdo = get_db();
$user = current_user();
$wishlistIds = get_user_wishlist_ids($pdo, $user ? (int) $user['id'] : null);

$featuredProps = search_properties($pdo, ['sort' => 'featured']);
$featuredProps = array_slice($featuredProps, 0, 6);

// Platform quick counts
$totalApproved = (int) $pdo->query("SELECT COUNT(*) FROM properties WHERE approval_status = 'approved' AND is_active = 1")->fetchColumn();
$totalReviews = (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'active'")->fetchColumn();

$popularCities = [
    ['name' => 'Shirpur', 'tag' => 'NMIMS Campus Hub', 'range' => '₹4,500 – ₹7,500', 'college' => 'NMIMS Shirpur'],
    ['name' => 'Pune', 'tag' => 'Hinjewadi • Kothrud • COEP', 'range' => '₹3,800 – ₹12,500', 'college' => 'COEP Technological University'],
    ['name' => 'Mumbai', 'tag' => 'Vile Parle • Powai • Andheri', 'range' => '₹12,000 – ₹22,000', 'college' => 'NMIMS Mumbai'],
    ['name' => 'Nashik', 'tag' => 'College Road • Gangapur', 'range' => '₹4,000 – ₹8,000', 'college' => 'KKWIEER Nashik'],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="hero-badge">
            <span>&#9733;</span>
            <span>Find Your Space. Build Your Future.</span>
        </div>
        <h1>Find Your Perfect <span>Student Stay.</span></h1>
        <p class="hero-sub">
            Discover verified PGs, hostels, shared rooms, and student flats near your college — complete with budget filters, real student room photos, and Google Maps campus distance.
        </p>

        <form action="explore.php" method="GET" class="hero-search-card">
            <div class="hero-search-grid">
                <div class="form-group">
                    <label class="form-label" for="hero_q">City, Area or College</label>
                    <input type="text" id="hero_q" name="q" class="form-control" placeholder="e.g. NMIMS Shirpur, Hinjewadi, Pune...">
                </div>

                <div class="form-group">
                    <label class="form-label" for="hero_type">Stay Type</label>
                    <select id="hero_type" name="property_type" class="form-control">
                        <option value="">All Types</option>
                        <option value="PG">PG</option>
                        <option value="Hostel">Hostel</option>
                        <option value="Private Room">Private Room</option>
                        <option value="Shared Room">Shared Room</option>
                        <option value="Flat">Flat</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="hero_budget">Max Budget</label>
                    <select id="hero_budget" name="max_rent" class="form-control">
                        <option value="">Any Budget</option>
                        <option value="4000">Up to ₹4,000 / mo</option>
                        <option value="7000">Up to ₹7,000 / mo</option>
                        <option value="12000">Up to ₹12,000 / mo</option>
                        <option value="20000">Up to ₹20,000 / mo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="hero_gender">Preference</label>
                    <select id="hero_gender" name="gender" class="form-control">
                        <option value="">Any</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Unisex">Unisex</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">Search Stays &rarr;</button>
            </div>
        </form>

        <div class="hero-stats">
            <div class="hero-stat">
                <strong><?= $totalApproved ?>+</strong>
                <span>Admin-Verified Properties</span>
            </div>
            <div class="hero-stat">
                <strong><?= $totalReviews ?>+</strong>
                <span>Student Reviews &amp; Ratings</span>
            </div>
            <div class="hero-stat">
                <strong>Map + List</strong>
                <span>College Distance Finder</span>
            </div>
            <div class="hero-stat">
                <strong>Zero Brokerage</strong>
                <span>Direct Owner &amp; WhatsApp Contact</span>
            </div>
        </div>
    </div>
</section>

<section class="section bg-white">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Popular Hubs</span>
                <h2 class="section-title">Explore by Student City &amp; Budget</h2>
            </div>
            <a href="map-search.php" class="btn btn-outline">Open Map Search &rarr;</a>
        </div>

        <div class="grid-4">
            <?php foreach ($popularCities as $c): ?>
                <a href="explore.php?city=<?= urlencode($c['name']) ?>&college=<?= urlencode($c['college']) ?>" class="city-card">
                    <div>
                        <span class="city-badge"><?= e($c['range']) ?></span>
                        <h3 style="margin-top: 12px; font-size: 20px;"><?= e($c['name']) ?></h3>
                        <p class="text-muted" style="font-size: 13.5px; margin-top: 4px;"><?= e($c['tag']) ?></p>
                    </div>
                    <span style="font-weight: 700; font-size: 13.5px; color: #171717;">Browse Stays &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Top Rated</span>
                <h2 class="section-title">Featured Student Accommodations</h2>
            </div>
            <a href="explore.php" class="btn btn-dark">View All Properties &rarr;</a>
        </div>

        <div class="grid-3">
            <?php foreach ($featuredProps as $prop): ?>
                <?php include __DIR__ . '/includes/property-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section bg-white" id="how-it-works">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Simple Process</span>
                <h2 class="section-title">How ROOMORA Works</h2>
            </div>
        </div>

        <div class="grid-3">
            <div class="card" style="padding: 26px;">
                <span class="badge badge-yellow" style="margin-bottom: 14px;">Step 01</span>
                <h3 style="margin-bottom: 8px;">Search by College &amp; Budget</h3>
                <p class="text-muted" style="font-size: 14.5px;">
                    Filter by city, nearby college, monthly rent range, sharing preference, food availability, and essential facilities like Wi-Fi and AC.
                </p>
            </div>
            <div class="card" style="padding: 26px;">
                <span class="badge badge-yellow" style="margin-bottom: 14px;">Step 02</span>
                <h3 style="margin-bottom: 8px;">Inspect Map &amp; Real Reviews</h3>
                <p class="text-muted" style="font-size: 14.5px;">
                    View exact rent markers on the interactive map, check walking distance to your campus, and read 6-category verified student reviews with room photos.
                </p>
            </div>
            <div class="card" style="padding: 26px;">
                <span class="badge badge-yellow" style="margin-bottom: 14px;">Step 03</span>
                <h3 style="margin-bottom: 8px;">Connect Directly with Owners</h3>
                <p class="text-muted" style="font-size: 14.5px;">
                    Send an enquiry through Roomora or chat directly on WhatsApp with verified property owners to schedule a visit with zero brokerage.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid-2">
            <div class="card" style="padding: 32px; border: 2px solid #171717;">
                <span class="badge badge-yellow">For Students</span>
                <h3 style="font-size: 24px; margin: 12px 0 10px;">Smart Discovery Without Guesswork</h3>
                <ul style="margin-left: 18px; line-height: 1.9; color: #404040; margin-bottom: 20px;">
                    <li>Compare up to 3 PGs or hostels side-by-side</li>
                    <li>See cleanliness, food, facilities &amp; owner behaviour scores</li>
                    <li>Save favourite stays to your Wishlist &amp; find roommates</li>
                    <li>Upload real photos &amp; rate stays you've lived in</li>
                </ul>
                <a href="register.php?role=student" class="btn btn-primary">Create Student Account</a>
            </div>

            <div class="card" style="padding: 32px; background: #171717; color: #FFFFFF;">
                <span class="badge badge-yellow">For Property Owners</span>
                <h3 style="font-size: 24px; color: #FFFFFF; margin: 12px 0 10px;">Fill Your Beds Faster</h3>
                <ul style="margin-left: 18px; line-height: 1.9; color: #D4D4D4; margin-bottom: 20px;">
                    <li>List your PG, hostel, flat, or room in minutes</li>
                    <li>Pin exact location on the interactive map</li>
                    <li>Upload multiple high-quality room photos</li>
                    <li>Manage bed availability &amp; reply to student enquiries</li>
                </ul>
                <a href="register.php?role=owner" class="btn btn-primary">Register as Property Owner</a>
            </div>
        </div>
    </div>
</section>

<section class="section bg-white" id="faq">
    <div class="container" style="max-width: 860px;">
        <div class="section-header">
            <div>
                <span class="section-kicker">FAQ</span>
                <h2 class="section-title">Frequently Asked Questions</h2>
            </div>
        </div>

        <div class="faq-item open">
            <button type="button" class="faq-trigger">How does ROOMORA verify property listings? <span>+</span></button>
            <div class="faq-body">
                Every newly submitted PG, hostel, or room enters a Pending Verification queue and is reviewed by a Roomora Admin before becoming visible to students.
            </div>
        </div>
        <div class="faq-item">
            <button type="button" class="faq-trigger">How do I enable Google Maps API with Places and Routes? <span>+</span></button>
            <div class="faq-body">
                Create a Google Cloud project, enable Maps JavaScript API, Places API, and Routes API, and paste your API key into <code>config/config.php</code> (or set <code>ROOMORA_GOOGLE_MAPS_KEY</code>). Until then, Roomora automatically provides an interactive OpenStreetMap fallback so Map View works right away!
            </div>
        </div>
        <div class="faq-item">
            <button type="button" class="faq-trigger">Can students upload room photos in reviews? <span>+</span></button>
            <div class="faq-body">
                Yes! Logged-in students can rate properties across 6 detailed categories (Cleanliness, Location, Food, Facilities, Owner Behaviour, Value for Money) and upload genuine photos of the room.
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

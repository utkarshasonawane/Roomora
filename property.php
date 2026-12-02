<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
$user = current_user();
$propId = (int) ($_GET['id'] ?? 0);

if ($propId <= 0) {
    header('Location: explore.php');
    exit;
}

// Fetch property with owner details
$stmt = $pdo->prepare("
    SELECT p.*, u.name AS owner_name, u.phone AS owner_phone, u.email AS owner_email
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$propId]);
$prop = $stmt->fetch();

if (!$prop) {
    set_flash('danger', 'Property not found.');
    header('Location: explore.php');
    exit;
}

// Only show unapproved properties to owner or admin
$canViewUnapproved = $user && ($user['role'] === 'admin' || (int) $prop['owner_id'] === (int) $user['id']);
if ($prop['approval_status'] !== 'approved' && !$canViewUnapproved) {
    set_flash('warning', 'This property is currently under verification.');
    header('Location: explore.php');
    exit;
}

// Increment view count & track recently viewed
$pdo->prepare('UPDATE properties SET views_count = views_count + 1 WHERE id = ?')->execute([$propId]);
track_recently_viewed($propId);

// Handle POST Actions: Enquiry, Review Submission, Report
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'send_enquiry') {
        $actor = require_auth(['student', 'admin']);
        $message = trim($_POST['message'] ?? '');
        $moveIn = $_POST['move_in_date'] ?: null;

        if ($message === '') {
            set_flash('danger', 'Please write a message for the owner.');
        } else {
            $ins = $pdo->prepare('INSERT INTO enquiries (property_id, student_id, owner_id, message, move_in_date) VALUES (?, ?, ?, ?, ?)');
            $ins->execute([$propId, $actor['id'], $prop['owner_id'], $message, $moveIn]);

            create_notification(
                $pdo,
                (int) $prop['owner_id'],
                'New Student Enquiry',
                $actor['name'] . ' enquired about ' . $prop['title'],
                'owner-dashboard.php#enquiries'
            );

            set_flash('success', 'Your enquiry has been sent to ' . $prop['owner_name'] . '!');
            header("Location: property.php?id={$propId}");
            exit;
        }
    }

    if ($action === 'submit_review') {
        $actor = require_auth(['student', 'admin']);

        $clean = max(1, min(5, (int) ($_POST['cleanliness_rating'] ?? 5)));
        $loc = max(1, min(5, (int) ($_POST['location_rating'] ?? 5)));
        $food = max(1, min(5, (int) ($_POST['food_rating'] ?? 5)));
        $fac = max(1, min(5, (int) ($_POST['facilities_rating'] ?? 5)));
        $own = max(1, min(5, (int) ($_POST['owner_rating'] ?? 5)));
        $val = max(1, min(5, (int) ($_POST['value_rating'] ?? 5)));
        $overall = round(($clean + $loc + $food + $fac + $own + $val) / 6, 2);
        $comment = trim($_POST['comment'] ?? '');
        $stayedHere = isset($_POST['stayed_here']) ? 1 : 0;

        if ($comment === '') {
            set_flash('danger', 'Please share a few details about your stay or visit.');
        } else {
            // Check duplicate review
            $dupStmt = $pdo->prepare('SELECT id FROM reviews WHERE property_id = ? AND student_id = ?');
            $dupStmt->execute([$propId, $actor['id']]);
            if ($dupStmt->fetch()) {
                set_flash('warning', 'You have already reviewed this property. You can edit your review from your dashboard.');
            } else {
                // Verified stay if student previously enquired or matches college/city
                $enqCheck = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE property_id = ? AND student_id = ?');
                $enqCheck->execute([$propId, $actor['id']]);
                $isVerified = ($stayedHere && (int) $enqCheck->fetchColumn() > 0) ? 1 : 0;

                $insRev = $pdo->prepare("
                    INSERT INTO reviews (property_id, student_id, cleanliness_rating, location_rating, food_rating, facilities_rating, owner_rating, value_rating, overall_rating, comment, is_verified_stay)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insRev->execute([$propId, $actor['id'], $clean, $loc, $food, $fac, $own, $val, $overall, $comment, $isVerified]);
                $reviewId = (int) $pdo->lastInsertId();

                // Upload review photos
                if (!empty($_FILES['review_photos']['name'][0])) {
                    $uploadedPaths = handle_image_uploads($_FILES['review_photos'], UPLOAD_REVIEWS_DIR, 'uploads/reviews');
                    $imgStmt = $pdo->prepare('INSERT INTO review_images (review_id, image_path) VALUES (?, ?)');
                    foreach ($uploadedPaths as $path) {
                        $imgStmt->execute([$reviewId, $path]);
                    }
                }

                create_notification(
                    $pdo,
                    (int) $prop['owner_id'],
                    'New Student Review',
                    $actor['name'] . ' rated ' . $prop['title'] . ' (' . number_format($overall, 1) . '★)',
                    "property.php?id={$propId}#reviews"
                );

                set_flash('success', 'Thank you! Your rating and review have been published.');
                header("Location: property.php?id={$propId}#reviews");
                exit;
            }
        }
    }

    if ($action === 'report_item') {
        $actor = require_auth();
        $reason = trim($_POST['reason'] ?? 'Inaccurate Information');
        $details = trim($_POST['details'] ?? '');
        $reviewId = !empty($_POST['review_id']) ? (int) $_POST['review_id'] : null;

        $repStmt = $pdo->prepare('INSERT INTO reports (property_id, review_id, reported_by, reason, details) VALUES (?, ?, ?, ?, ?)');
        $repStmt->execute([$reviewId ? null : $propId, $reviewId, $actor['id'], $reason, $details]);

        if ($reviewId) {
            $pdo->prepare("UPDATE reviews SET status = 'reported' WHERE id = ?")->execute([$reviewId]);
        }

        set_flash('success', 'Report submitted. Our admin moderation team will review it shortly.');
        header("Location: property.php?id={$propId}");
        exit;
    }
}

// Fetch images
$imgStmt = $pdo->prepare('SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, id ASC');
$imgStmt->execute([$propId]);
$images = $imgStmt->fetchAll();
if (empty($images)) {
    $images = [['image_path' => 'uploads/properties/demo-pg-1.svg']];
}

// Fetch active reviews + images
$revStmt = $pdo->prepare("
    SELECT r.*, u.name AS student_name, u.college_name AS student_college
    FROM reviews r
    JOIN users u ON u.id = r.student_id
    WHERE r.property_id = ? AND r.status IN ('active', 'reported')
    ORDER BY r.is_verified_stay DESC, r.created_at DESC
");
$revStmt->execute([$propId]);
$reviews = $revStmt->fetchAll();

$reviewIds = array_column($reviews, 'id');
$reviewPhotosMap = [];
if (!empty($reviewIds)) {
    $ph = implode(',', array_fill(0, count($reviewIds), '?'));
    $rImgStmt = $pdo->prepare("SELECT * FROM review_images WHERE review_id IN ($ph)");
    $rImgStmt->execute($reviewIds);
    foreach ($rImgStmt->fetchAll() as $ri) {
        $reviewPhotosMap[(int) $ri['review_id']][] = $ri['image_path'];
    }
}

// Compute 6-category rating averages
$catStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS cnt,
        ROUND(AVG(overall_rating), 1) AS overall,
        ROUND(AVG(cleanliness_rating), 1) AS cleanliness,
        ROUND(AVG(location_rating), 1) AS location,
        ROUND(AVG(food_rating), 1) AS food,
        ROUND(AVG(facilities_rating), 1) AS facilities,
        ROUND(AVG(owner_rating), 1) AS owner_beh,
        ROUND(AVG(value_rating), 1) AS value_money
    FROM reviews
    WHERE property_id = ? AND status IN ('active', 'reported')
");
$catStmt->execute([$propId]);
$ratingSummary = $catStmt->fetch();

$wishlistIds = get_user_wishlist_ids($pdo, $user ? (int) $user['id'] : null);
$isWishlisted = in_array($propId, $wishlistIds, true);

// Nearby college distance
$colleges = ROOMORA_COLLEGES;
$collegePin = null;
$distanceInfo = null;
if (!empty($prop['nearby_college']) && isset($colleges[$prop['nearby_college']])) {
    $c = $colleges[$prop['nearby_college']];
    $km = calculate_distance_km((float) $prop['latitude'], (float) $prop['longitude'], $c['lat'], $c['lng']);
    $collegePin = ['name' => $prop['nearby_college'], 'lat' => $c['lat'], 'lng' => $c['lng']];
    $distanceInfo = ['college' => $prop['nearby_college'], 'km' => $km, 'time' => estimate_travel_time($km)];
}

// Similar properties
$similarProps = array_values(array_filter(
    search_properties($pdo, ['city' => $prop['city']]),
    fn($p) => (int) $p['id'] !== $propId
));
$similarProps = array_slice($similarProps, 0, 3);

$propFacilities = array_filter(array_map('trim', explode(',', (string) $prop['facilities'])));

$pageTitle = $prop['title'] . ' — ROOMORA';
$activePage = 'explore';
$loadMaps = true;

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 28px;">
    <div class="container">
        <?php if ($prop['approval_status'] !== 'approved'): ?>
            <div class="alert alert-warning" style="margin-bottom: 18px;">
                <span><strong>Status: <?= e(strtoupper($prop['approval_status'])) ?></strong> — Only visible to you and admins until verified.</span>
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 20px;">
            <div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                    <span class="badge badge-dark"><?= e($prop['property_type']) ?></span>
                    <span class="badge badge-yellow"><?= e($prop['sharing_type']) ?> Sharing</span>
                    <span class="badge badge-neutral"><?= e($prop['gender_preference']) ?></span>
                    <span class="badge badge-success"><?= e($prop['availability_status']) ?> (<?= (int) $prop['available_beds'] ?> beds)</span>
                </div>
                <h1 style="font-size: clamp(24px, 3vw, 34px);"><?= e($prop['title']) ?></h1>
                <p class="text-muted" style="margin-top: 6px;">
                    &#128205; <?= e($prop['address']) ?>
                    <?php if ($distanceInfo): ?>
                        &bull; <strong style="color: #171717;"><?= e(number_format($distanceInfo['km'], 1)) ?> km from <?= e($distanceInfo['college']) ?> (<?= e($distanceInfo['time']) ?>)</strong>
                    <?php endif; ?>
                </p>
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="button" class="btn btn-outline btn-sm" onclick="RoomoraWishlist.toggle(<?= $propId ?>, this)">
                    <?= $isWishlisted ? '&#9829; Saved' : '&#9825; Save Stay' ?>
                </button>
                <button type="button" class="btn btn-outline btn-sm" onclick="openModal('reportModal')">Report Listing</button>
            </div>
        </div>

        <!-- Photo Gallery -->
        <div class="gallery-grid">
            <div class="gallery-main" onclick="openLightbox('<?= e($images[0]['image_path']) ?>')">
                <img src="<?= e($images[0]['image_path']) ?>" alt="<?= e($prop['title']) ?>">
            </div>
            <div class="gallery-thumbs">
                <?php for ($i = 1; $i <= 2; $i++): ?>
                    <?php $imgSrc = $images[$i]['image_path'] ?? $images[0]['image_path']; ?>
                    <div class="gallery-thumb" onclick="openLightbox('<?= e($imgSrc) ?>')">
                        <img src="<?= e($imgSrc) ?>" alt="Room view">
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="details-layout">
            <!-- Left Column -->
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <div class="card" style="padding: 26px;">
                    <h2 style="font-size: 21px; margin-bottom: 12px;">About This Stay</h2>
                    <p style="color: #404040; line-height: 1.75;"><?= nl2br(e($prop['description'])) ?></p>

                    <div class="grid-3" style="margin-top: 22px; padding-top: 18px; border-top: 1px solid #E5E5E5;">
                        <div>
                            <span class="form-label">Food / Mess</span>
                            <div style="font-weight: 700; margin-top: 4px;"><?= (int) $prop['food_included'] ? 'Included in Rent' : 'Not Included' ?></div>
                        </div>
                        <div>
                            <span class="form-label">Electricity</span>
                            <div style="font-weight: 700; margin-top: 4px;"><?= (int) $prop['electricity_included'] ? 'Included in Rent' : 'As per Meter' ?></div>
                        </div>
                        <div>
                            <span class="form-label">Furnishing</span>
                            <div style="font-weight: 700; margin-top: 4px;"><?= e($prop['furnished_status']) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Facilities Checklist -->
                <div class="card" style="padding: 26px;">
                    <h2 style="font-size: 21px; margin-bottom: 14px;">Facilities &amp; Amenities</h2>
                    <div class="facility-grid-2">
                        <?php foreach (ROOMORA_FACILITIES as $fac): ?>
                            <?php $hasFac = in_array($fac, $propFacilities, true); ?>
                            <div class="facility-box <?= $hasFac ? 'has' : '' ?>" style="<?= $hasFac ? '' : 'opacity:0.45;' ?>">
                                <span style="color: <?= $hasFac ? '#16A34A' : '#737373' ?>; font-weight: 800;"><?= $hasFac ? '&#10003;' : '&times;' ?></span>
                                <span><?= e($fac) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Rules & Restrictions -->
                <?php if (!empty($prop['rules'])): ?>
                    <div class="card" style="padding: 26px;">
                        <h2 style="font-size: 21px; margin-bottom: 10px;">House Rules &amp; Guidelines</h2>
                        <p style="color: #404040;"><?= nl2br(e($prop['rules'])) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Map Location & College Distance -->
                <div class="card" style="padding: 26px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 10px;">
                        <h2 style="font-size: 21px;">Location &amp; Campus Map</h2>
                        <a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($prop['latitude'] . ',' . $prop['longitude']) ?>" class="btn btn-primary btn-sm">
                            Open Google Maps Directions &rarr;
                        </a>
                    </div>
                    <div id="propertyDetailMap" class="map-container" style="height: 360px;"></div>
                </div>

                <!-- Ratings & Student Reviews -->
                <div class="card" style="padding: 26px;" id="reviews">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
                        <div>
                            <h2 style="font-size: 22px;">Student Ratings &amp; Reviews</h2>
                            <p class="text-muted" style="font-size: 14px;">
                                <?= (int) $ratingSummary['cnt'] ?> review<?= (int) $ratingSummary['cnt'] === 1 ? '' : 's' ?>
                            </p>
                        </div>
                        <div style="background: #171717; color: #FACC15; padding: 10px 18px; border-radius: 12px; font-family: Poppins, sans-serif; font-size: 22px; font-weight: 800;">
                            &#9733; <?= $ratingSummary['overall'] ? e(number_format((float) $ratingSummary['overall'], 1)) : 'New' ?> <span style="font-size: 13px; color: #D4D4D4; font-weight: 500;">/ 5.0</span>
                        </div>
                    </div>

                    <?php if ((int) $ratingSummary['cnt'] > 0): ?>
                        <?php
                        $cats = [
                            'Cleanliness'     => (float) $ratingSummary['cleanliness'],
                            'Location'        => (float) $ratingSummary['location'],
                            'Food Quality'    => (float) $ratingSummary['food'],
                            'Facilities'      => (float) $ratingSummary['facilities'],
                            'Owner Behaviour' => (float) $ratingSummary['owner_beh'],
                            'Value for Money' => (float) $ratingSummary['value_money'],
                        ];
                        ?>
                        <div class="rating-bars-grid" style="margin-bottom: 26px; padding-bottom: 22px; border-bottom: 1px solid #E5E5E5;">
                            <?php foreach ($cats as $label => $score): ?>
                                <div class="rating-bar-row">
                                    <div class="rating-bar-head">
                                        <span><?= e($label) ?></span>
                                        <span><?= e(number_format($score, 1)) ?> / 5</span>
                                    </div>
                                    <div class="rating-track">
                                        <div class="rating-fill" style="width: <?= min(100, ($score / 5) * 100) ?>%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Write a Review Form -->
                    <?php if ($user && in_array($user['role'], ['student', 'admin'], true)): ?>
                        <form method="POST" enctype="multipart/form-data" style="background: #F8F8F8; padding: 20px; border-radius: 12px; border: 1px solid #E5E5E5; margin-bottom: 24px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="submit_review">
                            <h3 style="font-size: 17px; margin-bottom: 12px;">Rate This Stay &amp; Upload Room Photos</h3>

                            <div class="grid-3" style="gap: 12px; margin-bottom: 14px;">
                                <?php
                                $ratingFields = [
                                    'cleanliness_rating' => 'Cleanliness',
                                    'location_rating'    => 'Location',
                                    'food_rating'        => 'Food Quality',
                                    'facilities_rating'  => 'Facilities',
                                    'owner_rating'       => 'Owner Behaviour',
                                    'value_rating'       => 'Value for Money',
                                ];
                                foreach ($ratingFields as $field => $label):
                                ?>
                                    <div class="form-group">
                                        <label class="form-label"><?= e($label) ?></label>
                                        <select name="<?= e($field) ?>" class="form-control">
                                            <option value="5">5 ★ Excellent</option>
                                            <option value="4">4 ★ Good</option>
                                            <option value="3">3 ★ Average</option>
                                            <option value="2">2 ★ Poor</option>
                                            <option value="1">1 ★ Very Bad</option>
                                        </select>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="form-group" style="margin-bottom: 12px;">
                                <label class="form-label">Your Honest Review *</label>
                                <textarea name="comment" class="form-control" required placeholder="Share your experience with room condition, Wi-Fi, mess food, and distance to college..."></textarea>
                            </div>

                            <div class="grid-2" style="gap: 12px; align-items: center; margin-bottom: 14px;">
                                <div class="form-group">
                                    <label class="form-label">Upload Room Photos (JPG, PNG, WEBP)</label>
                                    <input type="file" name="review_photos[]" class="form-control" multiple accept="image/jpeg,image/png,image/webp">
                                </div>
                                <label class="checkbox-item" style="margin-top: 18px;">
                                    <input type="checkbox" name="stayed_here" value="1">
                                    <span>I have stayed at this property</span>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary">Submit Review</button>
                        </form>
                    <?php elseif (!$user): ?>
                        <div class="alert alert-info" style="margin-bottom: 22px;">
                            <span>Have you lived here? <a href="login.php" style="font-weight: 700; text-decoration: underline;">Log in as a student</a> to rate this stay and upload photos.</span>
                        </div>
                    <?php endif; ?>

                    <!-- Reviews List -->
                    <?php if (empty($reviews)): ?>
                        <p class="text-muted">No reviews yet. Be the first student to share your experience!</p>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="review-card">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                            <strong><?= e($rev['student_name']) ?></strong>
                                            <?php if ((int) $rev['is_verified_stay'] === 1): ?>
                                                <span class="badge badge-success">Verified Stay</span>
                                            <?php else: ?>
                                                <span class="badge badge-neutral">Student Feedback</span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-muted" style="font-size: 12.5px;">
                                            <?= e($rev['student_college'] ?: 'Student') ?> &bull; <?= e(date('M d, Y', strtotime($rev['created_at']))) ?>
                                        </span>
                                    </div>
                                    <div class="rating-pill">
                                        <?= render_stars((float) $rev['overall_rating']) ?>
                                        <span><?= e(number_format((float) $rev['overall_rating'], 1)) ?></span>
                                    </div>
                                </div>

                                <p style="margin-top: 12px; color: #262626;"><?= nl2br(e($rev['comment'])) ?></p>

                                <?php $rPhotos = $reviewPhotosMap[(int) $rev['id']] ?? []; ?>
                                <?php if (!empty($rPhotos)): ?>
                                    <div class="review-photos">
                                        <?php foreach ($rPhotos as $rPhoto): ?>
                                            <img src="<?= e($rPhoto) ?>" alt="Student room photo" onclick="openLightbox('<?= e($rPhoto) ?>')">
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 14px; padding-top: 10px; border-top: 1px solid #F0F0F0;">
                                    <button type="button" class="btn btn-outline btn-sm" onclick="markReviewHelpful(<?= (int) $rev['id'] ?>, this)">
                                        Helpful (<?= (int) $rev['helpful_count'] ?>)
                                    </button>
                                    <?php if ($user): ?>
                                        <button type="button" style="background:none;border:none;color:#737373;font-size:12.5px;cursor:pointer;" onclick="document.getElementById('reportReviewId').value=<?= (int) $rev['id'] ?>; openModal('reportModal');">
                                            Report Fake Review
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Sticky Booking / Enquiry Sidebar -->
            <aside style="position: sticky; top: 88px; display: flex; flex-direction: column; gap: 18px;">
                <div class="card" style="padding: 24px; border: 2px solid #171717;">
                    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 14px;">
                        <div>
                            <span class="price-tag" style="font-size: 26px;"><?= e(format_inr((int) $prop['monthly_rent'])) ?></span>
                            <span class="text-muted">/ month</span>
                        </div>
                        <span class="badge badge-dark">Deposit: <?= e(format_inr((int) $prop['security_deposit'])) ?></span>
                    </div>

                    <div style="background: #F8F8F8; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; font-size: 13.5px;">
                        <div>Owner: <strong><?= e($prop['owner_name']) ?></strong></div>
                        <div class="text-muted">Phone: <?= e($prop['owner_phone'] ?: 'Available after enquiry') ?></div>
                    </div>

                    <?php if ($user && in_array($user['role'], ['student', 'admin'], true)): ?>
                        <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="send_enquiry">
                            <div class="form-group">
                                <label class="form-label">Expected Move-in Date</label>
                                <input type="date" name="move_in_date" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Message Owner *</label>
                                <textarea name="message" class="form-control" required placeholder="Hi, I'm interested in a bed here. Is it available for viewing?"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">Send Enquiry</button>
                        </form>
                    <?php elseif (!$user): ?>
                        <a href="login.php?redirect=<?= urlencode('property.php?id=' . $propId) ?>" class="btn btn-primary btn-lg" style="width: 100%; margin-bottom: 10px;">
                            Log In to Send Enquiry
                        </a>
                    <?php endif; ?>

                    <a target="_blank" rel="noopener" href="<?= e(whatsapp_link($prop['owner_phone'], $prop['title'])) ?>" class="btn btn-whatsapp" style="width: 100%; margin-top: 10px;">
                        Chat on WhatsApp
                    </a>
                </div>
            </aside>
        </div>

        <?php if (!empty($similarProps)): ?>
            <div style="margin-top: 56px;">
                <h2 class="section-title" style="margin-bottom: 20px;">Similar Stays in <?= e($prop['city']) ?></h2>
                <div class="grid-3">
                    <?php foreach ($similarProps as $prop): ?>
                        <?php include __DIR__ . '/includes/property-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Report Modal -->
<div class="modal-backdrop" id="reportModal">
    <div class="modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3>Report Suspicious Content</h3>
            <button type="button" onclick="closeModal('reportModal')" style="background:none;border:none;font-size:24px;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="report_item">
            <input type="hidden" name="review_id" id="reportReviewId" value="">
            <div class="form-group">
                <label class="form-label">Reason</label>
                <select name="reason" class="form-control">
                    <option value="Fake or Misleading Photos">Fake or Misleading Photos</option>
                    <option value="Wrong Price or Hidden Charges">Wrong Price or Hidden Charges</option>
                    <option value="Spam or Abusive Content">Spam or Abusive Content</option>
                    <option value="Property Already Occupied">Property Already Occupied</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Additional Details</label>
                <textarea name="details" class="form-control" placeholder="Tell our moderation team what went wrong..."></textarea>
            </div>
            <button type="submit" class="btn btn-danger">Submit Report</button>
        </form>
    </div>
</div>

<!-- Lightbox -->
<div class="lightbox" id="roomoraLightbox" onclick="closeLightbox()">
    <button type="button" class="lightbox-close" onclick="closeLightbox()">&times;</button>
    <img id="roomoraLightboxImg" src="" alt="Full view">
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const singleProp = [{
        id: <?= $propId ?>,
        title: <?= json_encode($prop['title']) ?>,
        city: <?= json_encode($prop['city']) ?>,
        locality: <?= json_encode($prop['locality']) ?>,
        monthly_rent: <?= (int) $prop['monthly_rent'] ?>,
        latitude: <?= (float) $prop['latitude'] ?>,
        longitude: <?= (float) $prop['longitude'] ?>,
        distance_km: <?= json_encode($distanceInfo['km'] ?? null) ?>,
        travel_time: <?= json_encode($distanceInfo['time'] ?? null) ?>
    }];

    renderRoomoraPropertyMap(
        'propertyDetailMap',
        singleProp,
        <?= (float) $prop['latitude'] ?>,
        <?= (float) $prop['longitude'] ?>,
        <?= json_encode($collegePin) ?>
    );
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

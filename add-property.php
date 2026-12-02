<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_auth(['owner', 'admin']);
$pdo = get_db();

$formProp = [
    'latitude'  => 21.352600,
    'longitude' => 74.880500,
];
$isEdit = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $title = trim($_POST['title'] ?? '');
    $type = $_POST['property_type'] ?? 'PG';
    $sharing = $_POST['sharing_type'] ?? 'Double';
    $gender = $_POST['gender_preference'] ?? 'Unisex';
    $furnished = $_POST['furnished_status'] ?? 'Furnished';
    $city = trim($_POST['city'] ?? '');
    $locality = trim($_POST['locality'] ?? '');
    $college = trim($_POST['nearby_college'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $lat = (float) ($_POST['latitude'] ?? 18.5204);
    $lng = (float) ($_POST['longitude'] ?? 73.8567);
    $rent = (int) ($_POST['monthly_rent'] ?? 0);
    $deposit = (int) ($_POST['security_deposit'] ?? 0);
    $availStatus = $_POST['availability_status'] ?? 'Available';
    $availBeds = (int) ($_POST['available_beds'] ?? 1);
    $food = isset($_POST['food_included']) ? 1 : 0;
    $elec = isset($_POST['electricity_included']) ? 1 : 0;
    $facilities = implode(',', array_map('trim', (array) ($_POST['facilities'] ?? [])));
    $desc = trim($_POST['description'] ?? '');
    $rules = trim($_POST['rules'] ?? '');

    if ($title === '' || $city === '' || $locality === '' || $address === '' || $rent <= 0 || $desc === '') {
        set_flash('danger', 'Please complete all required fields.');
        $formProp = $_POST;
        $formProp['facilities'] = $facilities;
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO properties (
                owner_id, title, property_type, sharing_type, gender_preference,
                description, city, locality, nearby_college, address,
                latitude, longitude, monthly_rent, security_deposit,
                food_included, electricity_included, furnished_status,
                facilities, rules, availability_status, available_beds, approval_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            $user['id'], $title, $type, $sharing, $gender,
            $desc, $city, $locality, $college, $address,
            $lat, $lng, $rent, $deposit,
            $food, $elec, $furnished,
            $facilities, $rules, $availStatus, $availBeds
        ]);
        $propId = (int) $pdo->lastInsertId();

        // Handle uploaded photos
        $uploaded = handle_image_uploads($_FILES['property_photos'] ?? [], UPLOAD_PROPERTIES_DIR, 'uploads/properties');
        if (empty($uploaded)) {
            $uploaded = ['uploads/properties/demo-pg-1.svg'];
        }
        $imgStmt = $pdo->prepare('INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)');
        foreach ($uploaded as $idx => $path) {
            $imgStmt->execute([$propId, $path, $idx === 0 ? 1 : 0]);
        }

        // Notify admins
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $admId) {
            create_notification($pdo, (int) $admId, 'New Listing Pending Verification', "$title in $city awaits approval.", 'admin-dashboard.php');
        }

        set_flash('success', 'Property submitted! It is now pending admin verification.');
        header('Location: owner-dashboard.php');
        exit;
    }
}

$pageTitle = 'Add New Property — ROOMORA';
$activePage = 'add-property';
$loadMaps = true;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 32px;">
    <div class="container" style="max-width: 920px;">
        <div class="section-header">
            <div>
                <span class="section-kicker">Owner Console</span>
                <h1 class="section-title">Add New PG / Hostel / Room</h1>
            </div>
            <a href="owner-dashboard.php" class="btn btn-outline btn-sm">&larr; Back to Dashboard</a>
        </div>
        <?php include __DIR__ . '/includes/property-form.php'; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

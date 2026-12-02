<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_auth(['owner', 'admin']);
$pdo = get_db();

$propId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM properties WHERE id = ? LIMIT 1');
$stmt->execute([$propId]);
$formProp = $stmt->fetch();

if (!$formProp || ($user['role'] !== 'admin' && (int) $formProp['owner_id'] !== (int) $user['id'])) {
    set_flash('danger', 'You do not have permission to edit this property.');
    header('Location: owner-dashboard.php');
    exit;
}

$isEdit = true;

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
    $lat = (float) ($_POST['latitude'] ?? $formProp['latitude']);
    $lng = (float) ($_POST['longitude'] ?? $formProp['longitude']);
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
    } else {
        $upd = $pdo->prepare("
            UPDATE properties SET
                title = ?, property_type = ?, sharing_type = ?, gender_preference = ?,
                description = ?, city = ?, locality = ?, nearby_college = ?, address = ?,
                latitude = ?, longitude = ?, monthly_rent = ?, security_deposit = ?,
                food_included = ?, electricity_included = ?, furnished_status = ?,
                facilities = ?, rules = ?, availability_status = ?, available_beds = ?
            WHERE id = ?
        ");
        $upd->execute([
            $title, $type, $sharing, $gender,
            $desc, $city, $locality, $college, $address,
            $lat, $lng, $rent, $deposit,
            $food, $elec, $furnished,
            $facilities, $rules, $availStatus, $availBeds,
            $propId
        ]);

        $uploaded = handle_image_uploads($_FILES['property_photos'] ?? [], UPLOAD_PROPERTIES_DIR, 'uploads/properties');
        if (!empty($uploaded)) {
            $imgStmt = $pdo->prepare('INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, 0)');
            foreach ($uploaded as $path) {
                $imgStmt->execute([$propId, $path]);
            }
        }

        set_flash('success', 'Property updated successfully!');
        header('Location: owner-dashboard.php');
        exit;
    }
}

$pageTitle = 'Edit Property — ROOMORA';
$loadMaps = true;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 32px;">
    <div class="container" style="max-width: 920px;">
        <div class="section-header">
            <div>
                <span class="section-kicker">Owner Console</span>
                <h1 class="section-title">Edit Property Listing</h1>
            </div>
            <a href="owner-dashboard.php" class="btn btn-outline btn-sm">&larr; Back to Dashboard</a>
        </div>
        <?php include __DIR__ . '/includes/property-form.php'; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

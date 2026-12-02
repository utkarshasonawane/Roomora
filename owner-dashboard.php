<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_auth(['owner', 'admin']);
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'reply_enquiry') {
        $enqId = (int) ($_POST['enquiry_id'] ?? 0);
        $reply = trim($_POST['owner_reply'] ?? '');
        if ($reply !== '') {
            $stmt = $pdo->prepare("UPDATE enquiries SET owner_reply = ?, status = 'replied' WHERE id = ? AND owner_id = ?");
            $stmt->execute([$reply, $enqId, $user['id']]);

            $sStmt = $pdo->prepare('SELECT student_id, property_id FROM enquiries WHERE id = ?');
            $sStmt->execute([$enqId]);
            $enqRow = $sStmt->fetch();
            if ($enqRow) {
                create_notification(
                    $pdo,
                    (int) $enqRow['student_id'],
                    'Owner Replied to Your Enquiry',
                    $user['name'] . ' replied to your stay enquiry.',
                    'student-dashboard.php#enquiries'
                );
            }
            set_flash('success', 'Reply sent to student!');
        }
        header('Location: owner-dashboard.php#enquiries');
        exit;
    }

    if ($action === 'toggle_active') {
        $pid = (int) ($_POST['property_id'] ?? 0);
        $pdo->prepare('UPDATE properties SET is_active = 1 - is_active WHERE id = ? AND owner_id = ?')->execute([$pid, $user['id']]);
        set_flash('info', 'Listing visibility updated.');
        header('Location: owner-dashboard.php');
        exit;
    }

    if ($action === 'delete_property') {
        $pid = (int) ($_POST['property_id'] ?? 0);
        $pdo->prepare('DELETE FROM properties WHERE id = ? AND owner_id = ?')->execute([$pid, $user['id']]);
        set_flash('success', 'Property deleted.');
        header('Location: owner-dashboard.php');
        exit;
    }
}

// Fetch owner properties
$pStmt = $pdo->prepare("
    SELECT p.*,
        COALESCE((SELECT ROUND(AVG(r.overall_rating), 1) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active'), 0) AS avg_rating,
        (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active') AS review_count
    FROM properties p
    WHERE p.owner_id = ?
    ORDER BY p.created_at DESC
");
$pStmt->execute([$user['id']]);
$properties = $pStmt->fetchAll();

// Fetch enquiries for owner
$eStmt = $pdo->prepare("
    SELECT e.*, p.title AS property_title, u.name AS student_name, u.phone AS student_phone, u.email AS student_email
    FROM enquiries e
    JOIN properties p ON p.id = e.property_id
    JOIN users u ON u.id = e.student_id
    WHERE e.owner_id = ?
    ORDER BY e.created_at DESC
");
$eStmt->execute([$user['id']]);
$enquiries = $eStmt->fetchAll();

// Fetch reviews on owner's properties
$rStmt = $pdo->prepare("
    SELECT r.*, p.title AS property_title, u.name AS student_name
    FROM reviews r
    JOIN properties p ON p.id = r.property_id
    JOIN users u ON u.id = r.student_id
    WHERE p.owner_id = ? AND r.status = 'active'
    ORDER BY r.created_at DESC
    LIMIT 10
");
$rStmt->execute([$user['id']]);
$reviews = $rStmt->fetchAll();

$pendingEnquiries = count(array_filter($enquiries, fn($e) => $e['status'] === 'pending'));

$pageTitle = 'Owner Dashboard — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="dash-header">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <span class="badge badge-yellow" style="margin-bottom: 8px;">Property Owner Console</span>
            <h1>Welcome, <?= e($user['name']) ?></h1>
            <p class="text-muted-light" style="font-size: 14px;">Manage your PG, hostel, and room listings, rent, availability, and student enquiries.</p>
        </div>
        <a href="add-property.php" class="btn btn-primary btn-lg">+ Add New Property</a>
    </div>
</div>

<section class="section" style="padding-top: 32px;">
    <div class="container" style="display: flex; flex-direction: column; gap: 36px;">
        <div class="grid-4">
            <div class="stat-card">
                <span class="form-label">My Listings</span>
                <div class="stat-card-value"><?= count($properties) ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Pending Admin Approval</span>
                <div class="stat-card-value"><?= count(array_filter($properties, fn($p) => $p['approval_status'] === 'pending')) ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Open Enquiries</span>
                <div class="stat-card-value"><?= $pendingEnquiries ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Total Reviews</span>
                <div class="stat-card-value"><?= count($reviews) ?></div>
            </div>
        </div>

        <!-- Properties Table -->
        <div>
            <h2 style="font-size: 22px; margin-bottom: 16px;">My Properties</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>City / Locality</th>
                            <th>Rent</th>
                            <th>Availability</th>
                            <th>Verification</th>
                            <th>Rating</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($properties)): ?>
                            <tr><td colspan="7" class="text-muted">You haven't added any properties yet. <a href="add-property.php" style="font-weight:700;text-decoration:underline;">Add your first listing</a>.</td></tr>
                        <?php else: ?>
                            <?php foreach ($properties as $p): ?>
                                <?php
                                $apBadge = match ($p['approval_status']) {
                                    'approved' => 'badge-success',
                                    'pending'  => 'badge-warning',
                                    default    => 'badge-danger',
                                };
                                ?>
                                <tr>
                                    <td>
                                        <a href="property.php?id=<?= (int) $p['id'] ?>" style="font-weight: 700;"><?= e($p['title']) ?></a><br>
                                        <span class="text-muted" style="font-size: 12px;"><?= e($p['property_type']) ?> &bull; <?= (int) $p['views_count'] ?> views</span>
                                    </td>
                                    <td><?= e($p['locality']) ?>, <?= e($p['city']) ?></td>
                                    <td><strong><?= e(format_inr((int) $p['monthly_rent'])) ?></strong></td>
                                    <td><?= e($p['availability_status']) ?> (<?= (int) $p['available_beds'] ?>)</td>
                                    <td>
                                        <span class="badge <?= $apBadge ?>"><?= e(ucfirst($p['approval_status'])) ?></span>
                                        <?php if (!(int) $p['is_active']): ?>
                                            <span class="badge badge-neutral">Paused</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>&#9733; <?= (float) $p['avg_rating'] > 0 ? e(number_format((float) $p['avg_rating'], 1)) : 'New' ?> (<?= (int) $p['review_count'] ?>)</td>
                                    <td>
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            <a href="edit-property.php?id=<?= (int) $p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                            <form method="POST" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="property_id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" name="action" value="toggle_active" class="btn btn-dark btn-sm">
                                                    <?= (int) $p['is_active'] ? 'Pause' : 'Activate' ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Permanently delete this listing?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="property_id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" name="action" value="delete_property" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Enquiries -->
        <div id="enquiries">
            <h2 style="font-size: 22px; margin-bottom: 16px;">Student Enquiries</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Property</th>
                            <th>Enquiry</th>
                            <th>Reply</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($enquiries)): ?>
                            <tr><td colspan="4" class="text-muted">No enquiries yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($enquiries as $enq): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($enq['student_name']) ?></strong><br>
                                        <span class="text-muted" style="font-size: 12px;"><?= e($enq['student_phone'] ?: $enq['student_email']) ?></span>
                                    </td>
                                    <td><?= e($enq['property_title']) ?></td>
                                    <td>
                                        <?= e($enq['message']) ?>
                                        <?php if ($enq['move_in_date']): ?>
                                            <div class="text-muted" style="font-size: 12px;">Move-in: <?= e($enq['move_in_date']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width: 260px;">
                                        <form method="POST" style="display: flex; gap: 8px;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reply_enquiry">
                                            <input type="hidden" name="enquiry_id" value="<?= (int) $enq['id'] ?>">
                                            <input type="text" name="owner_reply" class="form-control" value="<?= e($enq['owner_reply'] ?? '') ?>" placeholder="Write reply..." required>
                                            <button type="submit" class="btn btn-primary btn-sm">Send</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reviews -->
        <div>
            <h2 style="font-size: 22px; margin-bottom: 16px;">Recent Student Reviews</h2>
            <?php if (empty($reviews)): ?>
                <div class="card" style="padding: 24px;"><p class="text-muted">No student reviews received yet.</p></div>
            <?php else: ?>
                <div class="grid-2">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="review-card" style="margin-bottom: 0;">
                            <div style="display: flex; justify-content: space-between;">
                                <strong><?= e($rv['property_title']) ?></strong>
                                <span class="badge badge-yellow">&#9733; <?= e(number_format((float) $rv['overall_rating'], 1)) ?></span>
                            </div>
                            <p class="text-muted" style="font-size: 12.5px; margin: 4px 0 8px;">By <?= e($rv['student_name']) ?></p>
                            <p style="font-size: 14px;"><?= e($rv['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

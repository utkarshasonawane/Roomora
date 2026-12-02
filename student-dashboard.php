<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_auth(['student', 'admin']);
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $college = trim($_POST['college_name'] ?? '');

        if ($name !== '') {
            $pdo->prepare('UPDATE users SET name = ?, phone = ?, city = ?, college_name = ? WHERE id = ?')
                ->execute([$name, $phone, $city, $college, $user['id']]);
            set_flash('success', 'Profile updated.');
            header('Location: student-dashboard.php');
            exit;
        }
    }

    if ($action === 'delete_review') {
        $revId = (int) ($_POST['review_id'] ?? 0);
        $pdo->prepare('DELETE FROM reviews WHERE id = ? AND student_id = ?')->execute([$revId, $user['id']]);
        set_flash('success', 'Your review has been removed.');
        header('Location: student-dashboard.php#reviews');
        exit;
    }

    if ($action === 'edit_review') {
        $revId = (int) ($_POST['review_id'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        if ($comment !== '') {
            $pdo->prepare('UPDATE reviews SET comment = ? WHERE id = ? AND student_id = ?')->execute([$comment, $revId, $user['id']]);
            set_flash('success', 'Review updated.');
        }
        header('Location: student-dashboard.php#reviews');
        exit;
    }

    if ($action === 'mark_notifications_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
        set_flash('info', 'All notifications marked as read.');
        header('Location: student-dashboard.php#notifications');
        exit;
    }
}

// Refresh user
$stmtU = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmtU->execute([$user['id']]);
$user = $stmtU->fetch();

// Saved wishlist properties
$wishlistIds = get_user_wishlist_ids($pdo, (int) $user['id']);
$savedProps = [];
if (!empty($wishlistIds)) {
    $ph = implode(',', array_fill(0, count($wishlistIds), '?'));
    $wStmt = $pdo->prepare("
        SELECT p.*,
            COALESCE((SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), 'uploads/properties/demo-pg-1.svg') AS primary_image,
            COALESCE((SELECT ROUND(AVG(r.overall_rating), 1) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active'), 0) AS avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active') AS review_count
        FROM properties p
        WHERE p.id IN ($ph) AND p.approval_status = 'approved'
    ");
    $wStmt->execute($wishlistIds);
    $savedProps = $wStmt->fetchAll();
}

// Recently viewed
$recentIds = array_map('intval', $_SESSION['recently_viewed'] ?? []);
$recentProps = [];
if (!empty($recentIds)) {
    $ph = implode(',', array_fill(0, count($recentIds), '?'));
    $rStmt = $pdo->prepare("
        SELECT p.*,
            COALESCE((SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), 'uploads/properties/demo-pg-1.svg') AS primary_image,
            COALESCE((SELECT ROUND(AVG(r.overall_rating), 1) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active'), 0) AS avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active') AS review_count
        FROM properties p
        WHERE p.id IN ($ph) AND p.approval_status = 'approved'
        LIMIT 3
    ");
    $rStmt->execute($recentIds);
    $recentProps = $rStmt->fetchAll();
}

// My Enquiries
$eStmt = $pdo->prepare("
    SELECT e.*, p.title AS property_title, p.city, u.name AS owner_name, u.phone AS owner_phone
    FROM enquiries e
    JOIN properties p ON p.id = e.property_id
    JOIN users u ON u.id = e.owner_id
    WHERE e.student_id = ?
    ORDER BY e.created_at DESC
");
$eStmt->execute([$user['id']]);
$enquiries = $eStmt->fetchAll();

// My Reviews
$rvStmt = $pdo->prepare("
    SELECT r.*, p.title AS property_title
    FROM reviews r
    JOIN properties p ON p.id = r.property_id
    WHERE r.student_id = ?
    ORDER BY r.created_at DESC
");
$rvStmt->execute([$user['id']]);
$myReviews = $rvStmt->fetchAll();

// Notifications
$nStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 15');
$nStmt->execute([$user['id']]);
$notifications = $nStmt->fetchAll();

$pageTitle = 'Student Dashboard — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="dash-header">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
        <div>
            <span class="badge badge-yellow" style="margin-bottom: 8px;">Student Dashboard</span>
            <h1>Hello, <?= e($user['name']) ?></h1>
            <p class="text-muted-light" style="font-size: 14px;"><?= e($user['college_name'] ?: 'Set your college to get better recommendations') ?> &bull; <?= e($user['city'] ?: 'India') ?></p>
        </div>
        <a href="explore.php" class="btn btn-primary">Explore More Stays &rarr;</a>
    </div>
</div>

<section class="section" style="padding-top: 32px;">
    <div class="container" style="display: flex; flex-direction: column; gap: 36px;">
        <div class="grid-4">
            <div class="stat-card">
                <span class="form-label">Saved Wishlist</span>
                <div class="stat-card-value"><?= count($savedProps) ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Enquiries Sent</span>
                <div class="stat-card-value"><?= count($enquiries) ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">My Reviews</span>
                <div class="stat-card-value"><?= count($myReviews) ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Unread Alerts</span>
                <div class="stat-card-value"><?= count(array_filter($notifications, fn($n) => !(int) $n['is_read'])) ?></div>
            </div>
        </div>

        <!-- Saved Wishlist -->
        <div>
            <h2 style="font-size: 22px; margin-bottom: 16px;">Saved Wishlist</h2>
            <?php if (empty($savedProps)): ?>
                <div class="card" style="padding: 28px;">
                    <p class="text-muted">You haven't saved any properties yet. Click the heart icon on any listing to bookmark it here.</p>
                </div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($savedProps as $prop): ?>
                        <?php include __DIR__ . '/includes/property-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recently Viewed -->
        <?php if (!empty($recentProps)): ?>
            <div>
                <h2 style="font-size: 22px; margin-bottom: 16px;">Recently Viewed</h2>
                <div class="grid-3">
                    <?php foreach ($recentProps as $prop): ?>
                        <?php include __DIR__ . '/includes/property-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Enquiries -->
        <div id="enquiries">
            <h2 style="font-size: 22px; margin-bottom: 16px;">My Enquiries</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Owner</th>
                            <th>My Message</th>
                            <th>Owner Reply</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($enquiries)): ?>
                            <tr><td colspan="5" class="text-muted">No enquiries sent yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($enquiries as $enq): ?>
                                <tr>
                                    <td><a href="property.php?id=<?= (int) $enq['property_id'] ?>" style="font-weight: 700; text-decoration: underline;"><?= e($enq['property_title']) ?></a></td>
                                    <td><?= e($enq['owner_name']) ?><br><span class="text-muted" style="font-size: 12px;"><?= e($enq['owner_phone']) ?></span></td>
                                    <td><?= e($enq['message']) ?></td>
                                    <td><?= $enq['owner_reply'] ? e($enq['owner_reply']) : '<span class="text-muted">Awaiting reply...</span>' ?></td>
                                    <td><span class="badge <?= $enq['status'] === 'replied' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($enq['status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- My Reviews -->
        <div id="reviews">
            <h2 style="font-size: 22px; margin-bottom: 16px;">My Reviews</h2>
            <?php if (empty($myReviews)): ?>
                <div class="card" style="padding: 24px;"><p class="text-muted">You haven't written any reviews yet.</p></div>
            <?php else: ?>
                <?php foreach ($myReviews as $mr): ?>
                    <div class="review-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <a href="property.php?id=<?= (int) $mr['property_id'] ?>" style="font-weight: 700; font-size: 16px;"><?= e($mr['property_title']) ?></a>
                            <span class="badge badge-yellow">&#9733; <?= e(number_format((float) $mr['overall_rating'], 1)) ?></span>
                        </div>
                        <form method="POST" style="margin-top: 12px; display: flex; flex-direction: column; gap: 10px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $mr['id'] ?>">
                            <textarea name="comment" class="form-control"><?= e($mr['comment']) ?></textarea>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="action" value="edit_review" class="btn btn-dark btn-sm">Save Edit</button>
                                <button type="submit" name="action" value="delete_review" class="btn btn-danger btn-sm" onclick="return confirm('Delete this review?')">Delete</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Notifications & Profile -->
        <div class="grid-2" id="notifications">
            <div class="card" style="padding: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h2 style="font-size: 20px;">Notification Centre</h2>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_notifications_read">
                        <button type="submit" class="btn btn-outline btn-sm">Mark All Read</button>
                    </form>
                </div>
                <?php if (empty($notifications)): ?>
                    <p class="text-muted">No notifications yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <?php foreach ($notifications as $n): ?>
                            <div style="padding: 12px; border-radius: 10px; background: <?= (int) $n['is_read'] ? '#F8F8F8' : '#FEF9C3' ?>; border: 1px solid #E5E5E5;">
                                <strong style="font-size: 14px;"><?= e($n['title']) ?></strong>
                                <p style="font-size: 13px; color: #404040; margin-top: 2px;"><?= e($n['message']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card" style="padding: 24px;">
                <h2 style="font-size: 20px; margin-bottom: 14px;">Profile Settings</h2>
                <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone / WhatsApp</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>">
                    </div>
                    <div class="grid-2" style="gap: 10px;">
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?= e($user['city']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">College / University</label>
                            <input type="text" name="college_name" class="form-control" value="<?= e($user['college_name']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

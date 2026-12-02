<?php
require_once __DIR__ . '/includes/auth.php';

$admin = require_auth(['admin']);
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['approve_prop', 'reject_prop', 'suspend_prop', 'delete_prop'], true)) {
        $pid = (int) ($_POST['property_id'] ?? 0);
        $pOwner = $pdo->prepare('SELECT owner_id, title FROM properties WHERE id = ?');
        $pOwner->execute([$pid]);
        $pInfo = $pOwner->fetch();

        if ($action === 'delete_prop') {
            $pdo->prepare('DELETE FROM properties WHERE id = ?')->execute([$pid]);
            set_flash('success', 'Property removed permanently.');
        } else {
            $newStatus = match ($action) {
                'approve_prop' => 'approved',
                'reject_prop'  => 'rejected',
                default        => 'suspended',
            };
            $pdo->prepare('UPDATE properties SET approval_status = ? WHERE id = ?')->execute([$newStatus, $pid]);
            if ($pInfo) {
                create_notification(
                    $pdo,
                    (int) $pInfo['owner_id'],
                    'Listing Status: ' . ucfirst($newStatus),
                    'Your property "' . $pInfo['title'] . '" was marked as ' . $newStatus . '.',
                    'owner-dashboard.php'
                );
            }
            set_flash('success', "Property marked as {$newStatus}.");
        }
        header('Location: admin-dashboard.php');
        exit;
    }

    if ($action === 'resolve_report') {
        $repId = (int) ($_POST['report_id'] ?? 0);
        $mode = $_POST['mode'] ?? 'dismiss';

        $repStmt = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
        $repStmt->execute([$repId]);
        $rep = $repStmt->fetch();

        if ($rep) {
            if ($mode === 'remove_target') {
                if ($rep['review_id']) {
                    $pdo->prepare("UPDATE reviews SET status = 'removed' WHERE id = ?")->execute([$rep['review_id']]);
                } elseif ($rep['property_id']) {
                    $pdo->prepare("UPDATE properties SET approval_status = 'suspended' WHERE id = ?")->execute([$rep['property_id']]);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$repId]);
                set_flash('success', 'Reported item removed/suspended and report resolved.');
            } else {
                if ($rep['review_id']) {
                    $pdo->prepare("UPDATE reviews SET status = 'active' WHERE id = ?")->execute([$rep['review_id']]);
                }
                $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?")->execute([$repId]);
                set_flash('info', 'Report dismissed.');
            }
        }
        header('Location: admin-dashboard.php#reports');
        exit;
    }

    if ($action === 'toggle_user') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        if ($uid !== (int) $admin['id']) {
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$uid]);
            set_flash('info', 'User account status updated.');
        }
        header('Location: admin-dashboard.php#users');
        exit;
    }
}

$stats = [
    'students' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'owners'   => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn(),
    'props'    => (int) $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
    'pending'  => (int) $pdo->query("SELECT COUNT(*) FROM properties WHERE approval_status = 'pending'")->fetchColumn(),
    'approved' => (int) $pdo->query("SELECT COUNT(*) FROM properties WHERE approval_status = 'approved'")->fetchColumn(),
    'reports'  => (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn(),
    'reviews'  => (int) $pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'active'")->fetchColumn(),
];

$allProps = $pdo->query("
    SELECT p.*, u.name AS owner_name
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    ORDER BY (p.approval_status = 'pending') DESC, p.created_at DESC
")->fetchAll();

$reports = $pdo->query("
    SELECT rp.*, u.name AS reporter_name, p.title AS prop_title, rv.comment AS review_comment
    FROM reports rp
    JOIN users u ON u.id = rp.reported_by
    LEFT JOIN properties p ON p.id = rp.property_id
    LEFT JOIN reviews rv ON rv.id = rp.review_id
    ORDER BY (rp.status = 'open') DESC, rp.created_at DESC
")->fetchAll();

$users = $pdo->query('SELECT id, name, email, role, city, is_active, created_at FROM users ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Admin Dashboard — ROOMORA';
require_once __DIR__ . '/includes/header.php';
?>

<div class="dash-header">
    <div class="container">
        <span class="badge badge-yellow" style="margin-bottom: 8px;">Admin Control Center</span>
        <h1>ROOMORA Platform Moderation</h1>
        <p class="text-muted-light" style="font-size: 14px;">Verify property submissions, moderate fake reviews/reports, and manage platform users.</p>
    </div>
</div>

<section class="section" style="padding-top: 32px;">
    <div class="container" style="display: flex; flex-direction: column; gap: 36px;">
        <div class="grid-4">
            <div class="stat-card">
                <span class="form-label">Students / Owners</span>
                <div class="stat-card-value"><?= $stats['students'] ?> / <?= $stats['owners'] ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Active / Total Stays</span>
                <div class="stat-card-value"><?= $stats['approved'] ?> / <?= $stats['props'] ?></div>
            </div>
            <div class="stat-card" style="border: 2px solid #FACC15;">
                <span class="form-label">Pending Approvals</span>
                <div class="stat-card-value"><?= $stats['pending'] ?></div>
            </div>
            <div class="stat-card">
                <span class="form-label">Open Reports / Reviews</span>
                <div class="stat-card-value"><?= $stats['reports'] ?> / <?= $stats['reviews'] ?></div>
            </div>
        </div>

        <!-- Property Moderation -->
        <div>
            <h2 style="font-size: 22px; margin-bottom: 14px;">Property Verification &amp; Moderation</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Property</th>
                            <th>Owner</th>
                            <th>City</th>
                            <th>Rent</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allProps as $p): ?>
                            <?php
                            $badge = match ($p['approval_status']) {
                                'approved' => 'badge-success',
                                'pending'  => 'badge-warning',
                                default    => 'badge-danger',
                            };
                            ?>
                            <tr>
                                <td><a href="property.php?id=<?= (int) $p['id'] ?>" style="font-weight: 700; text-decoration: underline;"><?= e($p['title']) ?></a></td>
                                <td><?= e($p['owner_name']) ?></td>
                                <td><?= e($p['city']) ?></td>
                                <td><?= e(format_inr((int) $p['monthly_rent'])) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= e(ucfirst($p['approval_status'])) ?></span></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="property_id" value="<?= (int) $p['id'] ?>">
                                        <button type="submit" name="action" value="approve_prop" class="btn btn-primary btn-sm">Approve</button>
                                        <button type="submit" name="action" value="reject_prop" class="btn btn-outline btn-sm">Reject</button>
                                        <button type="submit" name="action" value="suspend_prop" class="btn btn-dark btn-sm">Suspend</button>
                                        <button type="submit" name="action" value="delete_prop" class="btn btn-danger btn-sm" onclick="return confirm('Delete permanently?')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Reports Moderation -->
        <div id="reports">
            <h2 style="font-size: 22px; margin-bottom: 14px;">Reported Properties &amp; Reviews</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reported Target</th>
                            <th>Reason &amp; Details</th>
                            <th>Reporter</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr><td colspan="5" class="text-muted">No reports submitted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports as $rp): ?>
                                <tr>
                                    <td>
                                        <?php if ($rp['prop_title']): ?>
                                            <strong>Property:</strong> <?= e($rp['prop_title']) ?>
                                        <?php elseif ($rp['review_comment']): ?>
                                            <strong>Review:</strong> "<?= e(substr($rp['review_comment'], 0, 80)) ?>..."
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= e($rp['reason']) ?></strong><br><span class="text-muted" style="font-size: 12.5px;"><?= e($rp['details']) ?></span></td>
                                    <td><?= e($rp['reporter_name']) ?></td>
                                    <td><span class="badge <?= $rp['status'] === 'open' ? 'badge-warning' : 'badge-neutral' ?>"><?= e(ucfirst($rp['status'])) ?></span></td>
                                    <td>
                                        <?php if ($rp['status'] === 'open'): ?>
                                            <form method="POST" style="display: flex; gap: 6px;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="resolve_report">
                                                <input type="hidden" name="report_id" value="<?= (int) $rp['id'] ?>">
                                                <button type="submit" name="mode" value="remove_target" class="btn btn-danger btn-sm">Remove Content</button>
                                                <button type="submit" name="mode" value="dismiss" class="btn btn-outline btn-sm">Dismiss</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Handled</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- User Management -->
        <div id="users">
            <h2 style="font-size: 22px; margin-bottom: 14px;">User Management</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>City</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><strong><?= e($u['name']) ?></strong></td>
                                <td><?= e($u['email']) ?></td>
                                <td><span class="badge badge-dark"><?= e(ucfirst($u['role'])) ?></span></td>
                                <td><?= e($u['city'] ?: '—') ?></td>
                                <td><span class="badge <?= (int) $u['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= (int) $u['is_active'] ? 'Active' : 'Suspended' ?></span></td>
                                <td>
                                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                                        <form method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_user">
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $u['is_active'] ? 'Suspend' : 'Activate' ?></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Current Admin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

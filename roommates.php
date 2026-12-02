<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Roommate Finder — ROOMORA';
$activePage = 'roommates';

$pdo = get_db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'post_roommate') {
    require_csrf();
    $user = require_auth(['student', 'admin']);

    $city = trim($_POST['city'] ?? '');
    $locality = trim($_POST['locality'] ?? '');
    $college = trim($_POST['nearby_college'] ?? '');
    $budgetMax = (int) ($_POST['budget_max'] ?? 0);
    $genderPref = $_POST['gender_preference'] ?? 'Any';
    $moveIn = trim($_POST['move_in_month'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $phone = trim($_POST['contact_phone'] ?? ($user['phone'] ?? ''));

    if ($city === '' || $locality === '' || $budgetMax <= 0 || $desc === '') {
        set_flash('danger', 'Please fill out all required roommate finder fields.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO roommate_posts (student_id, city, locality, nearby_college, budget_max, gender_preference, move_in_month, description, contact_phone) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user['id'], $city, $locality, $college, $budgetMax, $genderPref, $moveIn ?: 'Flexible', $desc, $phone]);
        set_flash('success', 'Your roommate request has been posted!');
        header('Location: roommates.php');
        exit;
    }
}

$filterCity = trim($_GET['city'] ?? '');
$sql = "SELECT rp.*, u.name AS student_name, u.college_name AS student_college
        FROM roommate_posts rp
        JOIN users u ON u.id = rp.student_id
        WHERE rp.status = 'active'";
$params = [];
if ($filterCity !== '') {
    $sql .= ' AND rp.city = ?';
    $params[] = $filterCity;
}
$sql .= ' ORDER BY rp.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 36px;">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Community</span>
                <h1 class="section-title">Student Roommate Finder</h1>
                <p class="text-muted" style="margin-top: 4px;">Split rent and find compatible college roommates near your campus.</p>
            </div>
            <?php if ($user && $user['role'] === 'student'): ?>
                <button type="button" class="btn btn-primary" onclick="openModal('roommateModal')">+ Post Roommate Request</button>
            <?php elseif (!$user): ?>
                <a href="login.php" class="btn btn-primary">Log in as Student to Post</a>
            <?php endif; ?>
        </div>

        <form method="GET" style="display: flex; gap: 10px; margin-bottom: 24px; flex-wrap: wrap;">
            <select name="city" class="form-control" style="max-width: 240px;">
                <option value="">All Cities</option>
                <?php foreach (ROOMORA_CITIES as $c): ?>
                    <option value="<?= e($c) ?>" <?= $filterCity === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-dark">Filter</button>
            <?php if ($filterCity !== ''): ?>
                <a href="roommates.php" class="btn btn-outline">Reset</a>
            <?php endif; ?>
        </form>

        <div class="grid-3">
            <?php foreach ($posts as $post): ?>
                <div class="card" style="padding: 22px; display: flex; flex-direction: column; gap: 10px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="badge badge-yellow">Max <?= e(format_inr((int) $post['budget_max'])) ?>/mo</span>
                        <span class="badge badge-dark"><?= e($post['gender_preference']) ?></span>
                    </div>
                    <h3 style="font-size: 18px;"><?= e($post['locality']) ?>, <?= e($post['city']) ?></h3>
                    <p style="font-size: 13px; color: #525252;">
                        <strong><?= e($post['student_name']) ?></strong>
                        <?php if ($post['nearby_college']): ?> &bull; Near <?= e($post['nearby_college']) ?><?php endif; ?>
                    </p>
                    <p style="font-size: 14px; color: #404040; flex: 1;"><?= e($post['description']) ?></p>
                    <div style="padding-top: 10px; border-top: 1px solid #E5E5E5; display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
                        <span class="text-muted">Move-in: <strong><?= e($post['move_in_month']) ?></strong></span>
                        <?php if ($post['contact_phone']): ?>
                            <a target="_blank" rel="noopener" href="https://wa.me/91<?= e(preg_replace('/\D+/', '', $post['contact_phone'])) ?>" class="btn btn-whatsapp btn-sm">WhatsApp</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($user && $user['role'] === 'student'): ?>
<div class="modal-backdrop" id="roommateModal">
    <div class="modal-box">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h3>Post Roommate Request</h3>
            <button type="button" onclick="closeModal('roommateModal')" style="background:none;border:none;font-size:24px;cursor:pointer;">&times;</button>
        </div>
        <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="post_roommate">
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">City *</label>
                    <select name="city" class="form-control" required>
                        <?php foreach (ROOMORA_CITIES as $c): ?>
                            <option value="<?= e($c) ?>"><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Locality *</label>
                    <input type="text" name="locality" class="form-control" required placeholder="e.g. Hinjewadi">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nearby College</label>
                    <input type="text" name="nearby_college" class="form-control" placeholder="e.g. NMIMS Shirpur">
                </div>
                <div class="form-group">
                    <label class="form-label">Max Budget (₹) *</label>
                    <input type="number" name="budget_max" class="form-control" required value="6500">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Gender Preference</label>
                    <select name="gender_preference" class="form-control">
                        <option value="Any">Any</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Move-in Month</label>
                    <input type="text" name="move_in_month" class="form-control" placeholder="e.g. July 2026" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Phone / WhatsApp</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">About You &amp; Preferences *</label>
                <textarea name="description" class="form-control" required placeholder="Share your course, study habits, and room preferences..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Publish Post</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

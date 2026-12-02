<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Compare Properties — ROOMORA';
$activePage = 'compare';

$pdo = get_db();

$idsParam = $_GET['ids'] ?? '';
$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsParam)))));
$ids = array_slice($ids, 0, 3);

$props = [];
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT p.*,
            COALESCE((SELECT pi.image_path FROM property_images pi WHERE pi.property_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), 'uploads/properties/demo-pg-1.svg') AS primary_image,
            COALESCE((SELECT ROUND(AVG(r.overall_rating), 1) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active'), 0) AS avg_rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id AND r.status = 'active') AS review_count
        FROM properties p
        WHERE p.id IN ($placeholders) AND p.approval_status = 'approved'
    ");
    $stmt->execute($ids);
    $props = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top: 36px;">
    <div class="container">
        <div class="section-header">
            <div>
                <span class="section-kicker">Side-by-Side</span>
                <h1 class="section-title">Compare Student Stays</h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="RoomoraCompare.clear(); window.location.href='compare.php';">Clear Selection</button>
                <a href="explore.php" class="btn btn-primary btn-sm">Add More Stays</a>
            </div>
        </div>

        <?php if (empty($props)): ?>
            <div class="card" style="padding: 48px; text-align: center;">
                <h3>No properties selected for comparison</h3>
                <p class="text-muted" style="margin: 10px 0 20px;">Tick the "Compare" checkbox on up to 3 stays on the Explore page to compare rent, deposit, facilities, and ratings side-by-side.</p>
                <a href="explore.php" class="btn btn-primary">Browse Stays &rarr;</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 200px;">Feature</th>
                            <?php foreach ($props as $p): ?>
                                <th>
                                    <a href="property.php?id=<?= (int) $p['id'] ?>" style="font-size: 15px; color: #171717;"><?= e($p['title']) ?></a>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Photo</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><img src="<?= e($p['primary_image']) ?>" alt="" style="width: 200px; height: 120px; object-fit: cover; border-radius: 10px;"></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Monthly Rent</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><span class="price-tag" style="font-size: 16px;"><?= e(format_inr((int) $p['monthly_rent'])) ?></span> / mo</td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Security Deposit</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><?= e(format_inr((int) $p['security_deposit'])) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Location &amp; College</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><?= e($p['locality']) ?>, <?= e($p['city']) ?><br><span class="text-muted" style="font-size: 12.5px;">Near <?= e($p['nearby_college'] ?: 'City Center') ?></span></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Type &amp; Sharing</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><?= e($p['property_type']) ?> &bull; <?= e($p['sharing_type']) ?> &bull; <?= e($p['gender_preference']) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Food / Electricity</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td>
                                    Food: <strong><?= (int) $p['food_included'] ? 'Included' : 'Excluded' ?></strong><br>
                                    Electricity: <strong><?= (int) $p['electricity_included'] ? 'Included' : 'Extra' ?></strong>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Student Rating</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td>&#9733; <strong><?= (float) $p['avg_rating'] > 0 ? e(number_format((float) $p['avg_rating'], 1)) : 'New' ?></strong> (<?= (int) $p['review_count'] ?> reviews)</td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Facilities</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td style="font-size: 13px;"><?= e($p['facilities']) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <td><strong>Action</strong></td>
                            <?php foreach ($props as $p): ?>
                                <td><a href="property.php?id=<?= (int) $p['id'] ?>" class="btn btn-dark btn-sm">View Details &rarr;</a></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const url = new URL(window.location.href);
    if (!url.searchParams.get('ids')) {
        const saved = RoomoraCompare.getIds();
        if (saved.length > 0) {
            window.location.replace('compare.php?ids=' + saved.join(','));
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

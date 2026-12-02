<?php
require_once __DIR__ . '/auth.php';

$currentUser = current_user();
$flash = get_flash();
$unreadNotifs = 0;
if ($currentUser) {
    try {
        $unreadNotifs = count_unread_notifications(get_db(), (int) $currentUser['id']);
    } catch (Throwable $e) {
        $unreadNotifs = 0;
    }
}

$pageTitle = $pageTitle ?? 'ROOMORA — Student Accommodation Finder';
$activePage = $activePage ?? '';
$loadMaps = $loadMaps ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="ROOMORA helps students discover verified PGs, hostels, shared rooms, and flats near colleges with budget filters, Google Maps distance, and real student reviews.">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <?php if ($loadMaps && GOOGLE_MAPS_API_KEY === ''): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a href="index.php" class="brand-logo">
            <span class="brand-mark">R</span>
            <span class="brand-text">ROOMORA</span>
        </a>

        <nav class="nav-links" id="mainNav">
            <a href="explore.php" class="<?= $activePage === 'explore' ? 'active' : '' ?>">Explore Stays</a>
            <a href="map-search.php" class="<?= $activePage === 'map' ? 'active' : '' ?>">Map Search</a>
            <a href="compare.php" class="<?= $activePage === 'compare' ? 'active' : '' ?>">
                Compare <span class="compare-pill" id="navCompareCount" style="display:none;">0</span>
            </a>
            <a href="roommates.php" class="<?= $activePage === 'roommates' ? 'active' : '' ?>">Roommate Finder</a>
            <?php if ($currentUser && $currentUser['role'] === 'owner'): ?>
                <a href="add-property.php" class="<?= $activePage === 'add-property' ? 'active' : '' ?>">+ List Property</a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <?php if ($currentUser): ?>
                <?php $dashUrl = dashboard_url_for_role($currentUser['role']); ?>
                <a href="<?= e($dashUrl) ?>" class="btn btn-dark-outline btn-sm nav-dash-btn">
                    <span class="avatar-dot"><?= e(strtoupper(substr($currentUser['name'], 0, 1))) ?></span>
                    <span><?= e(explode(' ', $currentUser['name'])[0]) ?></span>
                    <?php if ($unreadNotifs > 0): ?>
                        <span class="notif-dot"><?= $unreadNotifs ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="btn btn-ghost-light btn-sm">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-ghost-light btn-sm">Log In</a>
                <a href="register.php" class="btn btn-primary btn-sm">Sign Up</a>
            <?php endif; ?>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu" type="button">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container" style="margin-top: 16px;">
        <div class="alert alert-<?= e($flash['type']) ?>">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    </div>
<?php endif; ?>

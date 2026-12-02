<?php
$loadMaps = $loadMaps ?? false;
?>
<div id="compareBar" class="compare-floating-bar" style="display: none;">
    <div class="container compare-bar-inner">
        <div>
            <strong id="compareBarText">0 properties selected to compare</strong>
            <span class="text-muted-light" style="font-size: 13px; margin-left: 8px;">Select up to 3 stays</span>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-ghost-light btn-sm" onclick="RoomoraCompare.clear()">Clear</button>
            <a href="compare.php" class="btn btn-primary btn-sm" id="compareGoBtn">Compare Now &rarr;</a>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container footer-grid">
        <div>
            <a href="index.php" class="brand-logo" style="margin-bottom: 14px;">
                <span class="brand-mark">R</span>
                <span class="brand-text">ROOMORA</span>
            </a>
            <p class="footer-desc">
                Find Your Space. Build Your Future. India's student-first platform to discover verified PGs, hostels, rooms, and flats near top universities.
            </p>
        </div>

        <div>
            <h4>Discover</h4>
            <ul>
                <li><a href="explore.php">Explore All Stays</a></li>
                <li><a href="map-search.php">Interactive Map Search</a></li>
                <li><a href="explore.php?city=Shirpur&college=NMIMS+Shirpur">Stays Near NMIMS Shirpur</a></li>
                <li><a href="explore.php?city=Pune">PGs &amp; Hostels in Pune</a></li>
                <li><a href="explore.php?city=Mumbai">Student Flats in Mumbai</a></li>
            </ul>
        </div>

        <div>
            <h4>Platform</h4>
            <ul>
                <li><a href="register.php?role=student">Student Sign Up</a></li>
                <li><a href="register.php?role=owner">List Your Property</a></li>
                <li><a href="roommates.php">Roommate Finder</a></li>
                <li><a href="compare.php">Compare Properties</a></li>
            </ul>
        </div>

        <div>
            <h4>Support &amp; Trust</h4>
            <ul>
                <li><a href="index.php#how-it-works">How Roomora Works</a></li>
                <li><a href="index.php#faq">Frequently Asked Questions</a></li>
                <li><a href="login.php">Dashboard Login</a></li>
                <li><span style="color: #A3A3A3; font-size: 14px;">support@roomora.in</span></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> ROOMORA. All rights reserved.</span>
        <span>Built with Yellow &bull; Black &bull; White</span>
    </div>
</footer>

<div id="toastContainer" class="toast-container"></div>

<script>
window.ROOMORA_CONFIG = {
    googleMapsApiKey: <?= json_encode(GOOGLE_MAPS_API_KEY) ?>,
    isLoggedIn: <?= isset($currentUser) && $currentUser ? 'true' : 'false' ?>
};
</script>
<script src="assets/js/main.js"></script>
<?php if ($loadMaps): ?>
    <script src="assets/js/maps.js"></script>
    <?php if (GOOGLE_MAPS_API_KEY !== ''): ?>
        <script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= urlencode(GOOGLE_MAPS_API_KEY) ?>&libraries=places&callback=initRoomoraGoogleMaps"></script>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>

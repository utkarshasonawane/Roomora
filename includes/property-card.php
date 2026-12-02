<?php
/**
 * Reusable Property Card Partial
 * Expects $prop (array) and $wishlistIds (array of ints).
 */
$propId = (int) $prop['id'];
$isWishlisted = in_array($propId, $wishlistIds ?? [], true);
$availClass = match ($prop['availability_status'] ?? 'Available') {
    'Limited Seats' => 'badge-warning',
    'Occupied' => 'badge-danger',
    default => 'badge-success',
};
$facList = array_filter(array_map('trim', explode(',', (string) ($prop['facilities'] ?? ''))));
$topFacilities = array_slice($facList, 0, 3);
?>
<article class="property-card" data-property-id="<?= $propId ?>">
    <div class="property-card-media">
        <a href="property.php?id=<?= $propId ?>">
            <img src="<?= e($prop['primary_image'] ?? 'uploads/properties/demo-pg-1.svg') ?>" alt="<?= e($prop['title']) ?>" loading="lazy">
        </a>
        <span class="badge badge-dark type-pill"><?= e($prop['property_type']) ?> &bull; <?= e($prop['gender_preference']) ?></span>
        <span class="badge <?= $availClass ?> avail-pill"><?= e($prop['availability_status']) ?></span>
        <button
            type="button"
            class="wishlist-btn <?= $isWishlisted ? 'active' : '' ?>"
            data-property-id="<?= $propId ?>"
            onclick="RoomoraWishlist.toggle(<?= $propId ?>, this)"
            title="<?= $isWishlisted ? 'Remove from Wishlist' : 'Save to Wishlist' ?>"
            aria-label="Save property"
        >
            &#9829;
        </button>
    </div>

    <div class="property-card-body">
        <div class="property-price-row">
            <div>
                <span class="price-tag"><?= e(format_inr((int) $prop['monthly_rent'])) ?></span>
                <span class="price-unit">/ month</span>
            </div>
            <div class="rating-pill">
                <span class="star-icon">&#9733;</span>
                <span><?= (float) ($prop['avg_rating'] ?? 0) > 0 ? e(number_format((float) $prop['avg_rating'], 1)) : 'New' ?></span>
                <?php if ((int) ($prop['review_count'] ?? 0) > 0): ?>
                    <span class="review-cnt">(<?= (int) $prop['review_count'] ?>)</span>
                <?php endif; ?>
            </div>
        </div>

        <h3 class="property-card-title">
            <a href="property.php?id=<?= $propId ?>"><?= e($prop['title']) ?></a>
        </h3>

        <p class="property-location">
            <?= e($prop['locality']) ?>, <?= e($prop['city']) ?>
            <?php if (!empty($prop['nearby_college'])): ?>
                &bull; Near <strong><?= e($prop['nearby_college']) ?></strong>
            <?php endif; ?>
        </p>

        <?php if (isset($prop['distance_km'])): ?>
            <div class="distance-chip">
                <span>&#128205; <?= e(number_format((float) $prop['distance_km'], 1)) ?> km away</span>
                <span>&bull; <?= e($prop['travel_time'] ?? '') ?></span>
            </div>
        <?php endif; ?>

        <div class="facility-pills">
            <span class="pill-mini"><?= e($prop['sharing_type']) ?></span>
            <?php if ((int) ($prop['food_included'] ?? 0) === 1): ?>
                <span class="pill-mini pill-yellow">Food Included</span>
            <?php endif; ?>
            <?php foreach ($topFacilities as $fac): ?>
                <span class="pill-mini"><?= e($fac) ?></span>
            <?php endforeach; ?>
        </div>

        <div class="property-card-footer">
            <label class="compare-check">
                <input type="checkbox" class="compare-checkbox" value="<?= $propId ?>" onchange="RoomoraCompare.toggle(<?= $propId ?>, <?= e(json_encode($prop['title'])) ?>)">
                <span>Compare</span>
            </label>
            <a href="property.php?id=<?= $propId ?>" class="btn btn-dark btn-sm">View Details &rarr;</a>
        </div>
    </div>
</article>

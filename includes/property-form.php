<?php
/**
 * Shared Add/Edit Property Form Partial
 * Expects $formProp (array) and $isEdit (bool).
 */
$selectedFacilities = array_filter(array_map('trim', explode(',', (string) ($formProp['facilities'] ?? ''))));
?>
<form method="POST" enctype="multipart/form-data" class="card" style="padding: 30px; display: flex; flex-direction: column; gap: 18px; border: 2px solid #171717;">
    <?= csrf_field() ?>

    <div class="grid-2" style="gap: 14px;">
        <div class="form-group">
            <label class="form-label">Property Name *</label>
            <input type="text" name="title" class="form-control" required value="<?= e($formProp['title'] ?? '') ?>" placeholder="e.g. Scholars Hive Boys PG near NMIMS">
        </div>
        <div class="form-group">
            <label class="form-label">Accommodation Type *</label>
            <select name="property_type" class="form-control">
                <?php foreach (['PG', 'Hostel', 'Private Room', 'Shared Room', 'Flat'] as $t): ?>
                    <option value="<?= e($t) ?>" <?= ($formProp['property_type'] ?? 'PG') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="grid-3" style="gap: 14px;">
        <div class="form-group">
            <label class="form-label">Sharing Type</label>
            <select name="sharing_type" class="form-control">
                <?php foreach (['Single', 'Double', 'Triple', 'Private'] as $s): ?>
                    <option value="<?= e($s) ?>" <?= ($formProp['sharing_type'] ?? 'Double') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Gender Preference</label>
            <select name="gender_preference" class="form-control">
                <?php foreach (['Unisex', 'Male', 'Female'] as $g): ?>
                    <option value="<?= e($g) ?>" <?= ($formProp['gender_preference'] ?? 'Unisex') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Furnished Status</label>
            <select name="furnished_status" class="form-control">
                <?php foreach (['Furnished', 'Semi-Furnished', 'Unfurnished'] as $f): ?>
                    <option value="<?= e($f) ?>" <?= ($formProp['furnished_status'] ?? 'Furnished') === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="grid-3" style="gap: 14px;">
        <div class="form-group">
            <label class="form-label">City *</label>
            <select name="city" class="form-control" required>
                <?php foreach (ROOMORA_CITIES as $c): ?>
                    <option value="<?= e($c) ?>" <?= ($formProp['city'] ?? 'Pune') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Locality / Area *</label>
            <input type="text" name="locality" class="form-control" required value="<?= e($formProp['locality'] ?? '') ?>" placeholder="e.g. Hinjewadi Phase 1">
        </div>
        <div class="form-group">
            <label class="form-label">Nearest College / University</label>
            <input type="text" name="nearby_college" class="form-control" list="collegeSuggestions" value="<?= e($formProp['nearby_college'] ?? '') ?>" placeholder="e.g. NMIMS Shirpur">
            <datalist id="collegeSuggestions">
                <?php foreach (array_keys(ROOMORA_COLLEGES) as $col): ?>
                    <option value="<?= e($col) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Complete Address *</label>
        <input type="text" name="address" class="form-control" required value="<?= e($formProp['address'] ?? '') ?>" placeholder="Building, Street, Landmark, Pincode">
    </div>

    <!-- Interactive Map Pin Picker -->
    <div>
        <label class="form-label" style="display: block; margin-bottom: 6px;">Pin Property Location on Map (Click or Drag Marker)</label>
        <div id="pickerMap" class="map-container" style="height: 300px; margin-bottom: 10px;"></div>
        <div class="grid-2" style="gap: 12px;">
            <div class="form-group">
                <label class="form-label">Latitude</label>
                <input type="text" id="latInput" name="latitude" class="form-control" value="<?= e((string) ($formProp['latitude'] ?? '18.520400')) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Longitude</label>
                <input type="text" id="lngInput" name="longitude" class="form-control" value="<?= e((string) ($formProp['longitude'] ?? '73.856700')) ?>" required>
            </div>
        </div>
    </div>

    <div class="grid-4" style="gap: 14px;">
        <div class="form-group">
            <label class="form-label">Monthly Rent (₹) *</label>
            <input type="number" name="monthly_rent" class="form-control" required min="500" value="<?= e((string) ($formProp['monthly_rent'] ?? '6000')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Security Deposit (₹)</label>
            <input type="number" name="security_deposit" class="form-control" min="0" value="<?= e((string) ($formProp['security_deposit'] ?? '8000')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Availability Status</label>
            <select name="availability_status" class="form-control">
                <?php foreach (['Available', 'Limited Seats', 'Occupied'] as $av): ?>
                    <option value="<?= e($av) ?>" <?= ($formProp['availability_status'] ?? 'Available') === $av ? 'selected' : '' ?>><?= e($av) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Available Beds</label>
            <input type="number" name="available_beds" class="form-control" min="0" value="<?= e((string) ($formProp['available_beds'] ?? '4')) ?>">
        </div>
    </div>

    <div style="display: flex; gap: 24px; flex-wrap: wrap;">
        <label class="checkbox-item">
            <input type="checkbox" name="food_included" value="1" <?= !empty($formProp['food_included']) ? 'checked' : '' ?>>
            <span>Food / Mess Included in Rent</span>
        </label>
        <label class="checkbox-item">
            <input type="checkbox" name="electricity_included" value="1" <?= !empty($formProp['electricity_included']) ? 'checked' : '' ?>>
            <span>Electricity Included in Rent</span>
        </label>
    </div>

    <div>
        <label class="form-label" style="display: block; margin-bottom: 8px;">Facilities Checklist</label>
        <div class="facility-grid-2">
            <?php foreach (ROOMORA_FACILITIES as $fac): ?>
                <label class="checkbox-item" style="padding: 8px 10px; border: 1px solid #E5E5E5; border-radius: 8px;">
                    <input type="checkbox" name="facilities[]" value="<?= e($fac) ?>" <?= in_array($fac, $selectedFacilities, true) ? 'checked' : '' ?>>
                    <span><?= e($fac) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Property Description *</label>
        <textarea name="description" class="form-control" required placeholder="Describe room size, surroundings, mess menu, distance to campus..."><?= e($formProp['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label class="form-label">Rules &amp; Restrictions</label>
        <textarea name="rules" class="form-control" placeholder="e.g. Gate timings, visitor rules, notice period..."><?= e($formProp['rules'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
        <label class="form-label">Upload Room Photos (JPG, PNG, WEBP — max 5MB each)</label>
        <input type="file" name="property_photos[]" class="form-control" multiple accept="image/jpeg,image/png,image/webp">
        <?php if ($isEdit): ?>
            <span class="text-muted" style="font-size: 12.5px;">Uploading new photos will add them to your property gallery.</span>
        <?php endif; ?>
    </div>

    <div style="display: flex; gap: 12px; justify-content: flex-end;">
        <a href="owner-dashboard.php" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg"><?= $isEdit ? 'Save Changes' : 'Submit for Admin Approval' ?></button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    renderRoomoraPickerMap(
        'pickerMap',
        'latInput',
        'lngInput',
        <?= (float) ($formProp['latitude'] ?? 18.5204) ?>,
        <?= (float) ($formProp['longitude'] ?? 73.8567) ?>
    );
});
</script>

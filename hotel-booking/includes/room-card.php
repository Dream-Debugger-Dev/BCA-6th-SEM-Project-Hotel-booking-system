<?php
/**
 * Reusable room card.
 *
 * Expects:
 *   $room     array  Room row joined with its type name.
 *   $checkIn  string Selected check-in date  (Y-m-d).
 *   $checkOut string Selected check-out date (Y-m-d).
 *   $showAvailability bool Whether to display the availability badge.
 */

$showAvailability = $showAvailability ?? false;
$amenities = array_filter(array_map('trim', explode(',', (string) $room['amenities'])));
$query = http_build_query([
    'id'        => $room['id'],
    'check_in'  => $checkIn,
    'check_out' => $checkOut,
]);

if ($showAvailability) {
    $left = unitsAvailable($room, $checkIn, $checkOut);
}
?>
<div class="col-sm-6 col-lg-4">
    <div class="card room-card h-100">
        <img src="assets/images/<?= e($room['image']) ?>"
             alt="<?= e($room['type_name']) ?> room <?= e($room['room_number']) ?>">

        <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <h5 class="card-title mb-0"><?= e($room['type_name']) ?></h5>
                <span class="badge bg-light text-dark border">#<?= e($room['room_number']) ?></span>
            </div>

            <p class="text-muted small mb-2">
                <i class="bi bi-people"></i>
                Up to <?= (int) $room['capacity'] ?> guest<?= (int) $room['capacity'] > 1 ? 's' : '' ?>
            </p>

            <p class="card-text small text-secondary">
                <?= e(mb_strimwidth((string) $room['description'], 0, 95, '...')) ?>
            </p>

            <div class="mb-3">
                <?php foreach (array_slice($amenities, 0, 3) as $amenity): ?>
                    <span class="amenity-chip"><?= e($amenity) ?></span>
                <?php endforeach; ?>
                <?php if (count($amenities) > 3): ?>
                    <span class="amenity-chip">+<?= count($amenities) - 3 ?> more</span>
                <?php endif; ?>
            </div>

            <?php if ($showAvailability): ?>
                <p class="small mb-2">
                    <?php if ($left > 0): ?>
                        <span class="text-success fw-semibold">
                            <i class="bi bi-check-circle"></i>
                            <?= $left ?> room<?= $left > 1 ? 's' : '' ?> available
                        </span>
                    <?php else: ?>
                        <span class="text-danger fw-semibold">
                            <i class="bi bi-x-circle"></i> Not available for these dates
                        </span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <div class="mt-auto d-flex justify-content-between align-items-center">
                <span class="room-price">
                    <?= money($room['price_per_night']) ?>
                    <small class="text-muted fw-normal">/ night</small>
                </span>

                <a class="btn btn-sm btn-outline-dark" href="room-details.php?<?= e($query) ?>">
                    View details
                </a>
            </div>
        </div>
    </div>
</div>

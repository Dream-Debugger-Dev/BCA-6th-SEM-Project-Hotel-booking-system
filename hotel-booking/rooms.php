<?php
/**
 * Room listing with date based availability filtering.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

[$defaultIn, $defaultOut] = defaultStayDates();

$checkIn    = input($_GET, 'check_in')  ?: $defaultIn;
$checkOut   = input($_GET, 'check_out') ?: $defaultOut;
$typeId     = (int) input($_GET, 'type');
$sort       = input($_GET, 'sort');
$onlyFree   = input($_GET, 'available') === '1';
$dateError  = validateDates($checkIn, $checkOut);

// Fall back to a sane range so the page still renders useful results.
if ($dateError !== null) {
    $checkIn  = $defaultIn;
    $checkOut = $defaultOut;
}

$orderBy = match ($sort) {
    'price_desc' => 'r.price_per_night DESC',
    'capacity'   => 'r.capacity DESC',
    default      => 'r.price_per_night ASC',
};

$sql = 'SELECT r.*, t.name AS type_name
        FROM rooms r
        JOIN room_types t ON t.id = r.type_id
        WHERE 1 = 1';
$params = [];

if ($typeId > 0) {
    $sql .= ' AND r.type_id = :type_id';
    $params[':type_id'] = $typeId;
}

$sql .= ' ORDER BY ' . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Availability is computed in PHP because it depends on the chosen dates.
if ($onlyFree) {
    $rooms = array_values(array_filter(
        $rooms,
        static fn (array $room): bool => isRoomAvailable($room, $checkIn, $checkOut)
    ));
}

$types  = db()->query('SELECT * FROM room_types ORDER BY name')->fetchAll();
$nights = nightsBetween($checkIn, $checkOut);

$pageTitle = 'Rooms';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <h1 class="section-title h2 mb-1">Our rooms</h1>
    <p class="text-secondary">
        Showing availability for
        <strong><?= e(date('d M Y', strtotime($checkIn))) ?></strong> to
        <strong><?= e(date('d M Y', strtotime($checkOut))) ?></strong>
        (<?= $nights ?> night<?= $nights === 1 ? '' : 's' ?>).
    </p>

    <?php if ($dateError !== null): ?>
        <div class="alert alert-warning">
            <?= e($dateError) ?> Showing today's default dates instead.
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card card-soft mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end" data-date-pair>
                <div class="col-6 col-md-2">
                    <label for="check_in" class="form-label fw-semibold small">Check-in</label>
                    <input type="date" class="form-control" id="check_in" name="check_in"
                           value="<?= e($checkIn) ?>" required>
                </div>

                <div class="col-6 col-md-2">
                    <label for="check_out" class="form-label fw-semibold small">Check-out</label>
                    <input type="date" class="form-control" id="check_out" name="check_out"
                           value="<?= e($checkOut) ?>" required>
                </div>

                <div class="col-6 col-md-3">
                    <label for="type" class="form-label fw-semibold small">Room type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Any type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>"
                                <?= $typeId === (int) $type['id'] ? 'selected' : '' ?>>
                                <?= e($type['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label for="sort" class="form-label fw-semibold small">Sort by</label>
                    <select class="form-select" id="sort" name="sort">
                        <option value="price_asc"  <?= $sort !== 'price_desc' && $sort !== 'capacity' ? 'selected' : '' ?>>Price: low to high</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                        <option value="capacity"   <?= $sort === 'capacity' ? 'selected' : '' ?>>Guest capacity</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <button type="submit" class="btn btn-warning w-100 fw-semibold">
                        <i class="bi bi-funnel"></i> Apply
                    </button>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="available" name="available" <?= $onlyFree ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="available">
                            Only show rooms available for these dates
                        </label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Results -->
    <?php if ($rooms === []): ?>
        <div class="alert alert-info">
            No rooms match your filters. Try different dates or clear the room type filter.
        </div>
    <?php else: ?>
        <p class="small text-secondary mb-3"><?= count($rooms) ?> room type(s) found.</p>

        <div class="row g-4">
            <?php $showAvailability = true; ?>
            <?php foreach ($rooms as $room): ?>
                <?php require __DIR__ . '/includes/room-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Single room details with the booking form.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$roomId = (int) input($_GET, 'id');

if ($roomId <= 0) {
    setFlash('warning', 'Please choose a room from the list.');
    redirect('rooms.php');
}

$stmt = db()->prepare(
    'SELECT r.*, t.name AS type_name, t.description AS type_description
     FROM rooms r
     JOIN room_types t ON t.id = r.type_id
     WHERE r.id = :id'
);
$stmt->execute([':id' => $roomId]);
$room = $stmt->fetch();

if (!$room) {
    setFlash('danger', 'That room could not be found.');
    redirect('rooms.php');
}

[$defaultIn, $defaultOut] = defaultStayDates();

$checkIn   = input($_GET, 'check_in')  ?: $defaultIn;
$checkOut  = input($_GET, 'check_out') ?: $defaultOut;
$dateError = validateDates($checkIn, $checkOut);

if ($dateError !== null) {
    $checkIn  = $defaultIn;
    $checkOut = $defaultOut;
}

$nights    = nightsBetween($checkIn, $checkOut);
$left      = unitsAvailable($room, $checkIn, $checkOut);
$amenities = array_filter(array_map('trim', explode(',', (string) $room['amenities'])));

// Other rooms of the same type, offered as alternatives.
$stmt = db()->prepare(
    'SELECT r.*, t.name AS type_name
     FROM rooms r
     JOIN room_types t ON t.id = r.type_id
     WHERE r.type_id = :type_id AND r.id <> :id AND r.status = "available"
     LIMIT 3'
);
$stmt->execute([':type_id' => $room['type_id'], ':id' => $room['id']]);
$similar = $stmt->fetchAll();

$pageTitle = $room['type_name'] . ' Room ' . $room['room_number'];
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="rooms.php">Rooms</a></li>
            <li class="breadcrumb-item active" aria-current="page">
                <?= e($room['type_name']) ?> <?= e($room['room_number']) ?>
            </li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Room information -->
        <div class="col-lg-7">
            <img class="room-hero-img mb-3" src="assets/images/<?= e($room['image']) ?>"
                 alt="<?= e($room['type_name']) ?> room">

            <h1 class="section-title h3 mb-1"><?= e($room['type_name']) ?> Room</h1>
            <p class="text-secondary mb-3">
                Room number <?= e($room['room_number']) ?> &middot;
                sleeps up to <?= (int) $room['capacity'] ?> guest<?= (int) $room['capacity'] > 1 ? 's' : '' ?>
            </p>

            <p><?= nl2br(e((string) $room['description'])) ?></p>
            <p class="text-secondary small"><?= nl2br(e((string) $room['type_description'])) ?></p>

            <h2 class="h5 section-title mt-4">Amenities</h2>
            <div class="mb-3">
                <?php foreach ($amenities as $amenity): ?>
                    <span class="amenity-chip"><?= e($amenity) ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Booking box -->
        <div class="col-lg-5">
            <div class="card card-soft sticky-lg-top" style="top: 5rem;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="room-price"><?= money($room['price_per_night']) ?></span>
                        <span class="text-muted small">per night</span>
                    </div>

                    <?php if ($room['status'] !== 'available'): ?>
                        <div class="alert alert-secondary small mb-0">
                            This room is currently under maintenance and cannot be booked.
                        </div>
                    <?php else: ?>
                        <form action="book.php" method="post" class="needs-validation" novalidate
                              data-booking-form
                              data-price="<?= e((string) $room['price_per_night']) ?>"
                              data-currency="<?= e(CURRENCY) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">

                            <div data-date-pair class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="check_in" class="form-label small fw-semibold">Check-in</label>
                                    <input type="date" class="form-control" id="check_in"
                                           name="check_in" value="<?= e($checkIn) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label for="check_out" class="form-label small fw-semibold">Check-out</label>
                                    <input type="date" class="form-control" id="check_out"
                                           name="check_out" value="<?= e($checkOut) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="guests" class="form-label small fw-semibold">Guests</label>
                                <select class="form-select" id="guests" name="guests" required>
                                    <?php for ($i = 1; $i <= (int) $room['capacity']; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?> guest<?= $i > 1 ? 's' : '' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <div class="summary-row">
                                <span class="text-secondary small">Nights</span>
                                <span data-nights><?= $nights ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total</span>
                                <span data-total><?= money($nights * (float) $room['price_per_night']) ?></span>
                            </div>

                            <p class="small mt-3 mb-2">
                                <?php if ($left > 0): ?>
                                    <span class="text-success">
                                        <i class="bi bi-check-circle"></i>
                                        <?= $left ?> room<?= $left > 1 ? 's' : '' ?> left for these dates
                                    </span>
                                <?php else: ?>
                                    <span class="text-danger">
                                        <i class="bi bi-x-circle"></i>
                                        Fully booked for these dates &mdash; try changing them
                                    </span>
                                <?php endif; ?>
                            </p>

                            <button type="submit" class="btn btn-warning w-100 fw-semibold">
                                <i class="bi bi-calendar-check"></i> Book now
                            </button>

                            <?php if (!isLoggedIn()): ?>
                                <p class="small text-secondary text-center mt-2 mb-0">
                                    You will be asked to log in before the booking is confirmed.
                                </p>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($similar !== []): ?>
        <h2 class="h4 section-title mt-5 mb-3">Other <?= e($room['type_name']) ?> rooms</h2>
        <div class="row g-4">
            <?php $showAvailability = true; ?>
            <?php foreach ($similar as $room): ?>
                <?php require __DIR__ . '/includes/room-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

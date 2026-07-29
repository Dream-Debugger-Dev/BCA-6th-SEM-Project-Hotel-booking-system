<?php
/**
 * Home page: hero banner, availability search and featured rooms.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

[$defaultIn, $defaultOut] = defaultStayDates();

$checkIn  = input($_GET, 'check_in')  ?: $defaultIn;
$checkOut = input($_GET, 'check_out') ?: $defaultOut;

// Six cheapest available rooms are shown as "featured".
$featured = db()->query(
    'SELECT r.*, t.name AS type_name
     FROM rooms r
     JOIN room_types t ON t.id = r.type_id
     WHERE r.status = "available"
     ORDER BY r.price_per_night ASC
     LIMIT 6'
)->fetchAll();

$types = db()->query('SELECT * FROM room_types ORDER BY name')->fetchAll();

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h1 class="display-5 mb-3">Book your stay in a few clicks</h1>
                <p class="lead mb-0 opacity-75">
                    Browse rooms, check live availability for your dates and confirm
                    your reservation online &mdash; no phone calls, no waiting.
                </p>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <!-- Availability search -->
    <div class="card search-card mb-5">
        <div class="card-body p-4">
            <form action="rooms.php" method="get" class="row g-3 align-items-end" data-date-pair>
                <div class="col-md-3">
                    <label for="check_in" class="form-label fw-semibold">Check-in</label>
                    <input type="date" class="form-control" id="check_in" name="check_in"
                           value="<?= e($checkIn) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="check_out" class="form-label fw-semibold">Check-out</label>
                    <input type="date" class="form-control" id="check_out" name="check_out"
                           value="<?= e($checkOut) ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="type" class="form-label fw-semibold">Room type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Any type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>"><?= e($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-warning w-100 fw-semibold">
                        <i class="bi bi-search"></i> Check availability
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Featured rooms -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="section-title h3 mb-0">Featured rooms</h2>
        <a href="rooms.php" class="btn btn-sm btn-outline-dark">View all rooms</a>
    </div>

    <div class="row g-4 mb-5">
        <?php foreach ($featured as $room): ?>
            <?php require __DIR__ . '/includes/room-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <!-- Value propositions -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card card-soft h-100 text-center p-4">
                <i class="bi bi-calendar2-check display-6 text-brand mb-2"></i>
                <h5>Real-time availability</h5>
                <p class="small text-secondary mb-0">
                    Rooms already reserved for your dates are filtered out automatically,
                    so double bookings cannot happen.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-soft h-100 text-center p-4">
                <i class="bi bi-shield-check display-6 text-brand mb-2"></i>
                <h5>Secure accounts</h5>
                <p class="small text-secondary mb-0">
                    Passwords are stored as one-way hashes and every database query
                    uses prepared statements.
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-soft h-100 text-center p-4">
                <i class="bi bi-wallet2 display-6 text-brand mb-2"></i>
                <h5>Flexible payment</h5>
                <p class="small text-secondary mb-0">
                    Pay online at the time of booking or choose to pay at the hotel
                    during check-in.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

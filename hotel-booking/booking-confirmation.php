<?php
/**
 * Booking confirmation / receipt page.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

requireLogin();

$bookingId = (int) input($_GET, 'booking');

$stmt = db()->prepare(
    'SELECT b.*, r.room_number, r.price_per_night, r.image, t.name AS type_name,
            u.name AS guest_name, u.email AS guest_email, u.phone AS guest_phone,
            p.method AS payment_method, p.status AS payment_status,
            p.txn_ref, p.amount AS paid_amount
     FROM bookings b
     JOIN rooms r      ON r.id = b.room_id
     JOIN room_types t ON t.id = r.type_id
     JOIN users u      ON u.id = b.user_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.id = :id AND b.user_id = :user_id'
);
$stmt->execute([':id' => $bookingId, ':user_id' => $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('danger', 'That booking could not be found.');
    redirect('my-bookings.php');
}

$nights = nightsBetween($booking['check_in'], $booking['check_out']);

$pageTitle = 'Booking Confirmed';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-soft">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                        <h1 class="h3 section-title mt-2 mb-1">Booking confirmed</h1>
                        <p class="text-secondary mb-0">
                            Thank you, <?= e($booking['guest_name']) ?>. Your reservation is
                            recorded under booking reference
                            <strong>#<?= (int) $booking['id'] ?></strong>.
                        </p>
                    </div>

                    <hr>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <h2 class="h6 fw-bold">Stay details</h2>
                            <div class="summary-row">
                                <span class="text-secondary small">Room</span>
                                <span><?= e($booking['type_name']) ?> (<?= e($booking['room_number']) ?>)</span>
                            </div>
                            <div class="summary-row">
                                <span class="text-secondary small">Check-in</span>
                                <span><?= e(date('d M Y', strtotime($booking['check_in']))) ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="text-secondary small">Check-out</span>
                                <span><?= e(date('d M Y', strtotime($booking['check_out']))) ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="text-secondary small">Nights</span>
                                <span><?= $nights ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="text-secondary small">Guests</span>
                                <span><?= (int) $booking['guests'] ?></span>
                            </div>
                            <div class="summary-row">
                                <span class="text-secondary small">Status</span>
                                <span class="badge bg-<?= e(statusBadge($booking['status'])) ?>">
                                    <?= e(labelize($booking['status'])) ?>
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h2 class="h6 fw-bold">Payment</h2>

                            <?php if ($booking['payment_method'] !== null): ?>
                                <div class="summary-row">
                                    <span class="text-secondary small">Method</span>
                                    <span><?= e(labelize((string) $booking['payment_method'])) ?></span>
                                </div>
                                <div class="summary-row">
                                    <span class="text-secondary small">Payment status</span>
                                    <span class="badge bg-<?= $booking['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                        <?= e(labelize((string) $booking['payment_status'])) ?>
                                    </span>
                                </div>
                                <div class="summary-row">
                                    <span class="text-secondary small">Reference</span>
                                    <span class="font-monospace small"><?= e((string) $booking['txn_ref']) ?></span>
                                </div>
                            <?php else: ?>
                                <p class="small text-secondary">No payment recorded yet.</p>
                            <?php endif; ?>

                            <div class="summary-row total">
                                <span>Total</span>
                                <span><?= money($booking['total_amount']) ?></span>
                            </div>

                            <?php if ($booking['payment_status'] === 'pending'): ?>
                                <p class="small text-secondary mt-2 mb-0">
                                    Please pay <?= money($booking['total_amount']) ?> at the
                                    reception during check-in.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h2 class="h6 fw-bold">Guest contact</h2>
                    <p class="small text-secondary mb-4">
                        <?= e($booking['guest_name']) ?> &middot;
                        <?= e($booking['guest_email']) ?> &middot;
                        <?= e($booking['guest_phone']) ?>
                    </p>

                    <div class="d-flex flex-wrap gap-2 no-print">
                        <a href="my-bookings.php" class="btn btn-warning fw-semibold">
                            <i class="bi bi-journal-text"></i> View my bookings
                        </a>
                        <button type="button" class="btn btn-outline-dark" onclick="window.print();">
                            <i class="bi bi-printer"></i> Print receipt
                        </button>
                        <a href="rooms.php" class="btn btn-link">Book another room</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

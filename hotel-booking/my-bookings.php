<?php
/**
 * Booking history for the logged in customer.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

requireLogin();

$stmt = db()->prepare(
    'SELECT b.*, r.room_number, r.image, t.name AS type_name,
            p.status AS payment_status, p.method AS payment_method
     FROM bookings b
     JOIN rooms r      ON r.id = b.room_id
     JOIN room_types t ON t.id = r.type_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = :user_id
     ORDER BY b.created_at DESC'
);
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'My Bookings';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <h1 class="section-title h3 mb-1">My bookings</h1>
    <p class="text-secondary">All reservations made from your account.</p>

    <?php if ($bookings === []): ?>
        <div class="card card-soft">
            <div class="card-body text-center p-5">
                <i class="bi bi-journal-x display-6 text-secondary"></i>
                <p class="mt-3 mb-3">You have not made any bookings yet.</p>
                <a href="rooms.php" class="btn btn-warning fw-semibold">Browse rooms</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Room</th>
                            <th scope="col">Stay</th>
                            <th scope="col">Guests</th>
                            <th scope="col">Total</th>
                            <th scope="col">Payment</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $nights = nightsBetween($booking['check_in'], $booking['check_out']);
                            $cancellable = in_array($booking['status'], ['pending', 'confirmed'], true)
                                && strtotime($booking['check_in']) > strtotime('today');
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= (int) $booking['id'] ?></td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="assets/images/<?= e($booking['image']) ?>" alt=""
                                             width="52" height="40" class="rounded"
                                             style="object-fit: cover;">
                                        <div>
                                            <div class="small fw-semibold"><?= e($booking['type_name']) ?></div>
                                            <div class="small text-secondary">
                                                Room <?= e($booking['room_number']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="small">
                                    <?= e(date('d M Y', strtotime($booking['check_in']))) ?><br>
                                    <span class="text-secondary">
                                        to <?= e(date('d M Y', strtotime($booking['check_out']))) ?>
                                        (<?= $nights ?>n)
                                    </span>
                                </td>

                                <td><?= (int) $booking['guests'] ?></td>

                                <td class="fw-semibold"><?= money($booking['total_amount']) ?></td>

                                <td class="small">
                                    <?php if ($booking['payment_method'] === null): ?>
                                        <span class="text-secondary">Not paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-<?= $booking['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                            <?= e(labelize((string) $booking['payment_status'])) ?>
                                        </span>
                                        <div class="text-secondary mt-1">
                                            <?= e(labelize((string) $booking['payment_method'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="badge bg-<?= e(statusBadge($booking['status'])) ?>">
                                        <?= e(labelize($booking['status'])) ?>
                                    </span>
                                </td>

                                <td class="text-end">
                                    <div class="d-flex flex-column flex-sm-row gap-1 justify-content-end">
                                        <?php if ($booking['payment_method'] === null && $booking['status'] !== 'cancelled'): ?>
                                            <a class="btn btn-sm btn-warning"
                                               href="payment.php?booking=<?= (int) $booking['id'] ?>">
                                                Pay now
                                            </a>
                                        <?php else: ?>
                                            <a class="btn btn-sm btn-outline-dark"
                                               href="booking-confirmation.php?booking=<?= (int) $booking['id'] ?>">
                                                Details
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($cancellable): ?>
                                            <form action="cancel-booking.php" method="post" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="booking_id"
                                                       value="<?= (int) $booking['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        data-confirm="Cancel this booking? This cannot be undone.">
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

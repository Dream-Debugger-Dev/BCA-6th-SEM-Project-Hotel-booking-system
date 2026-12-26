<?php
/**
 * Booking management: filtering, status changes and payment settlement.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

const BOOKING_STATUSES = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action    = input($_POST, 'action');
    $bookingId = (int) input($_POST, 'booking_id');

    $stmt = db()->prepare('SELECT * FROM bookings WHERE id = :id');
    $stmt->execute([':id' => $bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        setFlash('danger', 'That booking could not be found.');
        redirect('bookings.php');
    }

    if ($action === 'status') {
        $status = input($_POST, 'status');

        if (!in_array($status, BOOKING_STATUSES, true)) {
            setFlash('danger', 'Invalid booking status.');
            redirect('bookings.php');
        }

        $pdo = db();
        $pdo->beginTransaction();

        try {
            // Serialize status changes with customer bookings for the same room.
            $stmt = $pdo->prepare('SELECT quantity, status FROM rooms WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $booking['room_id']]);
            $room = $stmt->fetch();

            if (in_array($status, ['pending', 'confirmed', 'checked_in'], true)) {
                $takenByOthers = bookedUnits(
                    (int) $booking['room_id'],
                    $booking['check_in'],
                    $booking['check_out'],
                    $bookingId
                );

                if ($room['status'] !== 'available' || $takenByOthers >= (int) $room['quantity']) {
                    $pdo->rollBack();
                    setFlash('warning', 'This booking cannot be activated because the room is unavailable or fully booked for those dates.');
                    redirect('bookings.php');
                }
            }

            $stmt = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $status, ':id' => $bookingId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'The booking status could not be updated. Please try again.');
            redirect('bookings.php');
        }

        setFlash('success', 'Booking #' . $bookingId . ' marked as ' . labelize($status) . '.');
        redirect('bookings.php');
    }

    if ($action === 'settle') {
        // Records an outstanding "pay at hotel" amount as collected.
        $stmt = db()->prepare('SELECT * FROM payments WHERE booking_id = :id');
        $stmt->execute([':id' => $bookingId]);
        $payment = $stmt->fetch();

        if (!$payment) {
            $stmt = db()->prepare(
                'INSERT INTO payments (booking_id, amount, method, status, txn_ref)
                 VALUES (:booking_id, :amount, "pay_at_hotel", "paid", :txn_ref)'
            );
            $stmt->execute([
                ':booking_id' => $bookingId,
                ':amount'     => $booking['total_amount'],
                ':txn_ref'    => generateTxnRef(),
            ]);
        } else {
            $stmt = db()->prepare('UPDATE payments SET status = "paid" WHERE booking_id = :id');
            $stmt->execute([':id' => $bookingId]);
        }

        setFlash('success', 'Payment for booking #' . $bookingId . ' recorded as collected.');
        redirect('bookings.php');
    }
}

/* ------------------------------------------------------------------ */
/* Filters                                                             */
/* ------------------------------------------------------------------ */

$statusFilter = input($_GET, 'status');
$search       = input($_GET, 'q');
$from         = input($_GET, 'from');
$to           = input($_GET, 'to');

$sql = 'SELECT b.*, u.name AS guest_name, u.email AS guest_email, u.phone AS guest_phone,
               r.room_number, t.name AS type_name,
               p.status AS payment_status, p.method AS payment_method, p.txn_ref
        FROM bookings b
        JOIN users u      ON u.id = b.user_id
        JOIN rooms r      ON r.id = b.room_id
        JOIN room_types t ON t.id = r.type_id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE 1 = 1';
$params = [];

if (in_array($statusFilter, BOOKING_STATUSES, true)) {
    $sql .= ' AND b.status = :status';
    $params[':status'] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (u.name LIKE :search OR u.email LIKE :search OR b.id = :exact)';
    $params[':search'] = '%' . $search . '%';
    $params[':exact']  = ctype_digit($search) ? (int) $search : 0;
}

if ($from !== '' && date_create($from)) {
    $sql .= ' AND b.check_in >= :from';
    $params[':from'] = $from;
}

if ($to !== '' && date_create($to)) {
    $sql .= ' AND b.check_out <= :to';
    $params[':to'] = $to;
}

$sql .= ' ORDER BY b.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Bookings';
require __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h4 section-title mb-4">Bookings</h1>

<!-- Filters -->
<div class="card card-soft mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="q" class="form-label small fw-semibold">Search</label>
                <input type="text" class="form-control" id="q" name="q"
                       value="<?= e($search) ?>" placeholder="Guest name, e-mail or booking #">
            </div>

            <div class="col-md-2">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All</option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e(labelize($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="from" class="form-label small fw-semibold">Check-in from</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
            </div>

            <div class="col-md-2">
                <label for="to" class="form-label small fw-semibold">Check-out until</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-semibold flex-grow-1">
                    <i class="bi bi-funnel"></i> Filter
                </button>
                <a href="bookings.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<p class="small text-secondary"><?= count($bookings) ?> booking(s) found.</p>

<!-- Booking table -->
<div class="card card-soft">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Stay</th>
                    <th class="text-end">Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-end">Change status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings === []): ?>
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-4">
                            No bookings match these filters.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($bookings as $booking): ?>
                    <?php $nights = nightsBetween($booking['check_in'], $booking['check_out']); ?>
                    <tr>
                        <td class="fw-semibold"><?= (int) $booking['id'] ?></td>

                        <td class="small">
                            <div class="fw-semibold"><?= e($booking['guest_name']) ?></div>
                            <div class="text-secondary"><?= e($booking['guest_email']) ?></div>
                            <div class="text-secondary"><?= e($booking['guest_phone']) ?></div>
                        </td>

                        <td class="small">
                            <?= e($booking['type_name']) ?><br>
                            <span class="text-secondary">Room <?= e($booking['room_number']) ?></span>
                        </td>

                        <td class="small">
                            <?= e(date('d M Y', strtotime($booking['check_in']))) ?><br>
                            <span class="text-secondary">
                                to <?= e(date('d M Y', strtotime($booking['check_out']))) ?>
                                (<?= $nights ?>n, <?= (int) $booking['guests'] ?>g)
                            </span>
                        </td>

                        <td class="text-end small fw-semibold"><?= money($booking['total_amount']) ?></td>

                        <td class="small">
                            <?php if ($booking['payment_method'] === null): ?>
                                <span class="text-secondary">None</span>
                            <?php else: ?>
                                <span class="badge bg-<?= $booking['payment_status'] === 'paid' ? 'success' : 'warning' ?>">
                                    <?= e(labelize((string) $booking['payment_status'])) ?>
                                </span>
                                <div class="text-secondary mt-1">
                                    <?= e(labelize((string) $booking['payment_method'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($booking['payment_status'] !== 'paid' && $booking['status'] !== 'cancelled'): ?>
                                <form method="post" class="mt-1">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="settle">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success py-0"
                                            data-confirm="Mark this payment as collected?">
                                        Mark paid
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="badge bg-<?= e(statusBadge($booking['status'])) ?>">
                                <?= e(labelize($booking['status'])) ?>
                            </span>
                        </td>

                        <td class="text-end">
                            <form method="post" class="d-flex gap-1 justify-content-end">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">

                                <select name="status" class="form-select form-select-sm" style="width: auto;">
                                    <?php foreach (BOOKING_STATUSES as $status): ?>
                                        <option value="<?= e($status) ?>"
                                            <?= $booking['status'] === $status ? 'selected' : '' ?>>
                                            <?= e(labelize($status)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" class="btn btn-sm btn-dark">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>

<?php
/**
 * Admin dashboard: key figures and the latest bookings.
 */

declare(strict_types=1);

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/admin-header.php';

$pdo = db();

$roomUnits    = (int) $pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM rooms')->fetchColumn();
$roomListings = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$customers    = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$bookingCount = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();

$revenue = (float) $pdo->query(
    'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "paid"'
)->fetchColumn();

$pendingDues = (float) $pdo->query(
    'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "pending"'
)->fetchColumn();

$statusCounts = $pdo->query(
    'SELECT status, COUNT(*) AS total FROM bookings GROUP BY status'
)->fetchAll();

$byStatus = [];
foreach ($statusCounts as $row) {
    $byStatus[$row['status']] = (int) $row['total'];
}

// Rooms occupied today, used for a simple occupancy percentage.
$occupiedToday = (int) $pdo->query(
    'SELECT COUNT(*) FROM bookings
     WHERE status IN ("confirmed", "checked_in")
       AND check_in <= CURDATE() AND check_out > CURDATE()'
)->fetchColumn();

$occupancy = $roomUnits > 0 ? round($occupiedToday / $roomUnits * 100, 1) : 0.0;

$arrivals = (int) $pdo->query(
    'SELECT COUNT(*) FROM bookings
     WHERE check_in = CURDATE() AND status IN ("pending", "confirmed")'
)->fetchColumn();

$departures = (int) $pdo->query(
    'SELECT COUNT(*) FROM bookings
     WHERE check_out = CURDATE() AND status IN ("confirmed", "checked_in")'
)->fetchColumn();

$recent = $pdo->query(
    'SELECT b.*, u.name AS guest_name, r.room_number, t.name AS type_name
     FROM bookings b
     JOIN users u      ON u.id = b.user_id
     JOIN rooms r      ON r.id = b.room_id
     JOIN room_types t ON t.id = r.type_id
     ORDER BY b.created_at DESC
     LIMIT 8'
)->fetchAll();

/**
 * Renders one statistic card.
 */
function statCard(string $label, string $value, string $icon, string $colour = 'brand'): void
{
    ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-secondary small text-uppercase"><?= e($label) ?></div>
                    <div class="stat-value text-<?= e($colour) ?>"><?= e($value) ?></div>
                </div>
                <i class="bi bi-<?= e($icon) ?> stat-icon"></i>
            </div>
        </div>
    </div>
    <?php
}
?>

<h1 class="h4 section-title mb-4">Dashboard</h1>

<!-- Key figures -->
<div class="row g-3 mb-4">
    <?php statCard('Room units', (string) $roomUnits, 'door-closed'); ?>
    <?php statCard('Bookings', (string) $bookingCount, 'calendar-week'); ?>
    <?php statCard('Customers', (string) $customers, 'people'); ?>
    <?php statCard('Revenue collected', money($revenue), 'currency-rupee', 'success'); ?>
</div>

<div class="row g-3 mb-4">
    <?php statCard('Occupancy today', $occupancy . '%', 'pie-chart'); ?>
    <?php statCard('Arrivals today', (string) $arrivals, 'box-arrow-in-right'); ?>
    <?php statCard('Departures today', (string) $departures, 'box-arrow-right'); ?>
    <?php statCard('Payment pending', money($pendingDues), 'hourglass-split', 'warning'); ?>
</div>

<div class="row g-4">
    <!-- Booking status breakdown -->
    <div class="col-lg-4">
        <div class="card card-soft h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Bookings by status</h2>

                <?php
                $allStatuses = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
                ?>
                <?php foreach ($allStatuses as $status): ?>
                    <?php
                    $count   = $byStatus[$status] ?? 0;
                    $percent = $bookingCount > 0 ? round($count / $bookingCount * 100) : 0;
                    ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= e(labelize($status)) ?></span>
                            <span class="text-secondary"><?= $count ?></span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-<?= e(statusBadge($status)) ?>"
                                 role="progressbar" style="width: <?= $percent ?>%"
                                 aria-valuenow="<?= $percent ?>" aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <p class="small text-secondary mb-0">
                    <?= $roomListings ?> room listing(s) covering <?= $roomUnits ?> bookable unit(s).
                </p>
            </div>
        </div>
    </div>

    <!-- Recent bookings -->
    <div class="col-lg-8">
        <div class="card card-soft h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Recent bookings</h2>
                    <a href="bookings.php" class="btn btn-sm btn-outline-dark">Manage all</a>
                </div>

                <?php if ($recent === []): ?>
                    <p class="text-secondary small mb-0">No bookings have been made yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Guest</th>
                                    <th>Room</th>
                                    <th>Stay</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $booking): ?>
                                    <tr>
                                        <td><?= (int) $booking['id'] ?></td>
                                        <td class="small"><?= e($booking['guest_name']) ?></td>
                                        <td class="small">
                                            <?= e($booking['type_name']) ?>
                                            <span class="text-secondary">(<?= e($booking['room_number']) ?>)</span>
                                        </td>
                                        <td class="small">
                                            <?= e(date('d M', strtotime($booking['check_in']))) ?>
                                            &rarr;
                                            <?= e(date('d M', strtotime($booking['check_out']))) ?>
                                        </td>
                                        <td class="small fw-semibold"><?= money($booking['total_amount']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= e(statusBadge($booking['status'])) ?>">
                                                <?= e(labelize($booking['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>

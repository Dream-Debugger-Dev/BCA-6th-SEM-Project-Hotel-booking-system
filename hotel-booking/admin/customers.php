<?php
/**
 * Customer records with their booking totals.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$search = input($_GET, 'q');

$sql = 'SELECT u.*,
               COUNT(b.id) AS booking_count,
               COALESCE(SUM(b.status <> "cancelled"), 0) AS active_bookings,
               COALESCE(SUM(CASE WHEN b.status <> "cancelled" THEN b.total_amount ELSE 0 END), 0) AS total_value,
               MAX(b.created_at) AS last_booking
        FROM users u
        LEFT JOIN bookings b ON b.user_id = u.id
        WHERE 1 = 1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

// Bookings for the customer opened in the detail panel.
$viewId  = (int) input($_GET, 'view');
$details = [];
$viewing = null;

if ($viewId > 0) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->execute([':id' => $viewId]);
    $viewing = $stmt->fetch() ?: null;

    if ($viewing) {
        $stmt = db()->prepare(
            'SELECT b.*, r.room_number, t.name AS type_name
             FROM bookings b
             JOIN rooms r      ON r.id = b.room_id
             JOIN room_types t ON t.id = r.type_id
             WHERE b.user_id = :id
             ORDER BY b.created_at DESC'
        );
        $stmt->execute([':id' => $viewId]);
        $details = $stmt->fetchAll();
    }
}

$pageTitle = 'Customers';
require __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h4 section-title mb-4">Customers</h1>

<div class="card card-soft mb-4">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold">Search customers</label>
                <input type="text" class="form-control" id="q" name="q" value="<?= e($search) ?>"
                       placeholder="Name, e-mail or phone number">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-semibold flex-grow-1">
                    <i class="bi bi-search"></i> Search
                </button>
                <a href="customers.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if ($viewing !== null): ?>
    <div class="card card-soft mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-1"><?= e($viewing['name']) ?></h2>
                    <p class="small text-secondary mb-0">
                        <?= e($viewing['email']) ?> &middot; <?= e($viewing['phone']) ?> &middot;
                        joined <?= e(date('d M Y', strtotime($viewing['created_at']))) ?>
                    </p>
                </div>
                <a href="customers.php" class="btn-close" aria-label="Close details"></a>
            </div>

            <?php if ($details === []): ?>
                <p class="small text-secondary mb-0">This customer has no bookings yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Room</th>
                                <th>Stay</th>
                                <th class="text-end">Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $booking): ?>
                                <tr>
                                    <td><?= (int) $booking['id'] ?></td>
                                    <td class="small">
                                        <?= e($booking['type_name']) ?>
                                        <span class="text-secondary">(<?= e($booking['room_number']) ?>)</span>
                                    </td>
                                    <td class="small">
                                        <?= e(date('d M Y', strtotime($booking['check_in']))) ?>
                                        &rarr;
                                        <?= e(date('d M Y', strtotime($booking['check_out']))) ?>
                                    </td>
                                    <td class="text-end small"><?= money($booking['total_amount']) ?></td>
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
<?php endif; ?>

<p class="small text-secondary"><?= count($customers) ?> customer(s) registered.</p>

<div class="card card-soft">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th class="text-center">Bookings</th>
                    <th class="text-center">Active</th>
                    <th class="text-end">Booking value</th>
                    <th>Last booking</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($customers === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            No customers found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($customer['name']) ?></div>
                            <div class="small text-secondary">
                                Joined <?= e(date('d M Y', strtotime($customer['created_at']))) ?>
                            </div>
                        </td>

                        <td class="small">
                            <?= e($customer['email']) ?><br>
                            <span class="text-secondary"><?= e($customer['phone']) ?></span>
                        </td>

                        <td class="text-center"><?= (int) $customer['booking_count'] ?></td>
                        <td class="text-center"><?= (int) $customer['active_bookings'] ?></td>
                        <td class="text-end small fw-semibold"><?= money($customer['total_value']) ?></td>

                        <td class="small text-secondary">
                            <?= $customer['last_booking']
                                ? e(date('d M Y', strtotime($customer['last_booking'])))
                                : '&mdash;' ?>
                        </td>

                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-dark"
                               href="customers.php?view=<?= (int) $customer['id'] ?>">
                                View bookings
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>

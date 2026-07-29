<?php
/**
 * Occupancy and revenue reports for a chosen date range.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

// Default range: the current month up to today.
$from = input($_GET, 'from') ?: date('Y-m-01');
$to   = input($_GET, 'to')   ?: date('Y-m-d');

if (!date_create($from) || !date_create($to) || strtotime($to) < strtotime($from)) {
    $from = date('Y-m-01');
    $to   = date('Y-m-d');
}

$rangeDays = (int) date_diff(date_create($from), date_create($to))->days + 1;

$pdo = db();

/* ------------------------------------------------------------------ */
/* Headline figures                                                    */
/* ------------------------------------------------------------------ */

$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS bookings,
            COALESCE(SUM(total_amount), 0) AS booked_value,
            COALESCE(SUM(DATEDIFF(check_out, check_in)), 0) AS room_nights,
            COALESCE(SUM(guests), 0) AS guests
     FROM bookings
     WHERE status <> "cancelled"
       AND check_in >= :from AND check_in <= :to'
);
$stmt->execute([':from' => $from, ':to' => $to]);
$totals = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS cancelled,
            COALESCE(SUM(total_amount), 0) AS lost_value
     FROM bookings
     WHERE status = "cancelled" AND check_in >= :from AND check_in <= :to'
);
$stmt->execute([':from' => $from, ':to' => $to]);
$cancelled = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(CASE WHEN p.status = "paid" THEN p.amount ELSE 0 END), 0) AS collected,
            COALESCE(SUM(CASE WHEN p.status = "pending" THEN p.amount ELSE 0 END), 0) AS outstanding
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     WHERE b.check_in >= :from AND b.check_in <= :to'
);
$stmt->execute([':from' => $from, ':to' => $to]);
$payments = $stmt->fetch();

// Total bookable room-nights in the range, used for occupancy.
$roomUnits    = (int) $pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM rooms')->fetchColumn();
$capacityNights = $roomUnits * $rangeDays;
$occupancyRate  = $capacityNights > 0
    ? round((int) $totals['room_nights'] / $capacityNights * 100, 1)
    : 0.0;

$averageRate = (int) $totals['room_nights'] > 0
    ? (float) $totals['booked_value'] / (int) $totals['room_nights']
    : 0.0;

/* ------------------------------------------------------------------ */
/* Breakdown by room type                                              */
/* ------------------------------------------------------------------ */

$stmt = $pdo->prepare(
    'SELECT t.name AS type_name,
            COUNT(b.id) AS bookings,
            COALESCE(SUM(DATEDIFF(b.check_out, b.check_in)), 0) AS room_nights,
            COALESCE(SUM(b.total_amount), 0) AS revenue
     FROM bookings b
     JOIN rooms r      ON r.id = b.room_id
     JOIN room_types t ON t.id = r.type_id
     WHERE b.status <> "cancelled" AND b.check_in >= :from AND b.check_in <= :to
     GROUP BY t.id
     ORDER BY revenue DESC'
);
$stmt->execute([':from' => $from, ':to' => $to]);
$byType = $stmt->fetchAll();

$maxTypeRevenue = 0.0;
foreach ($byType as $row) {
    $maxTypeRevenue = max($maxTypeRevenue, (float) $row['revenue']);
}

/* ------------------------------------------------------------------ */
/* Month by month trend                                                */
/* ------------------------------------------------------------------ */

$stmt = $pdo->prepare(
    'SELECT DATE_FORMAT(check_in, "%Y-%m") AS period,
            COUNT(*) AS bookings,
            COALESCE(SUM(total_amount), 0) AS revenue
     FROM bookings
     WHERE status <> "cancelled" AND check_in >= :from AND check_in <= :to
     GROUP BY period
     ORDER BY period'
);
$stmt->execute([':from' => $from, ':to' => $to]);
$byMonth = $stmt->fetchAll();

$pageTitle = 'Reports';
require __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 section-title mb-0">Reports</h1>
    <button type="button" class="btn btn-sm btn-outline-dark no-print" onclick="window.print();">
        <i class="bi bi-printer"></i> Print
    </button>
</div>

<!-- Range selector -->
<div class="card card-soft mb-4 no-print">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="from" class="form-label small fw-semibold">From (check-in)</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>">
            </div>

            <div class="col-md-3">
                <label for="to" class="form-label small fw-semibold">To (check-in)</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-warning fw-semibold flex-grow-1">
                    <i class="bi bi-arrow-repeat"></i> Update
                </button>
                <a href="reports.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<p class="text-secondary small">
    Showing bookings with a check-in date between
    <strong><?= e(date('d M Y', strtotime($from))) ?></strong> and
    <strong><?= e(date('d M Y', strtotime($to))) ?></strong>
    (<?= $rangeDays ?> day<?= $rangeDays === 1 ? '' : 's' ?>).
</p>

<!-- Headline figures -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-secondary small text-uppercase">Bookings</div>
                <div class="stat-value"><?= (int) $totals['bookings'] ?></div>
                <div class="small text-secondary"><?= (int) $totals['guests'] ?> guest(s)</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-secondary small text-uppercase">Room nights sold</div>
                <div class="stat-value"><?= (int) $totals['room_nights'] ?></div>
                <div class="small text-secondary">of <?= $capacityNights ?> available</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-secondary small text-uppercase">Occupancy rate</div>
                <div class="stat-value"><?= $occupancyRate ?>%</div>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar bg-success" role="progressbar"
                         style="width: <?= min(100, $occupancyRate) ?>%"
                         aria-valuenow="<?= $occupancyRate ?>" aria-valuemin="0"
                         aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-secondary small text-uppercase">Booked value</div>
                <div class="stat-value text-success"><?= money($totals['booked_value']) ?></div>
                <div class="small text-secondary">
                    Avg <?= money($averageRate) ?> / night
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Payment summary -->
    <div class="col-lg-4">
        <div class="card card-soft h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Payments</h2>

                <div class="summary-row">
                    <span class="text-secondary small">Collected</span>
                    <span class="text-success fw-semibold"><?= money($payments['collected']) ?></span>
                </div>
                <div class="summary-row">
                    <span class="text-secondary small">Outstanding (pay at hotel)</span>
                    <span class="text-warning fw-semibold"><?= money($payments['outstanding']) ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total recorded</span>
                    <span><?= money((float) $payments['collected'] + (float) $payments['outstanding']) ?></span>
                </div>

                <hr>

                <h2 class="h6 fw-bold mb-3">Cancellations</h2>
                <div class="summary-row">
                    <span class="text-secondary small">Cancelled bookings</span>
                    <span><?= (int) $cancelled['cancelled'] ?></span>
                </div>
                <div class="summary-row">
                    <span class="text-secondary small">Value not realised</span>
                    <span class="text-danger"><?= money($cancelled['lost_value']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue by room type -->
    <div class="col-lg-8">
        <div class="card card-soft h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Performance by room type</h2>

                <?php if ($byType === []): ?>
                    <p class="small text-secondary mb-0">No bookings in this range.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Room type</th>
                                    <th class="text-center">Bookings</th>
                                    <th class="text-center">Room nights</th>
                                    <th class="text-end">Revenue</th>
                                    <th style="width: 25%;">Share</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byType as $row): ?>
                                    <?php
                                    $share = $maxTypeRevenue > 0
                                        ? round((float) $row['revenue'] / $maxTypeRevenue * 100)
                                        : 0;
                                    ?>
                                    <tr>
                                        <td class="fw-semibold small"><?= e($row['type_name']) ?></td>
                                        <td class="text-center small"><?= (int) $row['bookings'] ?></td>
                                        <td class="text-center small"><?= (int) $row['room_nights'] ?></td>
                                        <td class="text-end small fw-semibold"><?= money($row['revenue']) ?></td>
                                        <td>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" role="progressbar"
                                                     style="width: <?= $share ?>%"
                                                     aria-valuenow="<?= $share ?>"
                                                     aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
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

    <!-- Monthly trend -->
    <div class="col-12">
        <div class="card card-soft">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">Month by month</h2>

                <?php if ($byMonth === []): ?>
                    <p class="small text-secondary mb-0">No bookings in this range.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Month</th>
                                    <th class="text-center">Bookings</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byMonth as $row): ?>
                                    <tr>
                                        <td class="small">
                                            <?= e(date('F Y', strtotime($row['period'] . '-01'))) ?>
                                        </td>
                                        <td class="text-center small"><?= (int) $row['bookings'] ?></td>
                                        <td class="text-end small fw-semibold"><?= money($row['revenue']) ?></td>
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

<?php
/**
 * Simulated payment step.
 *
 * IMPORTANT: no real payment gateway is contacted. The card form only
 * validates the format of the entered values and then records the
 * transaction locally, which is sufficient for this academic project.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

requireLogin();

$bookingId = (int) input($_GET, 'booking');

$stmt = db()->prepare(
    'SELECT b.*, r.room_number, r.price_per_night, r.image, t.name AS type_name
     FROM bookings b
     JOIN rooms r      ON r.id = b.room_id
     JOIN room_types t ON t.id = r.type_id
     WHERE b.id = :id AND b.user_id = :user_id'
);
$stmt->execute([':id' => $bookingId, ':user_id' => $_SESSION['user_id']]);
$booking = $stmt->fetch();

// Guests may only pay for their own bookings.
if (!$booking) {
    setFlash('danger', 'That booking could not be found.');
    redirect('my-bookings.php');
}

if ($booking['status'] === 'cancelled') {
    setFlash('warning', 'This booking has been cancelled and cannot be paid for.');
    redirect('my-bookings.php');
}

// A booking that already has a payment goes straight to the confirmation.
$stmt = db()->prepare('SELECT id FROM payments WHERE booking_id = :id');
$stmt->execute([':id' => $bookingId]);

if ($stmt->fetch()) {
    redirect('booking-confirmation.php?booking=' . $bookingId);
}

$nights = nightsBetween($booking['check_in'], $booking['check_out']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $method = input($_POST, 'method');

    if (!in_array($method, ['card', 'pay_at_hotel'], true)) {
        $errors['method'] = 'Please choose a payment method.';
    }

    if ($method === 'card') {
        $cardName   = input($_POST, 'card_name');
        $cardNumber = preg_replace('/\D/', '', input($_POST, 'card_number'));
        $expiry     = input($_POST, 'card_expiry');
        $cvv        = input($_POST, 'card_cvv');

        if (mb_strlen($cardName) < 2) {
            $errors['card_name'] = 'Enter the name printed on the card.';
        }

        if (strlen((string) $cardNumber) !== 16) {
            $errors['card_number'] = 'Enter a 16 digit card number.';
        }

        if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $expiry, $m)) {
            $errors['card_expiry'] = 'Use the MM/YY format.';
        } else {
            // Reject cards whose expiry month is already in the past.
            $expiryEnd = date_create('last day of 20' . $m[2] . '-' . $m[1]);

            if (!$expiryEnd || $expiryEnd < date_create('today')) {
                $errors['card_expiry'] = 'This card has expired.';
            }
        }

        if (!preg_match('/^[0-9]{3,4}$/', $cvv)) {
            $errors['card_cvv'] = 'Enter the 3 or 4 digit CVV.';
        }
    }

    if ($errors === []) {
        $paymentStatus = $method === 'card' ? 'paid' : 'pending';

        $pdo = db();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO payments (booking_id, amount, method, status, txn_ref)
                 VALUES (:booking_id, :amount, :method, :status, :txn_ref)'
            );
            $stmt->execute([
                ':booking_id' => $bookingId,
                ':amount'     => $booking['total_amount'],
                ':method'     => $method,
                ':status'     => $paymentStatus,
                ':txn_ref'    => generateTxnRef(),
            ]);

            // Either payment route confirms the reservation; only the
            // payment record differs.
            $stmt = $pdo->prepare('UPDATE bookings SET status = "confirmed" WHERE id = :id');
            $stmt->execute([':id' => $bookingId]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            setFlash('danger', 'The payment could not be recorded. Please try again.');
            redirect('payment.php?booking=' . $bookingId);
        }

        setFlash('success', 'Your booking has been confirmed.');
        redirect('booking-confirmation.php?booking=' . $bookingId);
    }
}

$pageTitle = 'Payment';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <h1 class="section-title h3 mb-4">Complete your payment</h1>

    <div class="row g-4">
        <!-- Payment form -->
        <div class="col-lg-7">
            <div class="card card-soft">
                <div class="card-body p-4">
                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle"></i>
                        This is a <strong>simulated</strong> payment screen built for an academic
                        project. No real card is charged and no data is sent to a payment gateway.
                    </div>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger small mb-3">
                            Please correct the highlighted fields and try again.
                        </div>
                    <?php endif; ?>

                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>

                        <h2 class="h6 fw-bold mb-3">Payment method</h2>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="method"
                                   id="method_card" value="card"
                                <?= input($_POST, 'method') !== 'pay_at_hotel' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="method_card">
                                <i class="bi bi-credit-card"></i> Pay now by card
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="method"
                                   id="method_hotel" value="pay_at_hotel"
                                <?= input($_POST, 'method') === 'pay_at_hotel' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="method_hotel">
                                <i class="bi bi-cash-coin"></i> Pay at the hotel during check-in
                            </label>
                        </div>

                        <div data-card-fields class="border rounded p-3 mb-3 bg-light">
                            <div class="mb-3">
                                <label for="card_name" class="form-label small fw-semibold">Name on card</label>
                                <input type="text"
                                       class="form-control <?= isset($errors['card_name']) ? 'is-invalid' : '' ?>"
                                       id="card_name" name="card_name"
                                       value="<?= e(input($_POST, 'card_name')) ?>" maxlength="100">
                                <div class="invalid-feedback"><?= e($errors['card_name'] ?? '') ?></div>
                            </div>

                            <div class="mb-3">
                                <label for="card_number" class="form-label small fw-semibold">Card number</label>
                                <input type="text" data-card-number
                                       class="form-control <?= isset($errors['card_number']) ? 'is-invalid' : '' ?>"
                                       id="card_number" name="card_number"
                                       value="<?= e(input($_POST, 'card_number')) ?>"
                                       placeholder="4111 1111 1111 1111" inputmode="numeric" maxlength="19">
                                <div class="invalid-feedback"><?= e($errors['card_number'] ?? '') ?></div>
                                <div class="form-text">Use any 16 digit test number, for example 4111 1111 1111 1111.</div>
                            </div>

                            <div class="row g-3">
                                <div class="col-6">
                                    <label for="card_expiry" class="form-label small fw-semibold">Expiry (MM/YY)</label>
                                    <input type="text" data-card-expiry
                                           class="form-control <?= isset($errors['card_expiry']) ? 'is-invalid' : '' ?>"
                                           id="card_expiry" name="card_expiry"
                                           value="<?= e(input($_POST, 'card_expiry')) ?>"
                                           placeholder="12/29" maxlength="5" inputmode="numeric">
                                    <div class="invalid-feedback"><?= e($errors['card_expiry'] ?? '') ?></div>
                                </div>

                                <div class="col-6">
                                    <label for="card_cvv" class="form-label small fw-semibold">CVV</label>
                                    <input type="password"
                                           class="form-control <?= isset($errors['card_cvv']) ? 'is-invalid' : '' ?>"
                                           id="card_cvv" name="card_cvv"
                                           placeholder="123" maxlength="4" inputmode="numeric">
                                    <div class="invalid-feedback"><?= e($errors['card_cvv'] ?? '') ?></div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning w-100 fw-semibold">
                            <i class="bi bi-lock"></i> Pay <?= money($booking['total_amount']) ?> and confirm
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Booking summary -->
        <div class="col-lg-5">
            <div class="card card-soft">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">Booking summary</h2>

                    <div class="d-flex gap-3 mb-3">
                        <img src="assets/images/<?= e($booking['image']) ?>" alt=""
                             width="90" height="70" class="rounded" style="object-fit: cover;">
                        <div>
                            <div class="fw-semibold"><?= e($booking['type_name']) ?> Room</div>
                            <div class="small text-secondary">Room <?= e($booking['room_number']) ?></div>
                            <div class="small text-secondary">Booking #<?= (int) $booking['id'] ?></div>
                        </div>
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
                        <span class="text-secondary small">Guests</span>
                        <span><?= (int) $booking['guests'] ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="text-secondary small">
                            <?= money($booking['price_per_night']) ?> &times; <?= $nights ?> night<?= $nights === 1 ? '' : 's' ?>
                        </span>
                        <span><?= money($booking['total_amount']) ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Amount payable</span>
                        <span><?= money($booking['total_amount']) ?></span>
                    </div>
                </div>
            </div>

            <p class="small text-secondary mt-3">
                Your reservation is held as <strong>pending</strong> until this step is completed.
            </p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
/**
 * Creates a booking (status "pending") and forwards the guest to payment.
 *
 * The page is reached either by posting the form on room-details.php, or
 * with ?resume=1 after the visitor logged in half way through a booking.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$resuming = input($_GET, 'resume') === '1';

/* ------------------------------------------------------------------ */
/* Collect the requested stay                                          */
/* ------------------------------------------------------------------ */

if ($resuming) {
    requireLogin();

    $intent = $_SESSION['booking_intent'] ?? null;

    if (!is_array($intent)) {
        redirect('rooms.php');
    }

    $roomId   = (int) $intent['room_id'];
    $checkIn  = (string) $intent['check_in'];
    $checkOut = (string) $intent['check_out'];
    $guests   = (int) $intent['guests'];
} else {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('rooms.php');
    }

    verifyCsrf();

    $roomId   = (int) input($_POST, 'room_id');
    $checkIn  = input($_POST, 'check_in');
    $checkOut = input($_POST, 'check_out');
    $guests   = (int) input($_POST, 'guests');
}

$backToRoom = 'room-details.php?' . http_build_query([
    'id'        => $roomId,
    'check_in'  => $checkIn,
    'check_out' => $checkOut,
]);

/* ------------------------------------------------------------------ */
/* Validate the request                                               */
/* ------------------------------------------------------------------ */

$stmt = db()->prepare('SELECT * FROM rooms WHERE id = :id');
$stmt->execute([':id' => $roomId]);
$room = $stmt->fetch();

if (!$room) {
    setFlash('danger', 'That room could not be found.');
    redirect('rooms.php');
}

$dateError = validateDates($checkIn, $checkOut);

if ($dateError !== null) {
    setFlash('warning', $dateError);
    redirect($backToRoom);
}

if ($room['status'] !== 'available') {
    setFlash('warning', 'This room is currently unavailable for booking.');
    redirect($backToRoom);
}

if ($guests < 1 || $guests > (int) $room['capacity']) {
    setFlash('warning', 'This room accommodates up to ' . (int) $room['capacity'] . ' guests.');
    redirect($backToRoom);
}

/* ------------------------------------------------------------------ */
/* Ask the visitor to log in, remembering what they were booking       */
/* ------------------------------------------------------------------ */

if (!isLoggedIn()) {
    $_SESSION['booking_intent'] = [
        'room_id'   => $roomId,
        'check_in'  => $checkIn,
        'check_out' => $checkOut,
        'guests'    => $guests,
    ];

    setFlash('info', 'Please log in or register to complete your booking.');
    redirect('login.php');
}

unset($_SESSION['booking_intent']);

/* ------------------------------------------------------------------ */
/* Create the booking                                                 */
/* ------------------------------------------------------------------ */

$nights = nightsBetween($checkIn, $checkOut);
$total  = $nights * (float) $room['price_per_night'];

$pdo = db();
$pdo->beginTransaction();

try {
    // Lock the room row so two guests cannot take the last unit at once.
    $stmt = $pdo->prepare('SELECT quantity, status FROM rooms WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $roomId]);
    $locked = $stmt->fetch();

    $taken     = bookedUnits($roomId, $checkIn, $checkOut);
    $remaining = (int) $locked['quantity'] - $taken;

    if ($locked['status'] !== 'available' || $remaining < 1) {
        $pdo->rollBack();
        setFlash('warning', 'Sorry, this room was just booked for those dates. Please try other dates.');
        redirect($backToRoom);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO bookings (user_id, room_id, check_in, check_out, guests, total_amount, status)
         VALUES (:user_id, :room_id, :check_in, :check_out, :guests, :total, "pending")'
    );
    $stmt->execute([
        ':user_id'   => $_SESSION['user_id'],
        ':room_id'   => $roomId,
        ':check_in'  => $checkIn,
        ':check_out' => $checkOut,
        ':guests'    => $guests,
        ':total'     => $total,
    ]);

    $bookingId = (int) $pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    setFlash('danger', 'The booking could not be created. Please try again.');
    redirect($backToRoom);
}

redirect('payment.php?booking=' . $bookingId);

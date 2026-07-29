<?php
/**
 * Cancels a booking that belongs to the logged in customer.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my-bookings.php');
}

verifyCsrf();

$bookingId = (int) input($_POST, 'booking_id');

// The user_id condition makes sure one guest cannot cancel another's booking.
$stmt = db()->prepare('SELECT * FROM bookings WHERE id = :id AND user_id = :user_id');
$stmt->execute([':id' => $bookingId, ':user_id' => $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('danger', 'That booking could not be found.');
    redirect('my-bookings.php');
}

if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
    setFlash('warning', 'Only pending or confirmed bookings can be cancelled.');
    redirect('my-bookings.php');
}

if (strtotime($booking['check_in']) <= strtotime('today')) {
    setFlash('warning', 'Bookings can no longer be cancelled on or after the check-in date.');
    redirect('my-bookings.php');
}

$stmt = db()->prepare('UPDATE bookings SET status = "cancelled" WHERE id = :id');
$stmt->execute([':id' => $bookingId]);

setFlash('success', 'Booking #' . $bookingId . ' has been cancelled and the room released.');
redirect('my-bookings.php');

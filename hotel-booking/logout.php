<?php
/**
 * Ends the customer session.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

// Only the customer keys are cleared so that an administrator working in
// the same browser stays logged in to the admin panel.
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['booking_intent']);

session_regenerate_id(true);

setFlash('success', 'You have been logged out.');
redirect('index.php');

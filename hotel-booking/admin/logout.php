<?php
/**
 * Ends the administrator session.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

// Only the admin keys are removed so a customer session in the same
// browser is left untouched.
unset($_SESSION['admin_id'], $_SESSION['admin_name']);

session_regenerate_id(true);

redirect('login.php');

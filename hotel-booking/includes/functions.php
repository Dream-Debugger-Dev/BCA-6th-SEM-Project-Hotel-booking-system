<?php
/**
 * Shared helper functions used by both the customer and admin modules.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    // Keep session cookies inaccessible to JavaScript and limit cross-site
    // delivery. XAMPP runs over HTTP by default; enable Secure automatically
    // when the deployment uses HTTPS.
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    session_start();
}

/* ------------------------------------------------------------------ */
/* Output escaping                                                     */
/* ------------------------------------------------------------------ */

/**
 * Escapes a value for safe output in HTML (guards against XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Formats an amount as a currency string.
 */
function money(float|string|null $amount): string
{
    return CURRENCY . number_format((float) $amount, 2);
}

/**
 * Converts a stored status value such as "checked_in" into "Checked In".
 */
function labelize(string $value): string
{
    return ucwords(str_replace('_', ' ', $value));
}

/**
 * Bootstrap badge colour for each booking status.
 */
function statusBadge(string $status): string
{
    return match ($status) {
        'confirmed'   => 'success',
        'pending'     => 'warning',
        'checked_in'  => 'primary',
        'checked_out' => 'secondary',
        'cancelled'   => 'danger',
        default       => 'light',
    };
}

/* ------------------------------------------------------------------ */
/* Navigation and flash messages                                       */
/* ------------------------------------------------------------------ */

/**
 * Redirects to another page and stops execution.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Stores a one-time message shown on the next page load.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Returns and clears the stored flash message.
 */
function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/* ------------------------------------------------------------------ */
/* Authentication helpers                                              */
/* ------------------------------------------------------------------ */

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function currentUserName(): string
{
    return (string) ($_SESSION['user_name'] ?? '');
}

/**
 * Blocks access to customer pages for visitors who are not logged in.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Blocks access to admin pages for anyone who is not an administrator.
 */
function requireAdmin(): void
{
    if (!isAdmin()) {
        setFlash('warning', 'Please log in as an administrator.');
        redirect('login.php');
    }
}

/* ------------------------------------------------------------------ */
/* CSRF protection                                                     */
/* ------------------------------------------------------------------ */

/**
 * Returns the CSRF token for the current session, creating it if needed.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Renders the hidden CSRF input for forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Aborts the request if the submitted CSRF token is missing or wrong.
 */
function verifyCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';

    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(400);
        exit('Invalid form submission. Please go back and try again.');
    }
}

/* ------------------------------------------------------------------ */
/* Booking / availability logic                                        */
/* ------------------------------------------------------------------ */

/**
 * Number of nights between two dates. Returns 0 for invalid ranges.
 */
function nightsBetween(string $checkIn, string $checkOut): int
{
    $in  = strictDate($checkIn);
    $out = strictDate($checkOut);

    if (!$in || !$out || $out <= $in) {
        return 0;
    }

    return (int) $in->diff($out)->days;
}

/**
 * Validates a check-in / check-out pair.
 *
 * @return string|null An error message, or null when the dates are valid.
 */
function validateDates(string $checkIn, string $checkOut): ?string
{
    $in  = strictDate($checkIn);
    $out = strictDate($checkOut);

    if (!$in || !$out) {
        return 'Please choose a valid check-in and check-out date.';
    }

    $today = date_create('today');

    if ($in < $today) {
        return 'The check-in date cannot be in the past.';
    }

    if ($out <= $in) {
        return 'The check-out date must be after the check-in date.';
    }

    if ($in->diff($out)->days > 30) {
        return 'A single booking cannot exceed 30 nights.';
    }

    return null;
}

/** Parses only a real calendar date written as YYYY-MM-DD. */
function strictDate(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return null;
    }

    return $date->format('Y-m-d') === $value ? $date : null;
}

/**
 * Counts how many units of a room are already taken for a date range.
 *
 * Two ranges overlap when  existing.check_in < requested.check_out
 * AND existing.check_out > requested.check_in.  Cancelled and
 * checked-out bookings never block a room.
 */
function bookedUnits(int $roomId, string $checkIn, string $checkOut, ?int $excludeBookingId = null): int
{
    $sql = 'SELECT COALESCE(SUM(1), 0)
            FROM bookings
            WHERE room_id = :room_id
              AND status IN ("pending", "confirmed", "checked_in")
              AND check_in  < :check_out
              AND check_out > :check_in';

    if ($excludeBookingId !== null) {
        $sql .= ' AND id <> :exclude_booking_id';
    }

    $stmt = db()->prepare($sql);
    $params = [
        ':room_id'   => $roomId,
        ':check_out' => $checkOut,
        ':check_in'  => $checkIn,
    ];
    if ($excludeBookingId !== null) {
        $params[':exclude_booking_id'] = $excludeBookingId;
    }
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

/**
 * How many units of a room can still be booked for the given dates.
 */
function unitsAvailable(array $room, string $checkIn, string $checkOut): int
{
    if ($room['status'] !== 'available') {
        return 0;
    }

    $remaining = (int) $room['quantity'] - bookedUnits((int) $room['id'], $checkIn, $checkOut);

    return max(0, $remaining);
}

/**
 * Convenience wrapper used by the room listing and booking pages.
 */
function isRoomAvailable(array $room, string $checkIn, string $checkOut): bool
{
    return unitsAvailable($room, $checkIn, $checkOut) > 0;
}

/**
 * Builds a reference such as TXN-20260722-4F2A9C for simulated payments.
 */
function generateTxnRef(): string
{
    return 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/* ------------------------------------------------------------------ */
/* Small utilities                                                     */
/* ------------------------------------------------------------------ */

/**
 * Reads a trimmed string from an input array.
 */
function input(array $source, string $key): string
{
    return trim((string) ($source[$key] ?? ''));
}

/**
 * Returns today's date, and tomorrow, as Y-m-d strings.
 */
function defaultStayDates(): array
{
    return [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))];
}

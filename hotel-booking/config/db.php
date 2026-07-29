<?php
/**
 * Database configuration and PDO connection.
 *
 * These are the standard XAMPP defaults (user "root" with an empty
 * password on localhost). If your MySQL setup uses a different user or
 * password, change the values below only.
 */

declare(strict_types=1);

const DB_HOST = 'localhost';
const DB_NAME = 'hotel_booking';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

// Displayed brand name, used across the site.
const SITE_NAME = 'StayEase Hotels';

// Currency symbol used when printing prices.
const CURRENCY = '₹';

/**
 * Returns a single shared PDO connection.
 *
 * PDO is configured to throw exceptions and to return associative
 * arrays. Emulated prepares are switched off so that MySQL performs
 * real prepared statements.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // A friendly message is shown instead of leaking connection details.
        http_response_code(500);
        exit(
            '<h2 style="font-family:sans-serif">Database connection failed</h2>'
            . '<p style="font-family:sans-serif">Start <strong>MySQL</strong> in the XAMPP Control Panel '
            . 'and make sure <code>database.sql</code> has been imported through phpMyAdmin.</p>'
        );
    }

    return $pdo;
}

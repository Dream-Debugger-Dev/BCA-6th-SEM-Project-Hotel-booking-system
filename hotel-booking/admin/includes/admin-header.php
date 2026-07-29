<?php
/**
 * Shared header for the admin panel.
 *
 * Including this file also enforces that an administrator is logged in,
 * so every admin page is protected automatically.
 */

require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pageTitle = $pageTitle ?? 'Admin';
$current   = basename($_SERVER['PHP_SELF']);

/**
 * Builds a sidebar link and marks it active on the matching page.
 */
function adminNav(string $file, string $label, string $icon, string $current): string
{
    $active = $file === $current ? ' active' : '';

    return '<a class="nav-link' . $active . '" href="' . e($file) . '">'
        . '<i class="bi bi-' . e($icon) . ' me-2"></i>' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Admin | <?= e(SITE_NAME) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark bg-dark-brand">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 fw-bold">
            <i class="bi bi-speedometer2"></i> <?= e(SITE_NAME) ?> &mdash; Admin Panel
        </span>

        <div class="d-flex align-items-center gap-3">
            <a class="text-decoration-none small text-warning" href="../index.php" target="_blank">
                <i class="bi bi-box-arrow-up-right"></i> View site
            </a>
            <span class="text-white-50 small d-none d-md-inline">
                <i class="bi bi-person-badge"></i> <?= e((string) ($_SESSION['admin_name'] ?? 'Admin')) ?>
            </span>
            <a class="btn btn-sm btn-outline-light" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <aside class="col-lg-2 admin-sidebar p-3">
            <nav class="nav flex-column">
                <?= adminNav('dashboard.php',  'Dashboard',  'grid-1x2',      $current) ?>
                <?= adminNav('rooms.php',      'Rooms',      'door-closed',   $current) ?>
                <?= adminNav('room-types.php', 'Room Types', 'tags',          $current) ?>
                <?= adminNav('bookings.php',   'Bookings',   'calendar-week', $current) ?>
                <?= adminNav('customers.php',  'Customers',  'people',        $current) ?>
                <?= adminNav('reports.php',    'Reports',    'graph-up',      $current) ?>
            </nav>
        </aside>

        <!-- Main content -->
        <main class="col-lg-10 py-4 px-lg-4">
            <?php $flash = getFlash(); ?>
            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

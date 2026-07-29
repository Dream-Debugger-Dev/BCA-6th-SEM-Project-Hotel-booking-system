<?php
/**
 * Administrator login.
 *
 * This page uses its own minimal layout because the shared admin header
 * requires an authenticated administrator.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if (isAdmin()) {
    redirect('dashboard.php');
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username = input($_POST, 'username');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both your username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = :username');
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['admin_id']   = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];

            redirect('dashboard.php');
        }

        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | <?= e(SITE_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="container">
    <div class="auth-wrapper">
        <div class="text-center mb-4">
            <h1 class="h4 fw-bold text-brand">
                <i class="bi bi-shield-lock"></i> Admin Panel
            </h1>
            <p class="text-secondary small mb-0"><?= e(SITE_NAME) ?></p>
        </div>

        <div class="card card-soft">
            <div class="card-body p-4">
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($username) ?>" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-warning w-100 fw-semibold">Log in</button>
                </form>

                <hr>

                <p class="small text-secondary mb-0">
                    <strong>Default credentials:</strong><br>
                    admin / Admin@123
                </p>
            </div>
        </div>

        <p class="text-center small mt-3">
            <a href="../index.php" class="text-decoration-none">&larr; Back to website</a>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

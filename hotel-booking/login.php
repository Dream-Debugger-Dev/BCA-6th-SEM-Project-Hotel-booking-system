<?php
/**
 * Customer login.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email    = input($_POST, 'email');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please enter both your e-mail address and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // The same message is used for unknown e-mails and wrong passwords
        // so that valid accounts cannot be discovered from the response.
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id']   = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];

            // Resume an interrupted booking if there is one.
            if (!empty($_SESSION['booking_intent'])) {
                redirect('book.php?resume=1');
            }

            setFlash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect('index.php');
        }

        $error = 'Invalid e-mail address or password.';
    }
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-wrapper">
        <div class="card card-soft">
            <div class="card-body p-4">
                <h1 class="h4 section-title mb-1">Log in</h1>
                <p class="text-secondary small mb-4">Access your bookings and reserve new rooms.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" class="needs-validation" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail address</label>
                        <input type="email" class="form-control" id="email" name="email"
                               value="<?= e($email) ?>" required autofocus>
                        <div class="invalid-feedback">Your e-mail address is required.</div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Your password is required.</div>
                    </div>

                    <button type="submit" class="btn btn-warning w-100 fw-semibold">Log in</button>
                </form>

                <p class="text-center small text-secondary mt-3 mb-0">
                    New here? <a href="register.php">Create an account</a>.
                </p>

                <hr>

                <p class="small text-secondary mb-0">
                    <strong>Demo account:</strong><br>
                    demo@example.com / Demo@123
                </p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

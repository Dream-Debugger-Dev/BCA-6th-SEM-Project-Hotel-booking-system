<?php
/**
 * Customer registration.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$name   = '';
$email  = '';
$phone  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name    = input($_POST, 'name');
    $email   = input($_POST, 'email');
    $phone   = input($_POST, 'phone');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Please enter your full name (2 to 100 characters).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors['phone'] = 'Please enter a 10 digit mobile number.';
    }

    if (mb_strlen($password) < 8) {
        $errors['password'] = 'The password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'The password must contain both letters and numbers.';
    }

    if ($password !== $confirm) {
        $errors['confirm_password'] = 'The two passwords do not match.';
    }

    // Reject duplicate e-mail addresses before attempting the insert.
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch()) {
            $errors['email'] = 'An account with this e-mail address already exists.';
        }
    }

    if ($errors === []) {
        $stmt = db()->prepare(
            'INSERT INTO users (name, email, phone, password_hash)
             VALUES (:name, :email, :phone, :hash)'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ]);

        setFlash('success', 'Your account has been created. Please log in to continue.');
        redirect('login.php');
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-wrapper">
        <div class="card card-soft">
            <div class="card-body p-4">
                <h1 class="h4 section-title mb-1">Create an account</h1>
                <p class="text-secondary small mb-4">
                    Registration lets you book rooms and track your reservations.
                </p>

                <form method="post" class="needs-validation" novalidate>
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               id="name" name="name" value="<?= e($name) ?>"
                               maxlength="100" required>
                        <div class="invalid-feedback"><?= e($errors['name'] ?? 'Your name is required.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail address</label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               id="email" name="email" value="<?= e($email) ?>"
                               maxlength="150" required>
                        <div class="invalid-feedback"><?= e($errors['email'] ?? 'A valid e-mail is required.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Mobile number</label>
                        <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                               id="phone" name="phone" value="<?= e($phone) ?>"
                               pattern="[0-9]{10}" inputmode="numeric" required>
                        <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Enter a 10 digit number.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password" minlength="8" required>
                        <div class="form-text">At least 8 characters, including letters and numbers.</div>
                        <div class="invalid-feedback"><?= e($errors['password'] ?? 'A password is required.') ?></div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm password</label>
                        <input type="password"
                               class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                               id="confirm_password" name="confirm_password" minlength="8" required>
                        <div class="invalid-feedback">
                            <?= e($errors['confirm_password'] ?? 'Please repeat the password.') ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-warning w-100 fw-semibold">Register</button>
                </form>

                <p class="text-center small text-secondary mt-3 mb-0">
                    Already registered? <a href="login.php">Log in here</a>.
                </p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

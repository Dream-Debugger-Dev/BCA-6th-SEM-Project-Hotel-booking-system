<?php
/**
 * Customer profile: contact details and password change.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

$stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('logout.php');
}

$errors = [];
$action = input($_POST, 'action');

/* ------------------------------------------------------------------ */
/* Update contact details                                             */
/* ------------------------------------------------------------------ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'details') {
    verifyCsrf();

    $name  = input($_POST, 'name');
    $email = input($_POST, 'email');
    $phone = input($_POST, 'phone');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Please enter your full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = :email AND id <> :id');
        $stmt->execute([':email' => $email, ':id' => $userId]);

        if ($stmt->fetch()) {
            $errors['email'] = 'Another account already uses this e-mail address.';
        }
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors['phone'] = 'Please enter a 10 digit mobile number.';
    }

    if ($errors === []) {
        $stmt = db()->prepare(
            'UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':id'    => $userId,
        ]);

        $_SESSION['user_name'] = $name;

        setFlash('success', 'Your profile has been updated.');
        redirect('profile.php');
    }

    // Keep the submitted values on screen when validation failed.
    $user['name']  = $name;
    $user['email'] = $email;
    $user['phone'] = $phone;
}

/* ------------------------------------------------------------------ */
/* Change password                                                    */
/* ------------------------------------------------------------------ */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'password') {
    verifyCsrf();

    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!password_verify($current, $user['password_hash'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }

    if (mb_strlen($new) < 8) {
        $errors['new_password'] = 'The new password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $errors['new_password'] = 'The new password must contain both letters and numbers.';
    }

    if ($new !== $confirm) {
        $errors['confirm_password'] = 'The two passwords do not match.';
    }

    if ($errors === []) {
        $stmt = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([
            ':hash' => password_hash($new, PASSWORD_DEFAULT),
            ':id'   => $userId,
        ]);

        setFlash('success', 'Your password has been changed.');
        redirect('profile.php');
    }
}

/* ------------------------------------------------------------------ */
/* Small booking summary shown beside the forms                        */
/* ------------------------------------------------------------------ */

$stmt = db()->prepare(
    'SELECT COUNT(*) AS total,
            SUM(status = "cancelled") AS cancelled,
            SUM(status IN ("pending", "confirmed", "checked_in")) AS active
     FROM bookings WHERE user_id = :id'
);
$stmt->execute([':id' => $userId]);
$counts = $stmt->fetch();

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <h1 class="section-title h3 mb-4">My profile</h1>

    <div class="row g-4">
        <!-- Contact details -->
        <div class="col-lg-6">
            <div class="card card-soft h-100">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">Contact details</h2>

                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="details">

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">Full name</label>
                            <input type="text"
                                   class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                   id="name" name="name" value="<?= e($user['name']) ?>"
                                   maxlength="100" required>
                            <div class="invalid-feedback"><?= e($errors['name'] ?? 'Name is required.') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">E-mail address</label>
                            <input type="email"
                                   class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                   id="email" name="email" value="<?= e($user['email']) ?>"
                                   maxlength="150" required>
                            <div class="invalid-feedback"><?= e($errors['email'] ?? 'A valid e-mail is required.') ?></div>
                        </div>

                        <div class="mb-4">
                            <label for="phone" class="form-label small fw-semibold">Mobile number</label>
                            <input type="tel"
                                   class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                   id="phone" name="phone" value="<?= e($user['phone']) ?>"
                                   pattern="[0-9]{10}" inputmode="numeric" required>
                            <div class="invalid-feedback"><?= e($errors['phone'] ?? 'Enter a 10 digit number.') ?></div>
                        </div>

                        <button type="submit" class="btn btn-warning fw-semibold">Save changes</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Password -->
        <div class="col-lg-6">
            <div class="card card-soft h-100">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">Change password</h2>

                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="password">

                        <div class="mb-3">
                            <label for="current_password" class="form-label small fw-semibold">
                                Current password
                            </label>
                            <input type="password"
                                   class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                                   id="current_password" name="current_password" required>
                            <div class="invalid-feedback">
                                <?= e($errors['current_password'] ?? 'Enter your current password.') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label small fw-semibold">New password</label>
                            <input type="password"
                                   class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                                   id="new_password" name="new_password" minlength="8" required>
                            <div class="form-text">At least 8 characters, with letters and numbers.</div>
                            <div class="invalid-feedback">
                                <?= e($errors['new_password'] ?? 'Enter a new password.') ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label small fw-semibold">
                                Confirm new password
                            </label>
                            <input type="password"
                                   class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                   id="confirm_password" name="confirm_password" minlength="8" required>
                            <div class="invalid-feedback">
                                <?= e($errors['confirm_password'] ?? 'Please repeat the new password.') ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-outline-dark fw-semibold">Update password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Account summary -->
        <div class="col-12">
            <div class="card card-soft">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">Account summary</h2>

                    <div class="row text-center g-3">
                        <div class="col-4">
                            <div class="stat-value"><?= (int) $counts['total'] ?></div>
                            <div class="small text-secondary">Total bookings</div>
                        </div>
                        <div class="col-4">
                            <div class="stat-value"><?= (int) $counts['active'] ?></div>
                            <div class="small text-secondary">Active</div>
                        </div>
                        <div class="col-4">
                            <div class="stat-value"><?= (int) $counts['cancelled'] ?></div>
                            <div class="small text-secondary">Cancelled</div>
                        </div>
                    </div>

                    <p class="small text-secondary text-center mt-3 mb-0">
                        Member since <?= e(date('d M Y', strtotime($user['created_at']))) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

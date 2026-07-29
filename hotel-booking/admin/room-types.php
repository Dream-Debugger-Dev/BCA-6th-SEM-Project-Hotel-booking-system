<?php
/**
 * Room category management (create, update, delete).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$errors = [];
$editId = (int) input($_GET, 'edit');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action      = input($_POST, 'action');
    $id          = (int) input($_POST, 'id');
    $name        = input($_POST, 'name');
    $description = input($_POST, 'description');

    if ($action === 'delete') {
        // A category still used by a room must not disappear.
        $stmt = db()->prepare('SELECT COUNT(*) FROM rooms WHERE type_id = :id');
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            setFlash('warning', 'This room type is still assigned to rooms and cannot be deleted.');
        } else {
            $stmt = db()->prepare('DELETE FROM room_types WHERE id = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Room type deleted.');
        }

        redirect('room-types.php');
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors['name'] = 'Enter a name between 2 and 80 characters.';
    } else {
        $sql  = 'SELECT id FROM room_types WHERE name = :name';
        $args = [':name' => $name];

        if ($action === 'update') {
            $sql .= ' AND id <> :id';
            $args[':id'] = $id;
        }

        $stmt = db()->prepare($sql);
        $stmt->execute($args);

        if ($stmt->fetch()) {
            $errors['name'] = 'A room type with this name already exists.';
        }
    }

    if ($errors === []) {
        if ($action === 'update') {
            $stmt = db()->prepare(
                'UPDATE room_types SET name = :name, description = :description WHERE id = :id'
            );
            $stmt->execute([':name' => $name, ':description' => $description, ':id' => $id]);
            setFlash('success', 'Room type updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO room_types (name, description) VALUES (:name, :description)'
            );
            $stmt->execute([':name' => $name, ':description' => $description]);
            setFlash('success', 'Room type added.');
        }

        redirect('room-types.php');
    }

    $editId = $action === 'update' ? $id : 0;
}

// Row being edited, if any.
$editing = null;

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM room_types WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

$types = db()->query(
    'SELECT t.*, COUNT(r.id) AS room_count
     FROM room_types t
     LEFT JOIN rooms r ON r.type_id = t.id
     GROUP BY t.id
     ORDER BY t.name'
)->fetchAll();

$pageTitle = 'Room Types';
require __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h4 section-title mb-4">Room types</h1>

<div class="row g-4">
    <!-- Form -->
    <div class="col-lg-4">
        <div class="card card-soft">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3">
                    <?= $editing ? 'Edit room type' : 'Add a room type' ?>
                </h2>

                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Name</label>
                        <input type="text"
                               class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               id="name" name="name" maxlength="80" required
                               value="<?= e((string) ($editing['name'] ?? input($_POST, 'name'))) ?>">
                        <div class="invalid-feedback"><?= e($errors['name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label small fw-semibold">Description</label>
                        <textarea class="form-control" id="description" name="description"
                                  rows="4"><?= e((string) ($editing['description'] ?? input($_POST, 'description'))) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-warning fw-semibold">
                        <?= $editing ? 'Save changes' : 'Add room type' ?>
                    </button>

                    <?php if ($editing): ?>
                        <a href="room-types.php" class="btn btn-link">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Existing types -->
    <div class="col-lg-8">
        <div class="card card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th class="text-center">Rooms</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($types === []): ?>
                            <tr>
                                <td colspan="4" class="text-center text-secondary py-4">
                                    No room types yet.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($types as $type): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($type['name']) ?></td>
                                <td class="small text-secondary">
                                    <?= e(mb_strimwidth((string) $type['description'], 0, 90, '...')) ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">
                                        <?= (int) $type['room_count'] ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-dark"
                                       href="room-types.php?edit=<?= (int) $type['id'] ?>">Edit</a>

                                    <form method="post" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $type['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                data-confirm="Delete this room type?">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>

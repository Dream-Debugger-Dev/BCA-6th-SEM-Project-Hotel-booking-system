<?php
/**
 * Room management: add, edit, delete rooms and upload room images.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

const UPLOAD_DIR     = __DIR__ . '/../assets/images/uploads/';
const MAX_IMAGE_SIZE = 2 * 1024 * 1024; // 2 MB

/**
 * Validates and stores an uploaded room image.
 *
 * Only real raster images are accepted (SVG is deliberately excluded
 * because it can contain scripts).
 *
 * @return array{0: ?string, 1: ?string} [stored path, error message]
 */
function storeUploadedImage(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The image could not be uploaded. Please try again.'];
    }

    if ($file['size'] > MAX_IMAGE_SIZE) {
        return [null, 'The image must be smaller than 2 MB.'];
    }

    $info = @getimagesize($file['tmp_name']);

    if ($info === false) {
        return [null, 'That file is not a valid image.'];
    }

    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    if (!isset($allowed[$info[2]])) {
        return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true) && !is_dir(UPLOAD_DIR)) {
        return [null, 'The upload folder could not be created.'];
    }

    // A generated name avoids overwriting files and path traversal.
    $name = 'room-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$info[2]];

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return [null, 'The image could not be saved on the server.'];
    }

    return ['uploads/' . $name, null];
}

$errors = [];
$editId = (int) input($_GET, 'edit');

/* ------------------------------------------------------------------ */
/* Handle form submissions                                             */
/* ------------------------------------------------------------------ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = input($_POST, 'action');
    $id     = (int) input($_POST, 'id');

    if ($action === 'delete') {
        $stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE room_id = :id');
        $stmt->execute([':id' => $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            setFlash(
                'warning',
                'This room has bookings against it, so it cannot be deleted. '
                . 'Set its status to "maintenance" instead.'
            );
        } else {
            $stmt = db()->prepare('DELETE FROM rooms WHERE id = :id');
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Room deleted.');
        }

        redirect('rooms.php');
    }

    $typeId      = (int) input($_POST, 'type_id');
    $roomNumber  = input($_POST, 'room_number');
    $price       = (float) input($_POST, 'price_per_night');
    $capacity    = (int) input($_POST, 'capacity');
    $quantity    = (int) input($_POST, 'quantity');
    $status      = input($_POST, 'status');
    $amenities   = input($_POST, 'amenities');
    $description = input($_POST, 'description');

    // Validation
    $stmt = db()->prepare('SELECT id FROM room_types WHERE id = :id');
    $stmt->execute([':id' => $typeId]);

    if (!$stmt->fetch()) {
        $errors['type_id'] = 'Please choose a valid room type.';
    }

    if ($roomNumber === '' || mb_strlen($roomNumber) > 20) {
        $errors['room_number'] = 'Enter a room number of up to 20 characters.';
    } else {
        $sql  = 'SELECT id FROM rooms WHERE room_number = :number';
        $args = [':number' => $roomNumber];

        if ($action === 'update') {
            $sql .= ' AND id <> :id';
            $args[':id'] = $id;
        }

        $stmt = db()->prepare($sql);
        $stmt->execute($args);

        if ($stmt->fetch()) {
            $errors['room_number'] = 'Another room already uses this number.';
        }
    }

    if ($price <= 0 || $price > 999999) {
        $errors['price_per_night'] = 'Enter a price greater than zero.';
    }

    if ($capacity < 1 || $capacity > 20) {
        $errors['capacity'] = 'Capacity must be between 1 and 20 guests.';
    }

    if ($quantity < 1 || $quantity > 100) {
        $errors['quantity'] = 'Quantity must be between 1 and 100.';
    }

    if (!in_array($status, ['available', 'maintenance'], true)) {
        $errors['status'] = 'Choose a valid status.';
    }

    [$storedImage, $imageError] = storeUploadedImage($_FILES['image'] ?? []);

    if ($imageError !== null) {
        $errors['image'] = $imageError;
    }

    if ($errors === []) {
        if ($action === 'update') {
            $sql = 'UPDATE rooms SET
                        type_id = :type_id, room_number = :room_number,
                        price_per_night = :price, capacity = :capacity,
                        quantity = :quantity, status = :status,
                        amenities = :amenities, description = :description';
            $args = [
                ':type_id'     => $typeId,
                ':room_number' => $roomNumber,
                ':price'       => $price,
                ':capacity'    => $capacity,
                ':quantity'    => $quantity,
                ':status'      => $status,
                ':amenities'   => $amenities,
                ':description' => $description,
                ':id'          => $id,
            ];

            // Keep the existing picture when no new file was chosen.
            if ($storedImage !== null) {
                $sql .= ', image = :image';
                $args[':image'] = $storedImage;
            }

            $sql .= ' WHERE id = :id';

            db()->prepare($sql)->execute($args);
            setFlash('success', 'Room updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO rooms
                    (type_id, room_number, price_per_night, capacity, quantity,
                     status, amenities, description, image)
                 VALUES
                    (:type_id, :room_number, :price, :capacity, :quantity,
                     :status, :amenities, :description, :image)'
            );
            $stmt->execute([
                ':type_id'     => $typeId,
                ':room_number' => $roomNumber,
                ':price'       => $price,
                ':capacity'    => $capacity,
                ':quantity'    => $quantity,
                ':status'      => $status,
                ':amenities'   => $amenities,
                ':description' => $description,
                ':image'       => $storedImage ?? 'standard.svg',
            ]);
            setFlash('success', 'Room added.');
        }

        redirect('rooms.php');
    }

    $editId = $action === 'update' ? $id : 0;
}

/* ------------------------------------------------------------------ */
/* Data for the page                                                   */
/* ------------------------------------------------------------------ */

$editing = null;

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM rooms WHERE id = :id');
    $stmt->execute([':id' => $editId]);
    $editing = $stmt->fetch() ?: null;
}

$types = db()->query('SELECT * FROM room_types ORDER BY name')->fetchAll();

$rooms = db()->query(
    'SELECT r.*, t.name AS type_name,
            (SELECT COUNT(*) FROM bookings b
              WHERE b.room_id = r.id
                AND b.status IN ("confirmed", "checked_in")
                AND b.check_in <= CURDATE() AND b.check_out > CURDATE()) AS occupied_now
     FROM rooms r
     JOIN room_types t ON t.id = r.type_id
     ORDER BY t.name, r.room_number'
)->fetchAll();

/**
 * Returns the posted value, the value being edited, or a default.
 */
function fieldValue(?array $editing, string $key, string $default = ''): string
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        return input($_POST, $key);
    }

    return (string) ($editing[$key] ?? $default);
}

$pageTitle = 'Rooms';
require __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h4 section-title mb-4">Rooms</h1>

<div class="row g-4">
    <!-- Add / edit form -->
    <div class="col-xl-4">
        <div class="card card-soft">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3"><?= $editing ? 'Edit room' : 'Add a room' ?></h2>

                <?php if ($types === []): ?>
                    <div class="alert alert-warning small">
                        Add a <a href="room-types.php">room type</a> first.
                    </div>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                        <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">

                        <div class="mb-3">
                            <label for="type_id" class="form-label small fw-semibold">Room type</label>
                            <select class="form-select <?= isset($errors['type_id']) ? 'is-invalid' : '' ?>"
                                    id="type_id" name="type_id" required>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?= (int) $type['id'] ?>"
                                        <?= fieldValue($editing, 'type_id') === (string) $type['id'] ? 'selected' : '' ?>>
                                        <?= e($type['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= e($errors['type_id'] ?? '') ?></div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="room_number" class="form-label small fw-semibold">Room number</label>
                                <input type="text"
                                       class="form-control <?= isset($errors['room_number']) ? 'is-invalid' : '' ?>"
                                       id="room_number" name="room_number" maxlength="20" required
                                       value="<?= e(fieldValue($editing, 'room_number')) ?>">
                                <div class="invalid-feedback"><?= e($errors['room_number'] ?? '') ?></div>
                            </div>

                            <div class="col-6">
                                <label for="price_per_night" class="form-label small fw-semibold">Price / night</label>
                                <input type="number" step="0.01" min="1"
                                       class="form-control <?= isset($errors['price_per_night']) ? 'is-invalid' : '' ?>"
                                       id="price_per_night" name="price_per_night" required
                                       value="<?= e(fieldValue($editing, 'price_per_night')) ?>">
                                <div class="invalid-feedback"><?= e($errors['price_per_night'] ?? '') ?></div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label for="capacity" class="form-label small fw-semibold">Guests</label>
                                <input type="number" min="1" max="20"
                                       class="form-control <?= isset($errors['capacity']) ? 'is-invalid' : '' ?>"
                                       id="capacity" name="capacity" required
                                       value="<?= e(fieldValue($editing, 'capacity', '2')) ?>">
                                <div class="invalid-feedback"><?= e($errors['capacity'] ?? '') ?></div>
                            </div>

                            <div class="col-4">
                                <label for="quantity" class="form-label small fw-semibold">Units</label>
                                <input type="number" min="1" max="100"
                                       class="form-control <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>"
                                       id="quantity" name="quantity" required
                                       value="<?= e(fieldValue($editing, 'quantity', '1')) ?>">
                                <div class="invalid-feedback"><?= e($errors['quantity'] ?? '') ?></div>
                            </div>

                            <div class="col-4">
                                <label for="status" class="form-label small fw-semibold">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="available"
                                        <?= fieldValue($editing, 'status', 'available') === 'available' ? 'selected' : '' ?>>
                                        Available
                                    </option>
                                    <option value="maintenance"
                                        <?= fieldValue($editing, 'status') === 'maintenance' ? 'selected' : '' ?>>
                                        Maintenance
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="amenities" class="form-label small fw-semibold">Amenities</label>
                            <input type="text" class="form-control" id="amenities" name="amenities"
                                   value="<?= e(fieldValue($editing, 'amenities')) ?>">
                            <div class="form-text">Separate each amenity with a comma.</div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">Description</label>
                            <textarea class="form-control" id="description" name="description"
                                      rows="3"><?= e(fieldValue($editing, 'description')) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label small fw-semibold">Room image</label>
                            <input type="file"
                                   class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                                   id="image" name="image" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG or WEBP, up to 2 MB. Optional.</div>
                            <div class="invalid-feedback"><?= e($errors['image'] ?? '') ?></div>

                            <?php if ($editing): ?>
                                <img class="rounded mt-2" width="120" height="80"
                                     style="object-fit: cover;"
                                     src="../assets/images/<?= e($editing['image']) ?>" alt="Current room image">
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-warning fw-semibold">
                            <?= $editing ? 'Save changes' : 'Add room' ?>
                        </button>

                        <?php if ($editing): ?>
                            <a href="rooms.php" class="btn btn-link">Cancel</a>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Room list -->
    <div class="col-xl-8">
        <div class="card card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Room</th>
                            <th>Type</th>
                            <th class="text-end">Price</th>
                            <th class="text-center">Guests</th>
                            <th class="text-center">Units</th>
                            <th class="text-center">In use</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($rooms === []): ?>
                            <tr>
                                <td colspan="8" class="text-center text-secondary py-4">
                                    No rooms have been added yet.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="../assets/images/<?= e($room['image']) ?>" alt=""
                                             width="48" height="36" class="rounded"
                                             style="object-fit: cover;">
                                        <span class="fw-semibold"><?= e($room['room_number']) ?></span>
                                    </div>
                                </td>
                                <td class="small"><?= e($room['type_name']) ?></td>
                                <td class="text-end small fw-semibold"><?= money($room['price_per_night']) ?></td>
                                <td class="text-center small"><?= (int) $room['capacity'] ?></td>
                                <td class="text-center small"><?= (int) $room['quantity'] ?></td>
                                <td class="text-center small"><?= (int) $room['occupied_now'] ?></td>
                                <td>
                                    <span class="badge bg-<?= $room['status'] === 'available' ? 'success' : 'secondary' ?>">
                                        <?= e(labelize($room['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-dark"
                                       href="rooms.php?edit=<?= (int) $room['id'] ?>">Edit</a>

                                    <form method="post" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                data-confirm="Delete room <?= e($room['room_number']) ?>?">
                                            Delete
                                        </button>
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

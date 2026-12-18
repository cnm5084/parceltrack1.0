
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$rider = auth_require_role('rider');

$errors = [];
$success = '';

$id = filter_var(
    $_GET['id'] ?? $_POST['parcel_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$id) {
    stop(400, 'Invalid parcel reference.');
}

// Confirm that the parcel belongs to this rider.
$stmt = db()->prepare(
    "SELECT parcel_id, tracking_no, current_status
     FROM parcels
     WHERE parcel_id = ? AND rider_id = ?
     LIMIT 1"
);

$stmt->execute([(int)$id, (int)$rider['user_id']]);
$parcel = $stmt->fetch();

if (!$parcel) {
    audit('ACCESS_DENIED', (int)$rider['user_id'], (int)$id);
    stop(404, 'Parcel unavailable.');
}

// Check whether proof already exists.
$stmt = db()->prepare(
    'SELECT proof_id FROM delivery_proofs WHERE parcel_id = ?'
);
$stmt->execute([(int)$id]);
$existingProof = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if ($parcel['current_status'] !== 'Delivered') {
        $errors[] = 'Proof can only be uploaded for delivered parcels.';
    } elseif ($existingProof) {
        $errors[] = 'Delivery proof has already been uploaded.';
    } elseif (
        !isset($_FILES['proof']) ||
        !is_array($_FILES['proof'])
    ) {
        $errors[] = 'Please select an image.';
    } else {
        $file = $_FILES['proof'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed.';
        } elseif (
            !is_int($file['size']) ||
            $file['size'] < 1 ||
            $file['size'] > 5242880
        ) {
            $errors[] = 'Image must not exceed 5 MB.';
        } elseif (
            !is_uploaded_file($file['tmp_name'])
        ) {
            $errors[] = 'Invalid uploaded file.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png'
            ];

            $imageInfo = @getimagesize($file['tmp_name']);

            if (
                !isset($allowed[$mime]) ||
                $imageInfo === false ||
                $imageInfo['mime'] !== $mime
            ) {
                $errors[] = 'Only valid JPG and PNG images are allowed.';
            } else {
                // Storage is outside the public website directory.
                $storage = 'C:/xampp/parceltrack-private/delivery-proofs';

                if (
                    !is_dir($storage) &&
                    !mkdir($storage, 0700, true) &&
                    !is_dir($storage)
                ) {
                    $errors[] = 'Secure storage is unavailable.';
                } else {
                    $bytes = random_bytes(16);
$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

$uuid = vsprintf(
    '%s%s-%s-%s-%s-%s%s%s',
    str_split(bin2hex($bytes), 4)
);
                    $filename = $uuid . '.' . $allowed[$mime];
                    $destination = $storage . '/' . $filename;

                    $pdo = db();

                    try {
                        $pdo->beginTransaction();

                        // Recheck parcel ownership and status.
                        $stmt = $pdo->prepare(
                            "SELECT parcel_id
                             FROM parcels
                             WHERE parcel_id = ?
                               AND rider_id = ?
                               AND current_status = 'Delivered'
                             FOR UPDATE"
                        );

                        $stmt->execute([
                            (int)$id,
                            (int)$rider['user_id']
                        ]);

                        if (!$stmt->fetch()) {
                            throw new RuntimeException('Parcel unavailable.');
                        }

                        $stmt = $pdo->prepare(
                            'SELECT proof_id
                             FROM delivery_proofs
                             WHERE parcel_id = ?'
                        );
                        $stmt->execute([(int)$id]);

                        if ($stmt->fetch()) {
                            throw new RuntimeException('Proof already exists.');
                        }

                        if (!move_uploaded_file(
                            $file['tmp_name'],
                            $destination
                        )) {
                            throw new RuntimeException('File storage failed.');
                        }

                        $stmt = $pdo->prepare(
                            "INSERT INTO delivery_proofs
                             (parcel_id, stored_filename, mime_type,
                              file_size, uploaded_by)
                             VALUES (?, ?, ?, ?, ?)"
                        );

                        $stmt->execute([
                            (int)$id,
                            $uuid,
                            $mime,
                            (int)$file['size'],
                            (int)$rider['user_id']
                        ]);

                        audit(
                            'UPLOAD_ACCEPTED',
                            (int)$rider['user_id'],
                            (int)$id
                        );

                        $pdo->commit();
                        $success = 'Delivery proof uploaded successfully.';

                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }

                        if (is_file($destination)) {
                            unlink($destination);
                        }

                        error_log('Delivery proof error: ' . $e->getMessage());
                        $errors[] = 'Unable to save delivery proof.';
                    }
                }
            }
        }
    }
}

top('Upload Delivery Proof');
?>

<h2>Upload Delivery Proof</h2>

<p>
    Tracking Number:
    <?= esc($parcel['tracking_no']) ?>
</p>

<p>
    Current Status:
    <?= esc($parcel['current_status']) ?>
</p>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
    <p class="success"><?= esc($success) ?></p>
<?php endif; ?>

<?php if (
    $parcel['current_status'] === 'Delivered' &&
    !$existingProof &&
    $success === ''
): ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token"
               value="<?= esc(csrf()) ?>">

        <input type="hidden" name="parcel_id"
               value="<?= (int)$id ?>">

        <label for="proof">Select delivery image (JPG or PNG)</label>

        <input
            type="file"
            id="proof"
            name="proof"
            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
            required
        >

        <p>Maximum file size: 5 MB.</p>

        <button type="submit">Upload Proof</button>
    </form>
<?php elseif ($existingProof): ?>
    <p>Delivery proof has already been uploaded.</p>
<?php else: ?>
    <p>Proof upload is available after the parcel is marked Delivered.</p>
<?php endif; ?>

<p>
    <a href="<?= esc(app_url('rider/my_deliveries.php')) ?>">
        Back to My Deliveries
    </a>
</p>

<?php bottom(); ?>

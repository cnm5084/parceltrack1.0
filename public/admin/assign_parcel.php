
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$admin = auth_require_role('admin');
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $parcelId = filter_input(INPUT_POST, 'parcel_id', FILTER_VALIDATE_INT);
    $riderId = filter_input(INPUT_POST, 'rider_id', FILTER_VALIDATE_INT);

    if (!$parcelId || !$riderId) {
        $errors[] = 'Please select a valid parcel and rider.';
    } else {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            // Lock parcel to prevent simultaneous assignment.
            $stmt = $pdo->prepare(
                "SELECT parcel_id, current_status
                 FROM parcels
                 WHERE parcel_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$parcelId]);
            $parcel = $stmt->fetch();

            if (!$parcel || $parcel['current_status'] !== 'Registered') {
                throw new RuntimeException('Parcel is not available for assignment.');
            }

            // Confirm rider exists and is active.
            $stmt = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE user_id = ?
                   AND role = 'rider'
                   AND is_active = 1
                   AND must_change_pwd = 0"
            );
            $stmt->execute([$riderId]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Selected rider is not available.');
            }

            // Assign parcel.
            $stmt = $pdo->prepare(
                "UPDATE parcels
                 SET rider_id = ?,
                     assigned_by = ?,
                     assigned_at = UTC_TIMESTAMP(),
                     current_status = 'Assigned'
                 WHERE parcel_id = ?
                   AND current_status = 'Registered'"
            );
            $stmt->execute([
                $riderId,
                (int) $admin['user_id'],
                $parcelId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Parcel assignment failed.');
            }

            // Record status history.
            $stmt = $pdo->prepare(
                "INSERT INTO parcel_status_history
                 (parcel_id, status, changed_by)
                 VALUES (?, 'Assigned', ?)"
            );
            $stmt->execute([
                $parcelId,
                (int) $admin['user_id']
            ]);

            // Record audit event.
            audit(
                'PARCEL_ASSIGNED',
                (int) $admin['user_id'],
                $parcelId
            );

            $pdo->commit();
            $success = 'Parcel assigned successfully.';

        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Parcel assignment error: ' . $e->getMessage());
            $errors[] = 'Unable to assign parcel. Please check the parcel and rider.';
        }
    }
}

// Get available parcels.
$parcels = db()->query(
    "SELECT parcel_id, tracking_no, recipient_name
     FROM parcels
     WHERE current_status = 'Registered'
     ORDER BY created_at ASC"
)->fetchAll();

// Get active riders.
$riders = db()->query(
    "SELECT user_id, full_name
     FROM users
     WHERE role = 'rider'
       AND is_active = 1
       AND must_change_pwd = 0
     ORDER BY full_name ASC"
)->fetchAll();

// Page display.
top('Assign Parcel to Rider');
?>

<section>
    <h2>Assign Parcel</h2>

    <?php foreach ($errors as $error): ?>
        <p class="error"><?= esc($error) ?></p>
    <?php endforeach; ?>

    <?php if ($success !== ''): ?>
        <p class="success"><?= esc($success) ?></p>
    <?php endif; ?>

    <?php if (!$parcels): ?>
        <p>No registered parcels are available.</p>
    <?php elseif (!$riders): ?>
        <p>No active riders are available.</p>
    <?php else: ?>
        <form method="post">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= esc(csrf()) ?>"
            >

            <label for="parcel_id">Select Parcel</label>
            <select name="parcel_id" id="parcel_id" required>
                <option value="">Choose parcel</option>
                <?php foreach ($parcels as $parcel): ?>
                    <option value="<?= (int) $parcel['parcel_id'] ?>">
                        <?= esc($parcel['tracking_no']) ?>
                        - <?= esc($parcel['recipient_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="rider_id">Select Rider</label>
            <select name="rider_id" id="rider_id" required>
                <option value="">Choose rider</option>
                <?php foreach ($riders as $rider): ?>
                    <option value="<?= (int) $rider['user_id'] ?>">
                        <?= esc($rider['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Assign Parcel</button>
        </form>
    <?php endif; ?>
</section>

<?php bottom(); ?>

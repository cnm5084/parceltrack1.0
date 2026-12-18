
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $newStatus = $_POST['status'] ?? '';

    if (!in_array($newStatus, ['Out for Delivery', 'Delivered', 'Failed'], true)) {
        $errors[] = 'Invalid delivery status.';
    } else {
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT parcel_id, current_status
                 FROM parcels
                 WHERE parcel_id = ? AND rider_id = ?
                 FOR UPDATE"
            );

            $stmt->execute([(int)$id, (int)$rider['user_id']]);
            $parcel = $stmt->fetch();

            if (!$parcel) {
                throw new RuntimeException('Parcel unavailable.');
            }

            $currentStatus = $parcel['current_status'];

            $allowed = [
                'Assigned' => ['Out for Delivery'],
                'Out for Delivery' => ['Delivered', 'Failed']
            ];

            if (
                !isset($allowed[$currentStatus]) ||
                !in_array($newStatus, $allowed[$currentStatus], true)
            ) {
                throw new RuntimeException('Invalid status transition.');
            }

            $stmt = $pdo->prepare(
                "UPDATE parcels
                 SET current_status = ?,
                     delivered_at = CASE
                         WHEN ? = 'Delivered' THEN UTC_TIMESTAMP()
                         ELSE NULL
                     END
                 WHERE parcel_id = ? AND rider_id = ?"
            );

            $stmt->execute([
                $newStatus,
                $newStatus,
                (int)$id,
                (int)$rider['user_id']
            ]);

            $stmt = $pdo->prepare(
                "INSERT INTO parcel_status_history
                 (parcel_id, status, changed_by)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([
                (int)$id,
                $newStatus,
                (int)$rider['user_id']
            ]);

            audit(
                'STATUS_CHANGE',
                (int)$rider['user_id'],
                (int)$id,
                'Parcel status changed to ' . $newStatus
            );

            $pdo->commit();
            $success = 'Delivery status updated successfully.';

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Status update error: ' . $e->getMessage());
            $errors[] = 'Unable to update delivery status.';
        }
    }
}

// Retrieve parcel assigned to this rider.
$stmt = db()->prepare(
    "SELECT tracking_no, current_status
     FROM parcels
     WHERE parcel_id = ? AND rider_id = ?
     LIMIT 1"
);

$stmt->execute([(int)$id, (int)$rider['user_id']]);
$parcel = $stmt->fetch();

if (!$parcel) {
    audit(
        'ACCESS_DENIED',
        (int)$rider['user_id'],
        (int)$id,
        'Rider parcel access denied'
    );

    stop(404, 'Parcel unavailable.');
}

top('Update Delivery Status');
?>

<h2>Update Delivery Status</h2>

<?php foreach ($errors as $error): ?>
    <p class="error"><?= esc($error) ?></p>
<?php endforeach; ?>

<?php if ($success !== ''): ?>
    <p class="success"><?= esc($success) ?></p>
<?php endif; ?>

<p>
    <strong>Tracking Number:</strong>
    <?= esc($parcel['tracking_no']) ?>
</p>

<p>
    <strong>Current Status:</strong>
    <?= esc($parcel['current_status']) ?>
</p>

<?php
$options = [
    'Assigned' => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered', 'Failed']
];

$nextStatuses = $options[$parcel['current_status']] ?? [];
?>

<?php if ($nextStatuses): ?>
    <form method="post">
        <input type="hidden" name="csrf_token"
               value="<?= esc(csrf()) ?>">

        <input type="hidden" name="parcel_id"
               value="<?= (int)$id ?>">

        <label for="status">New Status</label>

        <select name="status" id="status" required>
            <option value="">Select status</option>

            <?php foreach ($nextStatuses as $status): ?>
                <option value="<?= esc($status) ?>">
                    <?= esc($status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Update Status</button>
    </form>
<?php else: ?>
    <p>This parcel has reached its final delivery status.</p>
<?php endif; ?>

<p>
    <a href="<?= esc(app_url('rider/my_deliveries.php')) ?>">
        Back to My Deliveries
    </a>
</p>

<?php bottom(); ?>

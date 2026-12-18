
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$rider = auth_require_role('rider');

$stmt = db()->prepare(
    "SELECT parcel_id, tracking_no, recipient_name,
            recipient_phone, recipient_address,
            weight_kg, current_status, created_at
     FROM parcels
     WHERE rider_id = ?
     ORDER BY assigned_at DESC, created_at DESC"
);

$stmt->execute([(int) $rider['user_id']]);
$parcels = $stmt->fetchAll();

top('My Deliveries');
?>

<section>
    <h2>My Deliveries</h2>
    <p>View all parcels assigned to you.</p>

    <?php if (!$parcels): ?>
        <p>No parcels have been assigned to you yet.</p>
    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Tracking Number</th>
                    <th>Recipient</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Weight (kg)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($parcels as $parcel): ?>
                    <tr>
                        <td><?= esc($parcel['tracking_no']) ?></td>
                        <td><?= esc($parcel['recipient_name']) ?></td>
                        <td><?= esc($parcel['recipient_phone']) ?></td>
                        <td><?= esc($parcel['recipient_address']) ?></td>
                        <td><?= esc((string) $parcel['weight_kg']) ?></td>
                        <td><?= esc($parcel['current_status']) ?></td>

                        <td>
                            <?php if (in_array(
                                $parcel['current_status'],
                                ['Assigned', 'Out for Delivery'],
                                true
                            )): ?>
                                <a href="<?= esc(
                                    app_url(
                                        'rider/update_status.php?id=' .
                                        (int) $parcel['parcel_id']
                                    )
                                ) ?>">
                                    Update Status
                                </a>
                            <?php else: ?>
                                <span>Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</section>

<?php bottom(); ?>

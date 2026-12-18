
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$admin = auth_require_role('admin');

// Retrieve all parcels with seller and rider information.
$stmt = db()->query(
    "SELECT
        p.parcel_id,
        p.tracking_no,
        p.recipient_name,
        p.recipient_phone,
        p.recipient_address,
        p.weight_kg,
        p.current_status,
        p.created_at,
        s.full_name AS seller_name,
        r.full_name AS rider_name
     FROM parcels p
     JOIN users s ON p.seller_id = s.user_id
     LEFT JOIN users r ON p.rider_id = r.user_id
     ORDER BY p.created_at DESC"
);

$parcels = $stmt->fetchAll();

top('View All Parcels');
?>

<h2>All Parcels</h2>

<p>
    Welcome, <?= esc($admin['full_name']) ?>.
</p>

<p>
    Total Parcels: <strong><?= count($parcels) ?></strong>
</p>

<?php if (!$parcels): ?>

    <p>No parcels found.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>Tracking Number</th>
                <th>Seller</th>
                <th>Rider</th>
                <th>Recipient</th>
                <th>Weight (kg)</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($parcels as $parcel): ?>
                <tr>
                    <td><?= esc($parcel['tracking_no']) ?></td>

                    <td><?= esc($parcel['seller_name']) ?></td>

                    <td>
                        <?= esc($parcel['rider_name'] ?? 'Not Assigned') ?>
                    </td>

                    <td>
                        <?= esc($parcel['recipient_name']) ?><br>
                        <?= esc($parcel['recipient_phone']) ?>
                    </td>

                    <td><?= esc($parcel['weight_kg']) ?></td>

                    <td><?= esc($parcel['current_status']) ?></td>

                    <td><?= esc(local_time($parcel['created_at'])) ?></td>

                    <td>
                        <a href="<?= esc(
                            app_url('parcel_details.php?id=' . (int)$parcel['parcel_id'])
                        ) ?>">
                            View Details
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

<?php endif; ?>

<p>
    <a href="<?= esc(app_url('admin/dashboard.php')) ?>">
        Back to Dashboard
    </a>
</p>

<?php bottom(); ?>

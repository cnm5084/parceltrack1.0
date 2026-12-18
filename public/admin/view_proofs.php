
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$admin = auth_require_role('admin');

$stmt = db()->query(
    "SELECT
        dp.proof_id,
        dp.mime_type,
        dp.file_size,
        dp.uploaded_at,
        p.tracking_no,
        p.recipient_name,
        r.full_name AS rider_name
     FROM delivery_proofs dp
     JOIN parcels p ON dp.parcel_id = p.parcel_id
     JOIN users r ON dp.uploaded_by = r.user_id
     ORDER BY dp.uploaded_at DESC"
);

$proofs = $stmt->fetchAll();

top('Delivery Proofs');
?>

<h2>Delivery Proofs</h2>

<p>Welcome, <?= esc($admin['full_name']) ?>.</p>

<p>
    Total Uploaded Proofs:
    <strong><?= count($proofs) ?></strong>
</p>

<?php if (!$proofs): ?>

    <p>No delivery proofs have been uploaded yet.</p>

<?php else: ?>

    <table>
        <thead>
            <tr>
                <th>Tracking Number</th>
                <th>Recipient</th>
                <th>Rider</th>
                <th>File Type</th>
                <th>File Size</th>
                <th>Uploaded At</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($proofs as $proof): ?>
                <tr>
                    <td><?= esc($proof['tracking_no']) ?></td>
                    <td><?= esc($proof['recipient_name']) ?></td>
                    <td><?= esc($proof['rider_name']) ?></td>
                    <td><?= esc($proof['mime_type']) ?></td>
                    <td>
                        <?= number_format(
                            (int)$proof['file_size'] / 1024,
                            2
                        ) ?> KB
                    </td>
                    <td>
                        <?= esc(local_time($proof['uploaded_at'])) ?>
                    </td>
                    <td>
                        <a href="<?= esc(
                            app_url(
                                'admin/view_proof_image.php?id=' .
                                (int)$proof['proof_id']
                            )
                        ) ?>" target="_blank" rel="noopener">
                            View Image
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


<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

$admin = auth_require_role('admin');

// Default count for every parcel status.
$counts = [
    'Registered' => 0,
    'Assigned' => 0,
    'Out for Delivery' => 0,
    'Delivered' => 0,
    'Failed' => 0
];

// Retrieve parcel counts from the database view.
$stmt = db()->query(
    'SELECT status, total FROM v_dashboard_counts'
);

foreach ($stmt->fetchAll() as $row) {
    $counts[$row['status']] = (int)$row['total'];
}

$totalParcels = array_sum($counts);

top('Admin Dashboard');
?>

<h2>Admin Dashboard</h2>

<p>Welcome, <?= esc($admin['full_name']) ?>.</p>

<h3>Parcel Overview</h3>

<p>
    <strong>Total Parcels:</strong>
    <?= $totalParcels ?>
</p>

<table>
    <thead>
        <tr>
            <th>Parcel Status</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($counts as $status => $total): ?>
            <tr>
                <td><?= esc($status) ?></td>
                <td><?= $total ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>Admin Actions</h3>

<ul>
    <li>
        <a href="<?= esc(app_url('admin/assign_parcel.php')) ?>">
            Assign Parcel to Rider
        </a>
    </li>
    <li>
        <a href="<?= esc(app_url('admin/create_rider.php')) ?>">
            Create Rider Account
        </a>
    </li>
</ul>

<?php bottom(); ?>

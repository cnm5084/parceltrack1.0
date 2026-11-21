<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/bootstrap.php';

$config = app_config();
$proofDir = (string)($config['maintenance']['proofs_dir'] ?? '');
if ($proofDir === '') {
    fwrite(STDERR, "Set maintenance.proofs_dir in the private config.ini first.\n");
    exit(1);
}
if (!is_dir($proofDir) || is_link($proofDir)) {
    fwrite(STDERR, "The proof storage directory is missing or unsafe.\n");
    exit(1);
}

$pdo = db();
$ids = $pdo->query(
    'SELECT parcel_id FROM parcels
     WHERE delivered_at IS NOT NULL
       AND delivered_at <= UTC_TIMESTAMP() - INTERVAL 12 MONTH
       AND anonymised_at IS NULL
     ORDER BY parcel_id'
)->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $rawId) {
    $parcelId = (int)$rawId;
    $pdo->beginTransaction();
    $filesToDelete = [];
    try {
        $stmt = $pdo->prepare(
            'SELECT parcel_id FROM parcels
             WHERE parcel_id=? AND delivered_at IS NOT NULL
               AND delivered_at <= UTC_TIMESTAMP() - INTERVAL 12 MONTH
               AND anonymised_at IS NULL FOR UPDATE'
        );
        $stmt->execute([$parcelId]);
        if (!$stmt->fetchColumn()) {
            $pdo->rollBack();
            continue;
        }

        $stmt = $pdo->prepare('SELECT stored_filename FROM delivery_proofs WHERE parcel_id=?');
        $stmt->execute([$parcelId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $filename) {
            if (!preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/i', (string)$filename)) {
                throw new RuntimeException('Invalid proof filename encountered.');
            }
            $path = $proofDir . DIRECTORY_SEPARATOR . $filename;
            if (is_link($path)) throw new RuntimeException('Unexpected symbolic link in proof storage.');
            if (file_exists($path) && !is_file($path)) throw new RuntimeException('Unexpected proof storage object.');
            $filesToDelete[] = $path;
        }

        // Remove proof metadata and anonymise the parcel record in one DB transaction.
        $stmt = $pdo->prepare('DELETE FROM delivery_proofs WHERE parcel_id=?');
        $stmt->execute([$parcelId]);
        $stmt = $pdo->prepare(
            "UPDATE parcels
             SET recipient_name='Anonymised',recipient_phone='',recipient_address='Anonymised',
                 anonymised_at=UTC_TIMESTAMP()
             WHERE parcel_id=?"
        );
        $stmt->execute([$parcelId]);
        audit('DATA_ANONYMISED', null, $parcelId, 'Delivered parcel anonymised after 12 months');
        $pdo->commit();

        // Files are removed after the database commit. If deletion fails, report it for manual cleanup.
        foreach ($filesToDelete as $path) {
            if (is_file($path) && !unlink($path)) {
                error_log('ParcelTrack: failed to delete an expired proof file for parcel ' . $parcelId);
            }
        }
        echo "Anonymised parcel {$parcelId}\n";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

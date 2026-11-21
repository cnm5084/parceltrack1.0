<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/bootstrap.php';

// Creates fictional test data only. The seller is disabled and cannot log in.
$pdo = db();
$pdo->beginTransaction();
try {
    $suffix = bin2hex(random_bytes(5));
    $email = 'demo-' . $suffix . '@example.invalid';
    $stmt = $pdo->prepare(
        "INSERT INTO users(full_name,email,password_hash,role,is_active)
         VALUES(?,?,?,'seller',0)"
    );
    $stmt->execute([
        'Fictional Demo Seller',
        $email,
        password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)
    ]);
    $sellerId = (int)$pdo->lastInsertId();
    $tracking = 'KC' . strtoupper(bin2hex(random_bytes(6)));
    $stmt = $pdo->prepare(
        "INSERT INTO parcels(tracking_no,seller_id,recipient_name,recipient_phone,recipient_address,weight_kg)
         VALUES(?,?,'Fictional Recipient','0123456789','Fictional test address',1.25)"
    );
    $stmt->execute([$tracking, $sellerId]);
    $parcelId = (int)$pdo->lastInsertId();
    $stmt = $pdo->prepare(
        "INSERT INTO parcel_status_history(parcel_id,status,changed_by) VALUES(?,'Registered',?)"
    );
    $stmt->execute([$parcelId, $sellerId]);
    audit('PARCEL_REGISTERED', $sellerId, $parcelId, 'Fictional demo record created');
    $pdo->commit();
    echo "Demo tracking number: {$tracking}\nDisabled seller ID: {$sellerId}\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

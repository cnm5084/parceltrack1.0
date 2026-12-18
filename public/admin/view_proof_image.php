
<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../../src/auth.php';

// Only admin can view delivery proof images.
$admin = auth_require_role('admin');

// Validate proof ID.
$proofId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$proofId) {
    stop(400, 'Invalid proof reference.');
}

// Retrieve proof information from database.
$stmt = db()->prepare(
    'SELECT stored_filename, mime_type
     FROM delivery_proofs
     WHERE proof_id = ?
     LIMIT 1'
);

$stmt->execute([$proofId]);
$proof = $stmt->fetch();

if (!$proof) {
    stop(404, 'Delivery proof not found.');
}

// Allow only JPG and PNG images.
$extensions = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png'
];

if (!isset($extensions[$proof['mime_type']])) {
    stop(404, 'Invalid image type.');
}

// Locate image outside public website directory.
$storage = 'C:/xampp/parceltrack-private/delivery-proofs';

$filename = $proof['stored_filename'] . '.' .
    $extensions[$proof['mime_type']];

$path = $storage . '/' . $filename;

// Check whether image exists.
if (!is_file($path)) {
    stop(404, 'Image file not found.');
}

// Send image securely to browser.
header('Content-Type: ' . $proof['mime_type']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
header('Content-Length: ' . (string)filesize($path));

readfile($path);
exit;

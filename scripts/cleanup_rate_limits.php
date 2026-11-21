<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../src/bootstrap.php';
db()->exec("DELETE FROM rate_limits WHERE attempted_at < UTC_TIMESTAMP() - INTERVAL 1 DAY");
echo "Old rate-limit records removed.\n";

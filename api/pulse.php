<?php
define('INDEX_AUTH', '1');
require_once '../../../sysconfig.inc.php';
define('SONIC_PULSE_API', 1);
require_once __DIR__ . '/../parts/_pulse.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
header('X-Content-Type-Options: nosniff');
if (is_file(__DIR__ . '/../parts/_platform.php')) {
    require_once __DIR__ . '/../parts/_platform.php';
    if (function_exists('sonic_api_rate')) sonic_api_rate('pulse', 60, 60);
}
echo json_encode(sonic_pulse_data(), JSON_UNESCAPED_UNICODE);
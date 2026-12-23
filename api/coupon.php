<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json');

$code = trim($_POST['code'] ?? $_GET['code'] ?? '');
$subtotal = (float) ($_POST['subtotal'] ?? $_GET['subtotal'] ?? 0);
$serviceIds = array_filter(array_map('intval', explode(',', (string) ($_POST['service_ids'] ?? $_GET['service_ids'] ?? ''))));
$mobile = trim($_POST['mobile'] ?? $_GET['mobile'] ?? '');

echo json_encode(\App\Services\AppointmentService::validateCoupon($code, $subtotal, $serviceIds, $mobile));

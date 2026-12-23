<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
header('Content-Type: application/json');

$date = trim($_GET['date'] ?? date('Y-m-d'));
echo json_encode(\App\Services\AppointmentService::getAvailableSlots($date));

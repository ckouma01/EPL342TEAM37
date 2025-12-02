<?php
// toggle_availability.php
require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "You are not a driver.";
    exit;
}

$driverId         = $_SESSION['user_id'];
$driverServiceId  = isset($_GET['driver_service_id']) ? (int)$_GET['driver_service_id'] : 0;
$newStatus        = $_GET['new_status'] ?? '';

if ($driverServiceId <= 0 || !in_array($newStatus, ['AVAILABLE', 'UNAVAILABLE'], true)) {
    $msg = "Invalid availability request.";
} else {
    $sql = "{CALL dbo.usp_DriverSetAvailability(?, ?)}";
    $params = [
        [$driverServiceId, SQLSRV_PARAM_IN],
        [$newStatus,       SQLSRV_PARAM_IN],
    ];

    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $err = sqlsrv_errors();
        $msg = "Could not update availability: " . ($err[0]['message'] ?? 'Unknown error');
    } else {
        $msg = "Availability updated to {$newStatus}.";
    }
}

header("Location: driver_availability.php?msg=" . urlencode($msg));
exit;

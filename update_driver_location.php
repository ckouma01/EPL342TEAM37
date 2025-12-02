<?php
// update_driver_location.php
session_start();
require_once __DIR__ . '/include/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = trim($_POST['lat'] ?? '');
    $lon = trim($_POST['lon'] ?? '');

    if ($lat !== '' && $lon !== '') {
        $sql = "{CALL dbo.usp_DriverUpdateLocation(?, ?, ?)}";
        $params = [
            [$userId, SQLSRV_PARAM_IN],
            [$lat, SQLSRV_PARAM_IN],
            [$lon, SQLSRV_PARAM_IN]
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt !== false) {
            sqlsrv_free_stmt($stmt);
        }
    }
}

// Redirect back
header('Location: driver_home.php');
exit;
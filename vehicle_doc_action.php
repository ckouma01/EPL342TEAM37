<?php
// vehicle_doc_action.php
// Handles APPROVE / REJECT of vehicle documents, then redirects back to review_driver.php

require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$operatorId = $_SESSION['user_id'] ?? 0;

// Simple protection: only POST is allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: review_driver.php?info=' . urlencode('Invalid request method.'));
    exit;
}

$vehDocId  = (int)($_POST['vehicle_doc_id'] ?? 0);
$newStatus = $_POST['new_status'] ?? '';
$notes     = trim($_POST['notes'] ?? '');

// Basic validation
if ($vehDocId <= 0 || !in_array($newStatus, ['APPROVED', 'REJECTED'], true)) {
    header('Location: review_driver.php?info=' . urlencode('Invalid vehicle document request.'));
    exit;
}

// Plain UPDATE on VEHICLE_DOC (this will fire trg_VehicleDocs_ActivateVehicle)
$sql = "
    UPDATE dbo.VEHICLE_DOC
    SET verified_status = ?,
        verified_by     = ?,
        verified_on     = SYSDATETIME(),
        notes           = ?
    WHERE vehicle_doc_id = ?
";

$params = [
    [$newStatus,  SQLSRV_PARAM_IN],
    [$operatorId, SQLSRV_PARAM_IN],
    [$notes,      SQLSRV_PARAM_IN],
    [$vehDocId,   SQLSRV_PARAM_IN],
];

$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    $err     = sqlsrv_errors();
    $errText = $err[0]['message'] ?? 'Unknown database error';
    // Redirect back with error info (you’ll see it as a blue message on review_driver)
    header('Location: review_driver.php?info=' . urlencode('Vehicle doc update failed: ' . $errText));
    exit;
}

sqlsrv_free_stmt($stmt);

// Success
header('Location: review_driver.php?info=' . urlencode('Vehicle document updated.'));
exit;

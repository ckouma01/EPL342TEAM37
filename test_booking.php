<?php
require_once __DIR__ . '/include/db.php';

echo "<h2>Direct SQL Server Test</h2>";

$userId = 1;
$serviceTypeId = 1;

$sql = "{CALL dbo.usp_CreateBookingWithLegs(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)}";

$params = [
    [$userId, SQLSRV_PARAM_IN],
    [$serviceTypeId, SQLSRV_PARAM_IN],
    ['Test Start', SQLSRV_PARAM_IN],
    ['35.15', SQLSRV_PARAM_IN],
    ['33.35', SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    [null, SQLSRV_PARAM_IN],
    ['Test End', SQLSRV_PARAM_IN],
    ['35.18', SQLSRV_PARAM_IN],
    ['33.37', SQLSRV_PARAM_IN],
];

echo "<p>Calling stored procedure...</p>";

$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo "<p style='color:red;'><strong>ERROR:</strong></p>";
    echo "<pre>";
    print_r(sqlsrv_errors());
    echo "</pre>";
} else {
    echo "<p style='color:green;'><strong>✅ SUCCESS!</strong> Booking created.</p>";
    sqlsrv_free_stmt($stmt);
    
    // Show what was created
    $result = sqlsrv_query($conn, "SELECT TOP 1 * FROM dbo.BOOKING ORDER BY booking_id DESC");
    if ($result) {
        echo "<h3>Last Booking:</h3><pre>";
        print_r(sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC));
        echo "</pre>";
    }
}
?>
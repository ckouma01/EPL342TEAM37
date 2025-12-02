<?php
// sources/include/db.php

$serverName = "mssql.cs.ucy.ac.cy";   // or your lab server
$connectionInfo = [
    "Database" => "ckouma01",
    "UID"      => "ckouma01",
    "PWD"      => "rz6cZLM4",
    "CharacterSet" => "UTF-8",
    "Encrypt" => true,
    "TrustServerCertificate" => true
];

$conn = sqlsrv_connect($serverName, $connectionInfo);

if ($conn === false) {
    die("Database connection failed: " . print_r(sqlsrv_errors(), true));
}
?>

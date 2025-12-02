<?php
// sources/login.php
session_start();
require_once __DIR__ . '/include/db.php';

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: index.php?error=Missing+credentials");
    exit;
}

/*
   We now authenticate fully via the stored procedure usp_LoginUser.
   SQL Server verifies:
   - username exists
   - password_hash = HASHBYTES('SHA2_256', password_salt + @password)
   - joins USER, USER_ROLE, ROLE and returns all user roles
*/
$sql = "{CALL dbo.usp_LoginUser(?, ?)}";
$params = [$username, $password];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$rows = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = $row;
}

if (count($rows) === 0) {
    // Authentication failed
    header("Location: index.php?error=Invalid+username+or+password");
    exit;
}

// Extract data
$userId   = $rows[0]['user_id'];
$fullName = $rows[0]['full_name'];
$roles    = array_unique(array_column($rows, 'role_name'));

// Save session
$_SESSION['user_id']   = $userId;
$_SESSION['full_name'] = $fullName;
$_SESSION['roles']     = $roles;

// Redirect based on role
if (in_array('ADMIN', $roles, true)) {
    header("Location: admin_home.php");
    exit;
} elseif (in_array('OPERATOR', $roles, true)) {
    header("Location: operator_dashboard.php");
    exit;
} elseif (in_array('DRIVER', $roles, true)) {
    // DRIVER: Capture location first, then go to driver_home.php
    header("Location: capture_location.php");
    exit;
} else {
    // PASSENGER or other roles
    header("Location: passenger_home.php");
    exit;
}
<?php
// driver_services.php
// Driver: request which services they want to offer with which vehicle.
// Creates rows in DRIVER_SERVICE_REG with status = PENDING
// so that operators can approve/reject them.

require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "<p>You are not a driver. Only drivers can manage services.</p>";
    echo "</body></html>";
    exit;
}

$driverId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';
$message  = "";

/* -------------------------------------------------
 * Handle POST: driver requests a new service reg
 * ------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicleId     = (int)($_POST['vehicle_id'] ?? 0);
    $serviceTypeId = (int)($_POST['service_type_id'] ?? 0);

    if ($vehicleId <= 0 || $serviceTypeId <= 0) {
        $message = "Please select both a vehicle and a service type.";
    } else {
        $sql = "{CALL dbo.usp_DriverRequestServiceRegistration(?, ?, ?)}";
        $params = [
            [$driverId,     SQLSRV_PARAM_IN],
            [$vehicleId,    SQLSRV_PARAM_IN],
            [$serviceTypeId,SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $message = "Could not create service registration: " .
                       ($err[0]['message'] ?? 'Unknown error');
        } else {
            sqlsrv_free_stmt($stmt);
            $message = "Service registration request submitted. "
                     . "An operator must approve it before you can set availability.";
        }
    }
}

/* -------------------------------------------------
 * Load driver vehicles
 * ------------------------------------------------- */
$vehicles = [];
$sqlVeh   = "{CALL dbo.usp_GetDriverVehiclesELIGBLEFORSERVICE(?)}";
$paramsVeh= [[$driverId, SQLSRV_PARAM_IN]];

$stmtVeh = sqlsrv_query($conn, $sqlVeh, $paramsVeh);
if ($stmtVeh === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtVeh, SQLSRV_FETCH_ASSOC)) {
    $vehicles[] = $row;
}
sqlsrv_free_stmt($stmtVeh);

/* -------------------------------------------------
 * Load active service types
 * ------------------------------------------------- */
$serviceTypes = [];
$sqlSt = "{CALL dbo.usp_GetServiceTypesActive}";
$stmtSt = sqlsrv_query($conn, $sqlSt);
if ($stmtSt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtSt, SQLSRV_FETCH_ASSOC)) {
    $serviceTypes[] = $row;
}
sqlsrv_free_stmt($stmtSt);

/* -------------------------------------------------
 * Load existing service registrations for this driver
 * ------------------------------------------------- */
$serviceRegs = [];
$sqlRegs   = "{CALL dbo.usp_DriverListServiceRegistrations(?)}";
$paramsRegs= [[$driverId, SQLSRV_PARAM_IN]];

$stmtRegs = sqlsrv_query($conn, $sqlRegs, $paramsRegs);
if ($stmtRegs === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtRegs, SQLSRV_FETCH_ASSOC)) {
    $serviceRegs[] = $row;
}
sqlsrv_free_stmt($stmtRegs);
?>

<h2>My Driver Services</h2>

<p>Logged in as driver: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if ($message !== ""): ?>
    <p style="color: blue;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<h3>Existing Service Registrations</h3>

<?php if (empty($serviceRegs)): ?>
    <p>You have no service registrations yet.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Vehicle</th>
            <th>Service</th>
            <th>Status</th>
            <th>Submitted On</th>
            <th>Decided On</th>
        </tr>
        <?php foreach ($serviceRegs as $r): ?>
            <tr>
                <td><?= (int)$r['driver_service_id'] ?></td>
                <td>
                    <?= htmlspecialchars($r['plate']) ?>
                    (ID <?= (int)$r['vehicle_id'] ?>)
                </td>
                <td><?= htmlspecialchars($r['service_name']) ?></td>
                <td><?= htmlspecialchars($r['status']) ?></td>
                <td>
                    <?php
                    if ($r['submitted_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($r['submitted_on']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($r['decided_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($r['decided_on']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3 style="margin-top:2em;">Request New Service Registration</h3>

<?php if (empty($vehicles)): ?>
    <p>
        You must first register at least one vehicle on the
        <a href="vehicle_register.php">Vehicle Register</a> page.
    </p>
<?php else: ?>
    <form method="post">
        <label>Active and Approved Vehicle:
            <select name="vehicle_id" required>
                <option value="">-- Select vehicle --</option>
                <?php foreach ($vehicles as $v): ?>
                    <option value="<?= (int)$v['vehicle_id'] ?>">
                        <?= htmlspecialchars($v['plate'] . ' (' . $v['make'] . ' ' . $v['model'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <br><br>

        <label>Service type:
            <select name="service_type_id" required>
                <option value="">-- Select service type --</option>
                <?php foreach ($serviceTypes as $st): ?>
                    <option value="<?= (int)$st['service_type_id'] ?>">
                        <?= htmlspecialchars($st['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <br><br>

        <button type="submit">Request service registration</button>
    </form>
<?php endif; ?>

<p style="margin-top:1em;">
    Once an operator approves a registration, it will appear as
    status <strong>APPROVED</strong>, and you will be able to manage its
    availability from the <a href="driver_availability.php">Availability</a> page.
</p>

</body></html>

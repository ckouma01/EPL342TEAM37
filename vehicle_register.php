<?php
// vehicle_register.php
// Drivers can register and view their vehicles (via stored procedures only)

require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "<p>You are not a driver. Only drivers can register vehicles.</p>";
    echo "</body></html>";
    exit;
}

$userId   = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';
$message  = '';

// -------------------------------------------------
// Handle form submission to add a vehicle
// -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate   = trim($_POST['plate'] ?? '');
    $make    = trim($_POST['make'] ?? '');
    $model   = trim($_POST['model'] ?? '');
    $year    = trim($_POST['year'] ?? '');
    $seats   = trim($_POST['seats'] ?? '');
    $volume  = trim($_POST['cargo_volume_l'] ?? '');
    $weight  = trim($_POST['cargo_weight_kg'] ?? '');

    if ($plate === '' || $make === '' || $model === '') {
        $message = 'Plate, make and model are required.';
    } else {
        // Convert numeric fields or set them to NULL
        $yearVal   = ($year  === '') ? null : (int)$year;
        $seatsVal  = ($seats === '') ? null : (int)$seats;
        $volVal    = ($volume === '') ? null : (int)$volume;
        $weightVal = ($weight === '') ? null : (int)$weight;

        $sql = "{CALL dbo.usp_DriverRegisterVehicle(?, ?, ?, ?, ?, ?, ?, ?)}";
        $params = [
            [$userId,    SQLSRV_PARAM_IN],
            [$plate,     SQLSRV_PARAM_IN],
            [$make,      SQLSRV_PARAM_IN],
            [$model,     SQLSRV_PARAM_IN],
            [$yearVal,   SQLSRV_PARAM_IN],
            [$seatsVal,  SQLSRV_PARAM_IN],
            [$volVal,    SQLSRV_PARAM_IN],
            [$weightVal, SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $message = 'Could not register vehicle: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            $message = 'Vehicle registered successfully.';
            sqlsrv_free_stmt($stmt);
        }
    }
}

// -------------------------------------------------
// Load all vehicles for this driver via SP
// -------------------------------------------------
$vehicles = [];

$sqlList    = "{CALL dbo.usp_GetDriverVehicles(?)}";
$listParams = [[$userId, SQLSRV_PARAM_IN]];
$listStmt   = sqlsrv_query($conn, $sqlList, $listParams);
if ($listStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($listStmt, SQLSRV_FETCH_ASSOC)) {
    $vehicles[] = $row;
}
sqlsrv_free_stmt($listStmt);

// -------------------------------------------------
// Load vehicle standards (vehicle types) defined by operator
// -------------------------------------------------
$vehicleTypes = [];
$vtStmt = sqlsrv_query($conn, "{CALL dbo.usp_VehicleType_List}");
if ($vtStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($vtStmt, SQLSRV_FETCH_ASSOC)) {
    $vehicleTypes[] = $row;
}
sqlsrv_free_stmt($vtStmt);
?>

<h2>Vehicle Register</h2>

<p>Logged in as driver: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if ($message !== ''): ?>
    <p style="color: blue;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<?php if (!empty($vehicleTypes)): ?>
    <h3>OSRH Vehicle Standards (Defined by Operators)</h3>
    <p>
        Before registering a vehicle, please check which vehicle types / standards
        are currently accepted in OSRH.
    </p>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Description</th>
        </tr>
        <?php foreach ($vehicleTypes as $vt): ?>
            <tr>
                <td><?= (int)$vt['vehicle_type_id'] ?></td>
                <td><?= htmlspecialchars($vt['name']) ?></td>
                <td><?= htmlspecialchars($vt['description'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p><em>No vehicle standards have been defined yet by the operators.</em></p>
<?php endif; ?>

<h3>Register a New Vehicle</h3>

<form method="post">
    <label>Plate (unique):
        <input type="text" name="plate" required>
    </label><br><br>

    <label>Make:
        <input type="text" name="make" required>
    </label><br><br>

    <label>Model:
        <input type="text" name="model" required>
    </label><br><br>

    <label>Year:
        <input type="number" name="year" min="1900" max="2100">
    </label><br><br>

    <label>Seats:
        <input type="number" name="seats" min="1" max="9">
    </label><br><br>

    <label>Cargo volume (litres, optional):
        <input type="number" name="cargo_volume_l" min="0">
    </label><br><br>

    <label>Cargo weight (kg, optional):
        <input type="number" name="cargo_weight_kg" min="0">
    </label><br><br>

    <button type="submit">Save Vehicle</button>
</form>

<h3>Your Vehicles</h3>

<p>
    A vehicle will show as <strong>Active = YES</strong> only after all its
    required documents have been approved by an operator.  You should provide all vehicle documents at the bottom of the <a href="driver_documents.php">Documents</a> page.

</p>


<?php if (empty($vehicles)): ?>
    <p>You have not registered any vehicles yet.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Plate</th>
            <th>Make</th>
            <th>Model</th>
            <th>Year</th>
            <th>Seats</th>
            <th>Cargo Vol (L)</th>
            <th>Cargo Wt (kg)</th>
            <th>Active</th>
        </tr>
        <?php foreach ($vehicles as $v): ?>
            <tr>
                <td><?= htmlspecialchars($v['vehicle_id']) ?></td>
                <td><?= htmlspecialchars($v['plate']) ?></td>
                <td><?= htmlspecialchars($v['make']) ?></td>
                <td><?= htmlspecialchars($v['model']) ?></td>
                <td><?= htmlspecialchars($v['year']) ?></td>
                <td><?= htmlspecialchars($v['seats']) ?></td>
                <td><?= $v['cargo_volume_l'] !== null ? htmlspecialchars($v['cargo_volume_l']) : '-' ?></td>
                <td><?= $v['cargo_weight_kg'] !== null ? htmlspecialchars($v['cargo_weight_kg']) : '-' ?></td>
                <td><?= $v['active'] ? 'YES' : 'NO' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body></html>

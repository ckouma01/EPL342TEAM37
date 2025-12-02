<?php
// vehicle_standards.php - Operator manages VEHICLE_TYPE (vehicle standards)
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$message = '';
$info    = $_GET['info'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $message = 'Vehicle type name is required.';
    } else {
        $sql = "{CALL dbo.usp_VehicleType_Create(?, ?)}";
        $params = [
            [$name,        SQLSRV_PARAM_IN],
            [$description, SQLSRV_PARAM_IN],
        ];
        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $message = 'Could not create vehicle type: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            $message = 'Vehicle type created.';
            sqlsrv_free_stmt($stmt);
        }
    }
}

/* Load all vehicle types */
$vehicleTypes = [];
$stmt = sqlsrv_query($conn, "{CALL dbo.usp_VehicleType_List}");
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $vehicleTypes[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>Manage Vehicle Standards (Vehicle Types)</h2>

<?php if ($info !== ''): ?>
    <p style="color:blue"><?= htmlspecialchars($info) ?></p>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <p style="color:blue"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<h3>Existing Vehicle Types</h3>
<?php if (empty($vehicleTypes)): ?>
    <p>No vehicle types defined.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Description / Criteria</th>
        </tr>
        <?php foreach ($vehicleTypes as $vt): ?>
            <tr>
                <td><?= (int)$vt['vehicle_type_id'] ?></td>
                <td><?= htmlspecialchars($vt['name']) ?></td>
                <td><?= nl2br(htmlspecialchars($vt['description'] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3>Create New Vehicle Type (Standard)</h3>

<p>
    Use this form to define the <strong>criteria</strong> for a vehicle standard
    (e.g. "4 doors, at least 4 seats, max age 10 years, valid insurance and MOT").
    Drivers will later register vehicles and operators will verify that they
    satisfy the selected standard.
</p>

<form method="post">
    <label>Name:
        <input type="text" name="name" required>
    </label>
    <br><br>

    <label>Description / Criteria:<br>
        <textarea name="description" cols="60" rows="4"
                  placeholder="Example: 4-door passenger car, ≥4 seats, max vehicle age 10 years, valid insurance & MOT."></textarea>
    </label>
    <br><br>

    <button type="submit">Add</button>
</form>

</body></html>

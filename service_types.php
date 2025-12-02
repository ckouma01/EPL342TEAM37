<?php
// service_types.php - Operator manages SERVICE_TYPE
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$message = '';

/* -------------------------------------------------
 * Handle POST actions (create / toggle)
 * ------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;

        if ($code === '' || $name === '') {
            $message = 'Code and name are required.';
        } else {
            $sql = "{CALL dbo.usp_ServiceType_Create(?, ?, ?, ?)}";
            $params = [
                [$code,  SQLSRV_PARAM_IN],
                [$name,  SQLSRV_PARAM_IN],
                [$desc,  SQLSRV_PARAM_IN],
                [$active,SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err = sqlsrv_errors();
                $message = 'Could not create service type: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $message = 'Service type created successfully.';
            }
        }

    } elseif ($action === 'toggle') {
        $id     = (int)($_POST['service_type_id'] ?? 0);
        $active = (int)($_POST['new_active'] ?? 0);

        if ($id > 0) {
            $sql = "{CALL dbo.usp_ServiceType_SetActive(?, ?)}";
            $params = [
                [$id,     SQLSRV_PARAM_IN],
                [$active, SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err = sqlsrv_errors();
                $message = 'Could not update status: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $message = 'Status updated.';
            }
        }
    }
}

/* -------------------------------------------------
 * Load all service types
 * ------------------------------------------------- */
$serviceTypes = [];
$stmt = sqlsrv_query($conn, "{CALL dbo.usp_ServiceType_List}");
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $serviceTypes[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>Manage Service Types</h2>

<?php if ($message !== ''): ?>
    <p style="color:blue"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<h3>Existing Service Types</h3>

<?php if (empty($serviceTypes)): ?>
    <p>No service types defined.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Code</th>
            <th>Name</th>
            <th>Description</th>
            <th>Active</th>
            <th>Action</th>
        </tr>
        <?php foreach ($serviceTypes as $st): ?>
            <tr>
                <td><?= (int)$st['service_type_id'] ?></td>
                <td><?= htmlspecialchars($st['code']) ?></td>
                <td><?= htmlspecialchars($st['name']) ?></td>
                <td><?= htmlspecialchars($st['description']) ?></td>
                <td><?= $st['active'] ? 'YES' : 'NO' ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="service_type_id" value="<?= (int)$st['service_type_id'] ?>">
                        <?php if ($st['active']): ?>
                            <input type="hidden" name="new_active" value="0">
                            <button type="submit">Deactivate</button>
                        <?php else: ?>
                            <input type="hidden" name="new_active" value="1">
                            <button type="submit">Activate</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3>Create New Service Type</h3>

<form method="post">
    <input type="hidden" name="action" value="create">
    <label>Code:
        <input type="text" name="code" required>
    </label><br><br>

    <label>Name:
        <input type="text" name="name" required>
    </label><br><br>

    <label>Description:<br>
        <textarea name="description" cols="50" rows="3"></textarea>
    </label><br><br>

    <label>
        <input type="checkbox" name="active" checked> Active
    </label><br><br>

    <button type="submit">Create Service Type</button>
</form>

</body></html>

<?php
// review_driver.php - Operator approves / rejects drivers & documents
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$operatorId = $_SESSION['user_id'];
$message    = '';
$infoTop    = $_GET['info'] ?? '';

/* -------------------------------------------------
 * Process POST actions: approve / reject
 *  (driver service registrations + driver docs)
 *  Vehicle documents are now handled by vehicle_doc_action.php
 * ------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Driver service registration status ---
    if ($action === 'reg_status') {
        $dsrId     = (int)($_POST['driver_service_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';

        if ($dsrId > 0 && in_array($newStatus, ['APPROVED', 'REJECTED'], true)) {
            $sql = "{CALL dbo.usp_OperatorUpdateDriverRegStatus(?, ?, ?)}";
            $params = [
                [$dsrId,      SQLSRV_PARAM_IN],
                [$operatorId, SQLSRV_PARAM_IN],
                [$newStatus,  SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err     = sqlsrv_errors();
                $message = 'Could not update driver registration: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $message = 'Driver registration updated.';
                sqlsrv_free_stmt($stmt);
            }
        }

    // --- Driver personal document status ---
    } elseif ($action === 'doc_status') {
        $docId     = (int)($_POST['driver_doc_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        $notes     = trim($_POST['notes'] ?? '');

        if ($docId > 0 && in_array($newStatus, ['APPROVED', 'REJECTED'], true)) {
            $sql = "{CALL dbo.usp_OperatorUpdateDriverDocStatus(?, ?, ?, ?)}";
            $params = [
                [$docId,      SQLSRV_PARAM_IN],
                [$operatorId, SQLSRV_PARAM_IN],
                [$newStatus,  SQLSRV_PARAM_IN],
                [$notes,      SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err     = sqlsrv_errors();
                $message = 'Could not update driver document: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $message = 'Driver document updated.';
                sqlsrv_free_stmt($stmt);
            }
        }
    }
}

/* -------------------------------------------------
 * Reload pending registrations & documents
 * ------------------------------------------------- */
$pendingRegs    = [];
$pendingDocs    = [];
$pendingVehDocs = [];

// --- Pending driver service registrations ---
$stmt = sqlsrv_query($conn, "{CALL dbo.usp_OperatorPendingDriverRegs}");
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $pendingRegs[] = $row;
}
sqlsrv_free_stmt($stmt);

// --- Pending driver personal documents ---
$stmt = sqlsrv_query($conn, "{CALL dbo.usp_OperatorPendingDriverDocs}");
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $pendingDocs[] = $row;
}
sqlsrv_free_stmt($stmt);

// --- Pending vehicle documents ---
$stmtVD = sqlsrv_query($conn, "{CALL dbo.usp_OperatorPendingVehicleDocs}");
if ($stmtVD === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtVD, SQLSRV_FETCH_ASSOC)) {
    $pendingVehDocs[] = $row;
}
sqlsrv_free_stmt($stmtVD);
?>

<h2>Review Drivers &amp; Documents</h2>

<?php if ($infoTop !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoTop) ?></p>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<!-- ============================= -->
<!--   PENDING DRIVER REGISTRATIONS -->
<!-- ============================= -->
<h3>Pending Driver Service Registrations</h3>

<?php if (empty($pendingRegs)): ?>
    <p>No pending driver service registrations.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Driver</th>
            <th>Service</th>
            <th>Plate</th>
            <th>Status</th>
            <th>Submitted</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($pendingRegs as $row): ?>
            <tr>
                <td><?= (int)$row['driver_service_id'] ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['service_type']) ?></td>
                <td><?= htmlspecialchars($row['plate']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td>
                    <?php if ($row['submitted_on'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($row['submitted_on']->format('Y-m-d H:i')) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="action" value="reg_status">
                        <input type="hidden" name="driver_service_id" value="<?= (int)$row['driver_service_id'] ?>">
                        <input type="hidden" name="new_status" value="APPROVED">
                        <button type="submit">Approve</button>
                    </form>

                    <form method="post" style="display:inline">
                        <input type="hidden" name="action" value="reg_status">
                        <input type="hidden" name="driver_service_id" value="<?= (int)$row['driver_service_id'] ?>">
                        <input type="hidden" name="new_status" value="REJECTED">
                        <button type="submit">Reject</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>


<!-- ============================= -->
<!--        PENDING DRIVER DOCS    -->
<!-- ============================= -->
<h3>Pending Driver Documents</h3>

<?php if (empty($pendingDocs)): ?>
    <p>No pending driver documents.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Doc ID</th>
            <th>Driver</th>
            <th>Doc Type</th>
            <th>Doc Number</th>
            <th>Issued On</th>
            <th>Expires On</th>
            <th>File URL</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($pendingDocs as $row): ?>
            <tr>
                <td><?= (int)$row['driver_doc_id'] ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['doc_type']) ?></td>
                <td><?= htmlspecialchars($row['doc_number']) ?></td>

                <td>
                    <?php if ($row['issued_on'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($row['issued_on']->format('Y-m-d')) ?>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if ($row['expires_on'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($row['expires_on']->format('Y-m-d')) ?>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if (!empty($row['file_url'])): ?>
                        <a href="<?= htmlspecialchars($row['file_url']) ?>" target="_blank">
                            <?= htmlspecialchars($row['file_url']) ?>
                        </a>
                    <?php else: ?>
                        (no file)
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($row['verified_status']) ?></td>

                <td>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="action" value="doc_status">
                        <input type="hidden" name="driver_doc_id" value="<?= (int)$row['driver_doc_id'] ?>">
                        <input type="hidden" name="new_status" value="APPROVED">
                        <input type="hidden" name="notes" value="">
                        <button type="submit" class="btn-base btn-success">Approve</button>
                    </form>

                    <form method="post" style="display:inline; margin-left: 4px;">
                        <input type="hidden" name="action" value="doc_status">
                        <input type="hidden" name="driver_doc_id" value="<?= (int)$row['driver_doc_id'] ?>">
                        <input type="hidden" name="new_status" value="REJECTED">
                        <input type="hidden" name="notes" value="Rejected by operator">
                        <button type="submit" class="btn-base btn-danger">Reject</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">🚗 Pending Vehicle Documents</h3>

    <?php if (empty($pendingVehDocs)): ?>
        <p class="text-gray-500 text-center py-8">No pending vehicle documents.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>Doc ID</th>
            <th>Driver</th>
            <th>Plate</th>
            <th>Doc Type</th>
            <th>Doc Number</th>
            <th>Issued On</th>
            <th>Expires On</th>
            <th>File URL</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($pendingVehDocs as $row): ?>
            <tr>
                <td><?= (int)$row['vehicle_doc_id'] ?></td>
                <td><?= htmlspecialchars($row['driver_name']) ?></td>
                <td><?= htmlspecialchars($row['plate']) ?></td>
                <td><?= htmlspecialchars($row['doc_type']) ?></td>
                <td><?= htmlspecialchars($row['doc_number']) ?></td>

                <td>
                    <?php if ($row['issued_on'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($row['issued_on']->format('Y-m-d')) ?>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if ($row['expires_on'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($row['expires_on']->format('Y-m-d')) ?>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if (!empty($row['file_url'])): ?>
                        <a href="<?= htmlspecialchars($row['file_url']) ?>" target="_blank">
                            <?= htmlspecialchars($row['file_url']) ?>
                        </a>
                    <?php else: ?>
                        (no file)
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($row['verified_status']) ?></td>

                <td>
                    <!-- Vehicle docs now post to vehicle_doc_action.php -->
                    <form method="post" action="vehicle_doc_action.php" style="display:inline;">
                        <input type="hidden" name="vehicle_doc_id" value="<?= (int)$row['vehicle_doc_id'] ?>">
                        <input type="hidden" name="new_status" value="APPROVED">
                        <input type="hidden" name="notes" value="">
                        <button type="submit" class="btn-base btn-success">Approve</button>
                    </form>

                    <form method="post" action="vehicle_doc_action.php" style="display:inline; margin-left: 4px;">
                        <input type="hidden" name="vehicle_doc_id" value="<?= (int)$row['vehicle_doc_id'] ?>">
                        <input type="hidden" name="new_status" value="REJECTED">
                        <input type="hidden" name="notes" value="Rejected by operator">
                        <button type="submit" class="btn-base btn-danger">Reject</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</div>

</body>
</html>

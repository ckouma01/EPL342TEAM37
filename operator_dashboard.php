<?php
// operator_dashboard.php

// TEMP: turn on error display for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/include/header.php';   // session, $conn, nav
require_role('OPERATOR');                      // only operators allowed

echo "<!-- DEBUG: entered operator_dashboard.php after require_role -->\n";

$pendingRegs = [];
$pendingDocs = [];
$pendingRTBF = [];  // NEW: GDPR requests

/* -------------------------------------------------
 * Load pending driver service registrations
 * via stored procedure usp_OperatorPendingDriverRegs
 * ------------------------------------------------- */
$sql1 = "{CALL dbo.usp_OperatorPendingDriverRegs}";
$stmt = sqlsrv_query($conn, $sql1);
if ($stmt === false) {
    echo "<pre>SQL error in usp_OperatorPendingDriverRegs:\n";
    print_r(sqlsrv_errors());
    echo "</pre>";
    // stop so we can see the error
    exit;
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $pendingRegs[] = $row;
}
sqlsrv_free_stmt($stmt);

/* -------------------------------------------------
 * Load pending driver documents
 * via stored procedure usp_OperatorPendingDriverDocs
 * ------------------------------------------------- */
$sql2 = "{CALL dbo.usp_OperatorPendingDriverDocs}";
$stmt = sqlsrv_query($conn, $sql2);
if ($stmt === false) {
    echo "<pre>SQL error in usp_OperatorPendingDriverDocs:\n";
    print_r(sqlsrv_errors());
    echo "</pre>";
    exit;
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $pendingDocs[] = $row;
}
sqlsrv_free_stmt($stmt);

/* -------------------------------------------------
 * NEW: Load pending GDPR/RTBF requests
 * ------------------------------------------------- */
$sqlRTBF = "
SELECT 
    r.rtbf_id,
    r.user_id,
    u.full_name,
    u.email,
    r.submitted_at,
    r.status
FROM dbo.RTBF_REQUEST r
JOIN dbo.[USER] u ON u.user_id = r.user_id
WHERE r.status IN ('PENDING', 'REVIEWED', 'PRE_APPROVED', 'APPROVED')
ORDER BY r.submitted_at DESC";

$stmtRTBF = sqlsrv_query($conn, $sqlRTBF);
if ($stmtRTBF === false) {
    // Don't crash if RTBF table doesn't exist yet - just skip this section
    echo "<!-- RTBF table not found or error loading RTBF requests -->\n";
} else {
    while ($row = sqlsrv_fetch_array($stmtRTBF, SQLSRV_FETCH_ASSOC)) {
        $pendingRTBF[] = $row;
    }
    sqlsrv_free_stmt($stmtRTBF);
}
?>

<h2>Operator Dashboard</h2>

<p>
    Here the operator can see pending driver registrations, documents, and GDPR deletion requests.
</p>

<!-- ====================================================
     NEW SECTION: GDPR/RTBF Requests
     ==================================================== -->
<?php if (!empty($pendingRTBF)): ?>
<h3 style="color:#dc3545;">🔒 Pending GDPR Deletion Requests</h3>
<p style="color:#dc3545; font-weight:bold;">
    ⚠️ <?= count($pendingRTBF) ?> GDPR deletion request(s) require your attention!
</p>
<table border="1" cellpadding="5" style="border-collapse:collapse; margin-bottom:20px;">
    <tr style="background:#343a40; color:white;">
        <th>Request ID</th>
        <th>User</th>
        <th>Email</th>
        <th>Submitted</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($pendingRTBF as $row): ?>
        <tr style="background:<?= 
            $row['status'] === 'PENDING' ? '#fff3cd' : 
            ($row['status'] === 'APPROVED' ? '#d4edda' : '#ffffff') ?>">
            <td><?= $row['rtbf_id'] ?></td>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['submitted_at']->format('Y-m-d H:i') ?></td>
            <td><strong><?= $row['status'] ?></strong></td>
            <td>
                <?php if ($row['status'] === 'PENDING'): ?>
                    <a href="operator_review_rtbf.php?id=<?= $row['rtbf_id'] ?>" style="color:#007bff;">Review</a>
                <?php elseif ($row['status'] === 'REVIEWED'): ?>
                    <a href="operator_preapprove_rtbf.php?id=<?= $row['rtbf_id'] ?>" style="color:#ffc107;">Pre-Approve</a>
                <?php elseif ($row['status'] === 'PRE_APPROVED'): ?>
                    <a href="operator_approve_rtbf.php?id=<?= $row['rtbf_id'] ?>" style="color:#28a745;">Final Approve</a>
                <?php elseif ($row['status'] === 'APPROVED'): ?>
                    <a href="operator_execute_rtbf.php?id=<?= $row['rtbf_id'] ?>" style="color:#dc3545; font-weight:bold;">Execute</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p><a href="operator_rtbf_requests.php" style="font-weight:bold; color:#dc3545;">View All GDPR Requests →</a></p>
<hr>
<?php endif; ?>
<!-- ==================================================== -->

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
        </tr>
        <?php foreach ($pendingRegs as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['driver_service_id']) ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['service_type']) ?></td>
                <td><?= htmlspecialchars($row['plate']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td>
                    <?php
                    if ($row['submitted_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($row['submitted_on']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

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
            <th>Status</th>
        </tr>
        <?php foreach ($pendingDocs as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['driver_doc_id']) ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td><?= htmlspecialchars($row['doc_type']) ?></td>
                <td><?= htmlspecialchars($row['doc_number']) ?></td>
                <td>
                    <?php
                    if ($row['issued_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($row['issued_on']->format('Y-m-d'));
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($row['expires_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($row['expires_on']->format('Y-m-d'));
                    }
                    ?>
                </td>
                <td><?= htmlspecialchars($row['verified_status']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h3>Pending Vehicle Documents</h3>
<?php
$pendingVehDocs = [];
$stmtVD = sqlsrv_query($conn, "{CALL dbo.usp_OperatorPendingVehicleDocs}");
if ($stmtVD === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtVD, SQLSRV_FETCH_ASSOC)) {
    $pendingVehDocs[] = $row;
}
sqlsrv_free_stmt($stmtVD);
?>

<?php if (empty($pendingVehDocs)): ?>
    <p>No pending vehicle documents.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Doc ID</th>
            <th>Driver</th>
            <th>Plate</th>
            <th>Doc Type</th>
            <th>Doc Number</th>
            <th>Issued On</th>
            <th>Expires On</th>
            <th>Status</th>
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
                <td><?= htmlspecialchars($row['verified_status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </table>
        <div class="mt-4">
            <a href="review_driver.php" class="btn-base btn-primary">Review driver & vehicle documents</a>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3 class="heading-3 mb-4">⚡ Quick Actions</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <a href="service_types.php" class="btn-base btn-outline">🚕 Manage Service Types</a>
        <a href="vehicle_standards.php" class="btn-base btn-outline">🚗 Vehicle Standards</a>
        <a href="review_driver.php" class="btn-base btn-outline">👨‍✈️ Review Drivers</a>
        <?php if (!empty($pendingRTBF)): ?>
            <a href="operator_rtbf_requests.php" class="btn-base bg-red-50 text-red-600 hover:bg-red-100">🔒 GDPR Requests</a>
        <?php endif; ?>
    </div>
</div>

</div>

</body></html>
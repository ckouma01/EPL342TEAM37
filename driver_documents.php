<?php
// driver_documents.php
// Driver: manage personal documents (ID, license, MOT, etc.)
// AND upload documents for their vehicles (registration, MOT, classification).

require_once __DIR__ . '/include/header.php';
require_login();

$driverId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';
$message  = '';
$success  = false;

// List of required driver document types (key => label)
$requiredDocs = [
    'id_passport'      => 'ID / Passport',
    'residence_permit' => 'Residence Permit (for non-permanent residents) (Not required for permanent Cyprus residents)',
    'driving_license'  => 'Driving License',
    'vehicle_reg'      => 'Vehicle Registration (for each participating vehicle)',
    'mot'              => 'MOT Certificate',
    'criminal_record'  => 'Clean Criminal Record (not older than 1 month)',
    'medical'          => 'Medical Certificate',
    'psychological'    => 'Psychological Certificate',
];

// -------------------------------------------------
// Handle POST submissions
// -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'driver_docs_all';

    /* -------------------------------------------
     * 1) DRIVER PERSONAL DOCUMENTS (all at once)
     * ------------------------------------------- */
    if ($action === 'driver_docs_all') {

        $docsToInsert     = [];
        $validationError  = '';

        foreach ($requiredDocs as $key => $label) {
            $docType   = $label; // store human-readable label as doc_type
            $number    = trim($_POST["doc_number_$key"]  ?? '');
            $issuedOn  = $_POST["issued_on_$key"]        ?? '';
            $expiresOn = $_POST["expires_on_$key"]       ?? '';
            $fileUrl   = trim($_POST["file_url_$key"]    ?? '');

            // Residence Permit is optional for Cyprus residents, but
            // here we don't know the address – DB / trigger will enforce.
            // We still allow it to be empty; skip inserting if *all* fields are empty.
            if ($key === 'residence_permit' &&
                $number === '' && $issuedOn === '' && $fileUrl === '' && $expiresOn === '') {
                // user chose not to submit Residence Permit
                continue;
            }

            // For all non-empty docs (and for mandatory ones), check required fields:
            if ($number === '' || $issuedOn === '' || $fileUrl === '') {
                $validationError = "Please fill all required fields for document: $label.";
                break;
            }

            if ($expiresOn === '') {
                $expiresOn = null;
            }

            $docsToInsert[] = [
                'doc_type'   => $docType,
                'doc_number' => $number,
                'issued_on'  => $issuedOn,
                'expires_on' => $expiresOn,
                'file_url'   => $fileUrl,
            ];
        }

        if ($validationError !== '') {
            $message = $validationError;
        } else {
            // All fields are present -> all-or-nothing DB insert in a transaction
            if (!sqlsrv_begin_transaction($conn)) {
                $err = sqlsrv_errors();
                $message = 'Could not start transaction: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $allOk = true;

                foreach ($docsToInsert as $d) {
                    $sql = "{CALL dbo.usp_DriverAddDocument(?, ?, ?, ?, ?, ?)}";
                    $params = [
                        [$driverId,             SQLSRV_PARAM_IN],
                        [$d['doc_type'],        SQLSRV_PARAM_IN],
                        [$d['doc_number'],      SQLSRV_PARAM_IN],
                        [$d['issued_on'],       SQLSRV_PARAM_IN],
                        [$d['expires_on'],      SQLSRV_PARAM_IN],
                        [$d['file_url'],        SQLSRV_PARAM_IN],
                    ];

                    $stmt = sqlsrv_query($conn, $sql, $params);
                    if ($stmt === false) {
                        $allOk = false;
                        $err = sqlsrv_errors();
                        $message = 'Could not save documents: ' . ($err[0]['message'] ?? 'Unknown error');
                        break;
                    }
                    sqlsrv_free_stmt($stmt);
                }

                if ($allOk) {
                    sqlsrv_commit($conn);
                    $success = true;
                    $message = 'All driver documents have been saved and are now pending verification by an operator.';
                } else {
                    sqlsrv_rollback($conn);
                }
            }
        }
    }

    /* -------------------------------------------
     * 2) VEHICLE DOCUMENTS (one at a time)
     * ------------------------------------------- */
    elseif ($action === 'veh_doc_single') {

        $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
        $docType   = trim($_POST['veh_doc_type'] ?? '');
        $docNumber = trim($_POST['veh_doc_number'] ?? '');
        $issuedOn  = $_POST['veh_issued_on'] ?? '';
        $expiresOn = $_POST['veh_expires_on'] ?? '';
        $fileUrl   = trim($_POST['veh_file_url'] ?? '');

        if ($vehicleId <= 0 || $docType === '' || $docNumber === '' || $issuedOn === '' || $fileUrl === '') {
            $message = 'Please select a vehicle and fill all required fields for the vehicle document.';
        } else {
            if ($expiresOn === '') {
                $expiresOn = null;
            }

            $sql = "{CALL dbo.usp_VehicleAddDocument(?, ?, ?, ?, ?, ?, ?)}";
            $params = [
                [$driverId,  SQLSRV_PARAM_IN],
                [$vehicleId, SQLSRV_PARAM_IN],
                [$docType,   SQLSRV_PARAM_IN],
                [$docNumber, SQLSRV_PARAM_IN],
                [$issuedOn,  SQLSRV_PARAM_IN],
                [$expiresOn, SQLSRV_PARAM_IN],
                [$fileUrl,   SQLSRV_PARAM_IN],
            ];

            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err = sqlsrv_errors();
                $message = 'Could not upload vehicle document: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                sqlsrv_free_stmt($stmt);
                $success = true;
                $message = 'Vehicle document uploaded successfully and is now pending operator review.';
            }
        }
    }
}

// -------------------------------------------------
// Load existing driver docs via stored procedure
// -------------------------------------------------
$docs = [];
$sqlList = "{CALL dbo.usp_DriverListDocuments(?)}";
$paramsList = [[$driverId, SQLSRV_PARAM_IN]];

$stmtList = sqlsrv_query($conn, $sqlList, $paramsList);
if ($stmtList === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtList, SQLSRV_FETCH_ASSOC)) {
    $docs[] = $row;
}
sqlsrv_free_stmt($stmtList);

// -------------------------------------------------
// Load INACTIVE vehicles for this driver (active = 0)
// -------------------------------------------------
$inactiveVehicles = [];
$sqlVeh = "
    SELECT vehicle_id, plate, make, model, year
    FROM dbo.VEHICLE
    WHERE owner_user_id = ? AND active = 0
    ORDER BY plate
";
$stmtVeh = sqlsrv_query($conn, $sqlVeh, [$driverId]);
if ($stmtVeh === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtVeh, SQLSRV_FETCH_ASSOC)) {
    $inactiveVehicles[] = $row;
}
sqlsrv_free_stmt($stmtVeh);
?>

<h2>My Driver Documents</h2>

<p>Logged in as: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if ($message !== ''): ?>
    <p style="color:<?= $success ? 'green' : 'red' ?>;">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<!-- ====================================== -->
<!-- EXISTING DRIVER PERSONAL DOCUMENTS    -->
<!-- ====================================== -->
<h3>Existing Documents</h3>

<?php if (empty($docs)): ?>
    <p>No documents on file yet.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Number</th>
            <th>Issued On</th>
            <th>Expires On</th>
            <th>File</th>
            <th>Status</th>
            <th>Verified On</th>
            <th>Notes</th>
        </tr>
        <?php foreach ($docs as $d): ?>
            <tr>
                <td><?= htmlspecialchars($d['driver_doc_id']) ?></td>
                <td><?= htmlspecialchars($d['doc_type']) ?></td>
                <td><?= htmlspecialchars($d['doc_number']) ?></td>
                <td>
                    <?php
                    if ($d['issued_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($d['issued_on']->format('Y-m-d'));
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($d['expires_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($d['expires_on']->format('Y-m-d'));
                    }
                    ?>
                </td>
                <td><?= htmlspecialchars($d['file_url']) ?></td>
                <td><?= htmlspecialchars($d['verified_status']) ?></td>
                <td>
                    <?php
                    if ($d['verified_on'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($d['verified_on']->format('Y-m-d'));
                    }
                    ?>
                </td>
                <td><?= htmlspecialchars($d['notes'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- ====================================== -->
<!-- SUBMIT DRIVER PERSONAL DOCUMENTS      -->
<!-- ====================================== -->

<h3>Submit Required Documents (All at once)</h3>

<p>
    OSRH requires all of the following documents.
    <strong>Residence Permit</strong> is required only for 
    <em>non-permanent residents</em> (drivers whose EU residence is <strong>not in Cyprus</strong>).
    For this project we just store a <strong>file URL or name</strong>; in a real system this would be a file upload.
</p>

<form method="post">
    <input type="hidden" name="action" value="driver_docs_all">
    <?php foreach ($requiredDocs as $key => $label): ?>
        <fieldset style="margin-bottom:1em;">
            <legend><?= htmlspecialchars($label) ?></legend>

            <label>Document number:
                <input type="text" name="doc_number_<?= $key ?>">
            </label><br><br>

            <label>Issued on:
                <input type="date" name="issued_on_<?= $key ?>">
            </label><br><br>

            <label>Expires on (optional):
                <input type="date" name="expires_on_<?= $key ?>">
            </label><br><br>

            <label>File URL / path:
                <input type="text" name="file_url_<?= $key ?>" size="50">
            </label><br>
        </fieldset>
    <?php endforeach; ?>

    <p><strong>Note:</strong> All driver documents are submitted together. If any required field
       is missing (for the docs you filled in), nothing will be saved.</p>

    <button type="submit">Submit All Driver Documents</button>
</form>

<!-- ====================================== -->
<!-- VEHICLE DOCUMENTS FOR INACTIVE CARS   -->
<!-- ====================================== -->

<h2 style="margin-top:2em;">My Vehicle Documents</h2>

<?php if (empty($inactiveVehicles)): ?>
    <p>You currently have no inactive vehicles that require document uploads.</p>
<?php else: ?>
    <p>
        A vehicle becomes <strong>active</strong> and usable in OSRH only when all of its
        required documents (<em>Vehicle Registration, MOT Certificate, Vehicle Classification Certificate</em>)
        are <strong>approved</strong> by an operator and none are rejected.
    </p>

    <h3>Submit / Add Vehicle Document</h3>

    <form method="post">
        <input type="hidden" name="action" value="veh_doc_single">

        <label>Vehicle:
            <select name="vehicle_id" required>
                <option value="">-- Select vehicle --</option>
                <?php foreach ($inactiveVehicles as $v): ?>
                    <option value="<?= (int)$v['vehicle_id'] ?>">
                        <?= htmlspecialchars($v['plate']) ?>
                        (<?= htmlspecialchars($v['make'] . ' ' . $v['model']) ?>,
                         <?= htmlspecialchars($v['year']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label><br><br>

        <label>Document type:
            <select name="veh_doc_type" required>
                <option value="">-- Select --</option>
                <option value="Vehicle Registration">Vehicle Registration</option>
                <option value="MOT Certificate">MOT Certificate</option>
                <option value="Vehicle Classification Certificate">Vehicle Classification Certificate</option>
            </select>
        </label><br><br>

        <label>Document number:
            <input type="text" name="veh_doc_number" required>
        </label><br><br>

        <label>Issued on:
            <input type="date" name="veh_issued_on" required>
        </label><br><br>

        <label>Expires on (optional):
            <input type="date" name="veh_expires_on">
        </label><br><br>

        <label>File URL / path:
            <input type="text" name="veh_file_url" size="50" required>
        </label><br><br>

        <button type="submit">Upload Vehicle Document</button>
    </form>

    <p style="margin-top:1em;">
        After an operator approves all required documents for a vehicle,
        it will automatically become <strong>active</strong> and available
        for use in services.
    </p>
<?php endif; ?>

</body></html>

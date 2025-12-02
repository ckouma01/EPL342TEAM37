<?php
// driver_register.php
// Driver application / profile creation for logged-in users
// Option B: operator approval required AFTER documents are uploaded & checked.

require_once __DIR__ . '/include/header.php';
require_login();   // any logged-in user can apply to become driver

$userId   = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';
$message  = '';
$success  = false;

// Optional info passed from other pages
$infoTop = $_GET['info'] ?? '';

// -----------------------------------------------------
// Check if a driver profile already exists
// -----------------------------------------------------
$hasProfile = false;
$address    = '';
$birthDate  = null;

$sqlCheck = "
    SELECT eu_residence_address, birth_date
    FROM dbo.DRIVER_PROFILE
    WHERE driver_id = ?
";
$checkStmt = sqlsrv_query($conn, $sqlCheck, [[$userId, SQLSRV_PARAM_IN]]);
if ($checkStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
if ($row = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
    $hasProfile = true;
    $address    = $row['eu_residence_address'] ?? '';
    $birthDate  = $row['birth_date'] ?? null;
}
sqlsrv_free_stmt($checkStmt);

// -----------------------------------------------------
// Handle form submission
// -----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $newAddress    = trim($_POST['address'] ?? '');
    $newBirthDate  = $_POST['birth_date'] ?? '';
    $acceptTerms   = isset($_POST['accept_terms']);

    // Basic validation in PHP (no DB insert if invalid)
    if ($newAddress === '' || $newBirthDate === '') {
        $message = 'Address and birth date are required.';
    } elseif (!$acceptTerms) {
        $message = 'You must read and accept the OSRH driver terms before applying.';
    } else {
        // Validate birth date and age >= 18
        $bd = DateTime::createFromFormat('Y-m-d', $newBirthDate);
        $errors = DateTime::getLastErrors();
        if (!$bd || $errors['warning_count'] > 0 || $errors['error_count'] > 0) {
            $message = 'Invalid birth date.';
        } else {
            $today = new DateTimeImmutable('today');
            $age   = $today->diff($bd)->y;
            if ($age < 18) {
                $message = 'You must be at least 18 years old to apply as a driver.';
            } else {
                // All basic checks passed – call stored procedure.
                // IMPORTANT: usp_DriverCreateProfile MUST NOT assign DRIVER role.
                // It should just create/update DRIVER_PROFILE and leave status as PENDING.
                $sql = "{CALL dbo.usp_DriverCreateProfile(?, ?, ?)}";
                $params = [
                    [$userId,       SQLSRV_PARAM_IN],
                    [$newAddress,   SQLSRV_PARAM_IN],
                    [$newBirthDate, SQLSRV_PARAM_IN],
                ];

                $stmt = sqlsrv_query($conn, $sql, $params);
                if ($stmt === false) {
                    $err = sqlsrv_errors();
                    // If SP/trigger raises error, we show it and DO NOT continue
                    $message = 'Could not save driver profile: ' . ($err[0]['message'] ?? 'Unknown error');
                } else {
                    sqlsrv_free_stmt($stmt);

                    // Update local variables (for when user comes back later)
                    $hasProfile = true;
                    $address    = $newAddress;
                    $birthDate  = $bd;
                    $success    = true;

                    // Immediately send the user to upload documents.
                    // NO role change here – operator will later review and approve.
                    header('Location: driver_documents.php?info=' .
                           urlencode('Profile saved. Please upload all required documents for operator review.'));
                    exit;
                }
            }
        }
    }
}
?>

<h2>Driver Application / Profile</h2>

<p>Logged in as: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if ($infoTop !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoTop) ?></p>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <p style="color:red;">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<?php if ($hasProfile && !$success): ?>
    <p>
        You already have a driver profile in the system. You can update your
        EU residence address or birth date below. Any changes may require
        re-validation by an operator.
    </p>
<?php else: ?>
    <p>
        Step 1: Fill in your basic driver profile.  
        Step 2: You will then be redirected to upload all required documents.  
        Your application will remain <strong>pending</strong> until an OSRH operator
        reviews and approves everything. Only then will you be activated as a driver.
    </p>
<?php endif; ?>

<form method="post">
    <fieldset>
        <legend>Personal information</legend>

        <label>EU residence address:<br>
            <input type="text" name="address" size="60" required
                   value="<?= htmlspecialchars($address) ?>">
        </label><br><br>

        <label>Birth date:
            <input type="date" name="birth_date" required
                   value="<?php
                       if ($birthDate instanceof DateTimeInterface) {
                           echo htmlspecialchars($birthDate->format('Y-m-d'));
                       } elseif (!empty($birthDate)) {
                           echo htmlspecialchars((string)$birthDate);
                       }
                   ?>">
        </label><br><br>
    </fieldset>

    <fieldset style="margin-top:1em;">
        <legend>OSRH Driver Requirements &amp; Terms</legend>

        <p>
            Before your driver account is accepted, the OSRH operators must
            verify all required information and documents. As a driver you must:
        </p>
        <ul>
            <li>Provide a valid email address and proof of permanent residence in the EU.</li>
            <li>Be of legal driving age (e.g. 18+ years) and medically fit to drive.</li>
            <li>Upload clear copies of all required documents in the system:
                <ul>
                    <li>Identity card or passport</li>
                    <li>Residence permit (for non-permanent residents)</li>
                    <li>Driving licence</li>
                    <li>Vehicle registration document (for each participating vehicle)</li>
                    <li>MOT certificate</li>
                    <li>Clean criminal record certificate (not older than 1 month)</li>
                    <li>Medical certificate</li>
                    <li>Psychological fitness certificate</li>
                </ul>
            </li>
            <li>Ensure that your vehicle satisfies the OSRH requirements
                (age, type, seats, safety and technical condition).</li>
        </ul>

        <p>
            All documents are recorded and later <strong>verified by an operator</strong>.
            Only after successful verification will your driver profile be approved
            and your services made available for ride assignments.
        </p>

        <label>
            <input type="checkbox" name="accept_terms" value="1"
                <?= isset($_POST['accept_terms']) ? 'checked' : '' ?>>
            I confirm that I have read and understood the OSRH driver requirements
            and that the information I provide is accurate.
        </label>
    </fieldset>

    <br>
    <button type="submit">Proceed to Upload of Documents</button>
</form>

<p style="margin-top:1em;">
    After this step you will be redirected to the
    <a href="driver_documents.php">Driver Documents</a> page to submit
    all required documents. Only when an operator verifies them will you be
    activated as a driver.
</p>

<p style="margin-top:1em;">
    Go back to <a href="index.php">Login page</a> or <a href="passenger_home.php">Passenger Home</a>.
</p>

</body></html>

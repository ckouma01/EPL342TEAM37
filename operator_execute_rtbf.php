<?php
// operator_execute_rtbf.php
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$rtbfId = (int)($_GET['id'] ?? 0);
$message = '';
$operatorId = $_SESSION['user_id'];

// Get request details
$sql = "
SELECT r.*, u.full_name, u.email 
FROM dbo.RTBF_REQUEST r
JOIN dbo.[USER] u ON u.user_id = r.user_id
WHERE r.rtbf_id = ? AND r.status = 'APPROVED'";
$params = [[$rtbfId, SQLSRV_PARAM_IN]];
$stmt = sqlsrv_query($conn, $sql, $params);
$request = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$request) {
    die('Request not found or not in APPROVED status.');
}

// Handle execution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_execute'])) {
    $sql = "{CALL dbo.usp_ExecuteRTBF(?, ?)}";
    $params = [
        [$rtbfId, SQLSRV_PARAM_IN],
        [$operatorId, SQLSRV_PARAM_IN],
    ];
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $message = 'Error: ' . ($errors[0]['message'] ?? 'Unknown error');
    } else {
        sqlsrv_free_stmt($stmt);
        header('Location: operator_rtbf_requests.php?info=Request+executed+successfully');
        exit;
    }
}
?>

<h2>⚠️ Execute RTBF Request #<?= $rtbfId ?></h2>

<?php if ($message !== ''): ?>
    <p style="color:red; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div style="border:3px solid #dc3545; padding:20px; margin-bottom:20px; background:#f8d7da;">
    <h3>🚨 CRITICAL WARNING 🚨</h3>
    <p><strong>This will PERMANENTLY ANONYMIZE user data!</strong></p>
    <p>User ID: <strong><?= $request['user_id'] ?></strong></p>
    <p>Full Name: <strong><?= htmlspecialchars($request['full_name']) ?></strong></p>
    <p>Email: <strong><?= htmlspecialchars($request['email']) ?></strong></p>
    <br>
    <p><strong>The following will be anonymized:</strong></p>
    <ul>
        <li>User personal information (name, email, phone, address)</li>
        <li>Login credentials (username, password)</li>
        <li>Driver profile and documents</li>
        <li>Vehicle documents and photos</li>
    </ul>
    <p><strong>The following will be KEPT (for legal/accounting):</strong></p>
    <ul>
        <li>Booking records (anonymized)</li>
        <li>Payment records</li>
        <li>Payout records</li>
    </ul>
</div>

<form method="post">
    <label style="display:block; margin-bottom:15px;">
        <input type="checkbox" name="confirm_execute" required style="margin-right:10px;">
        <strong>I confirm that I want to EXECUTE this deletion and ANONYMIZE all user data</strong>
    </label>
    
    <button type="submit" style="background:#dc3545; color:white; padding:15px 30px; border:none; cursor:pointer; font-size:16px; font-weight:bold;">
        🗑️ EXECUTE DELETION NOW
    </button>
    
    <a href="operator_rtbf_requests.php" style="margin-left:20px; color:#007bff;">Cancel</a>
</form>

</body></html>
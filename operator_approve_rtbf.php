<?php
// operator_approve_rtbf.php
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
WHERE r.rtbf_id = ?";
$params = [[$rtbfId, SQLSRV_PARAM_IN]];
$stmt = sqlsrv_query($conn, $sql, $params);
$request = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$request) {
    die('Request not found.');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notes = trim($_POST['notes'] ?? '');
    
    $sql = "{CALL dbo.usp_ApproveRTBF(?, ?, ?)}";
    $params = [
        [$rtbfId, SQLSRV_PARAM_IN],
        [$operatorId, SQLSRV_PARAM_IN],
        [$notes, SQLSRV_PARAM_IN],
    ];
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $message = 'Error: ' . ($errors[0]['message'] ?? 'Unknown error');
    } else {
        sqlsrv_free_stmt($stmt);
        header('Location: operator_rtbf_requests.php?info=Request+approved+and+ready+for+execution');
        exit;
    }
}
?>

<h2>🟢 Final Approval - RTBF Request #<?= $rtbfId ?></h2>

<?php if ($message !== ''): ?>
    <p style="color:red; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div style="border:2px solid #28a745; padding:20px; margin-bottom:20px; background:#d4edda;">
    <h3>⚠️ Final Approval Stage</h3>
    <p><strong>User ID:</strong> <?= $request['user_id'] ?></p>
    <p><strong>Full Name:</strong> <?= htmlspecialchars($request['full_name']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($request['email']) ?></p>
    <p><strong>Submitted:</strong> <?= $request['submitted_at']->format('Y-m-d H:i:s') ?></p>
    <p><strong>Current Status:</strong> <span style="color:#28a745; font-weight:bold;"><?= $request['status'] ?></span></p>
    <p style="margin-top:15px; color:#856404; background:#fff3cd; padding:10px; border-radius:5px;">
        <strong>Note:</strong> After this approval, the request will be ready for execution (data anonymization).
    </p>
</div>

<form method="post">
    <label>Final Approval Notes (optional):<br>
        <textarea name="notes" rows="4" cols="60" placeholder="Enter your final approval comments..."></textarea>
    </label>
    <br><br>
    
    <button type="submit" style="background:#28a745; color:white; padding:12px 25px; border:none; cursor:pointer; font-weight:bold; font-size:16px;">
        ✓ Give Final Approval
    </button>
    
    <a href="operator_rtbf_requests.php" style="margin-left:20px;">Cancel</a>
</form>

</body></html>
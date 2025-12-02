<?php
// request_deletion.php
require_once __DIR__ . '/include/header.php';

// Allow both passengers and drivers to request deletion
if (!user_has_role('PASSENGER') && !user_has_role('DRIVER')) {
    die('Access denied. Only passengers and drivers can request account deletion.');
}

$userId = $_SESSION['user_id'];
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    $rtbfId = 0;
    $sql = "{CALL dbo.usp_RequestRTBF(?, ?)}";
    $params = [
        [$userId, SQLSRV_PARAM_IN],
        [&$rtbfId, SQLSRV_PARAM_OUT, SQLSRV_PHPTYPE_INT],
    ];
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $message = $errors[0]['message'] ?? 'Could not submit deletion request.';
    } else {
        sqlsrv_free_stmt($stmt);
        $success = true;
        $message = 'Your deletion request has been submitted successfully. Request ID: ' . $rtbfId;
    }
}

// Check if user already has a pending request
$hasPending = false;
$sql = "SELECT rtbf_id, status, submitted_at FROM dbo.RTBF_REQUEST WHERE user_id = ? AND status IN ('PENDING', 'REVIEWED', 'PRE_APPROVED', 'APPROVED') ORDER BY submitted_at DESC";
$params = [[$userId, SQLSRV_PARAM_IN]];
$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt !== false) {
    if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $hasPending = true;
        $pendingRequest = $row;
    }
    sqlsrv_free_stmt($stmt);
}
?>

<h2>🔒 Request Account Deletion (GDPR)</h2>

<?php if ($message !== ''): ?>
    <p style="color:<?= $success ? 'green' : 'red' ?>; font-weight:bold; padding:10px; background:<?= $success ? '#d4edda' : '#f8d7da' ?>; border-radius:5px;">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<?php if ($hasPending): ?>
    <div style="border: 2px solid #ffc107; padding: 20px; background: #fff3cd; border-radius:5px; margin-bottom:20px;">
        <h3>⚠️ You already have a pending deletion request</h3>
        <p><strong>Request ID:</strong> <?= $pendingRequest['rtbf_id'] ?></p>
        <p><strong>Status:</strong> <?= htmlspecialchars($pendingRequest['status']) ?></p>
        <p><strong>Submitted:</strong> <?= $pendingRequest['submitted_at']->format('Y-m-d H:i:s') ?></p>
        <p>Your request is being processed. You will be notified once it's complete.</p>
    </div>
<?php elseif (!$success): ?>
    <div style="border: 2px solid #dc3545; padding: 20px; background: #f8d7da; border-radius:5px;">
        <h3>⚠️ WARNING: This action cannot be undone!</h3>
        <p>By requesting account deletion under GDPR "Right to be Forgotten", you understand that:</p>
        <ul style="text-align:left; margin-left:20px;">
            <li>✓ Your personal data will be <strong>anonymized</strong></li>
            <li>✓ You will <strong>no longer be able to log in</strong></li>
            <li>✓ Your profile, documents, and personal information will be permanently removed</li>
            <li>✓ Your booking history will remain for legal/accounting purposes but will be anonymized</li>
            <li>✓ This process requires review and approval by our operators</li>
            <li>✓ The process may take up to 30 days</li>
        </ul>
        
        <form method="post" style="margin-top:20px;">
            <label style="display:block; margin-bottom:15px;">
                <input type="checkbox" name="confirm" required style="margin-right:10px;">
                <strong>I understand and want to proceed with account deletion</strong>
            </label>
            <button type="submit" style="background: #dc3545; color: white; padding: 12px 30px; border:none; border-radius:5px; font-size:16px; cursor:pointer;">
                🗑️ Submit Deletion Request
            </button>
        </form>
    </div>
<?php else: ?>
    <div style="border: 2px solid #28a745; padding: 20px; background: #d4edda; border-radius:5px;">
        <h3>✅ Request Submitted Successfully</h3>
        <p>Your account deletion request has been submitted and will be reviewed by our team.</p>
        <p>You will receive notifications about the status of your request.</p>
        <p><a href="<?= user_has_role('DRIVER') ? 'driver' : 'passenger' ?>_home.php" style="color:#007bff;">← Return to Dashboard</a></p>
    </div>
<?php endif; ?>

</body></html>
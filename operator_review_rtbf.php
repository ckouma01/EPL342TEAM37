<?php
// operator_review_rtbf.php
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
    $approve = isset($_POST['approve']) ? 1 : 0;
    $notes = trim($_POST['notes'] ?? '');
    
    $sql = "{CALL dbo.usp_ReviewRTBF(?, ?, ?, ?)}";
    $params = [
        [$rtbfId, SQLSRV_PARAM_IN],
        [$operatorId, SQLSRV_PARAM_IN],
        [$notes, SQLSRV_PARAM_IN],
        [$approve, SQLSRV_PARAM_IN],
    ];
    
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $message = 'Error: ' . ($errors[0]['message'] ?? 'Unknown error');
    } else {
        sqlsrv_free_stmt($stmt);
        header('Location: operator_rtbf_requests.php?info=' . ($approve ? 'Request+reviewed' : 'Request+rejected'));
        exit;
    }
}
?>

<h2>Review RTBF Request #<?= $rtbfId ?></h2>

<?php if ($message !== ''): ?>
    <p style="color:red; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<div style="border:1px solid #ccc; padding:20px; margin-bottom:20px; background:#f8f9fa;">
    <h3>Request Details</h3>
    <p><strong>User ID:</strong> <?= $request['user_id'] ?></p>
    <p><strong>Full Name:</strong> <?= htmlspecialchars($request['full_name']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($request['email']) ?></p>
    <p><strong>Submitted:</strong> <?= $request['submitted_at']->format('Y-m-d H:i:s') ?></p>
    <p><strong>Current Status:</strong> <span style="color:#ffc107; font-weight:bold;"><?= $request['status'] ?></span></p>
</div>

<form method="post">
    <label>Review Notes (optional):<br>
        <textarea name="notes" rows="4" cols="60" placeholder="Enter your review comments..."></textarea>
    </label>
    <br><br>
    
    <button type="submit" name="approve" value="1" style="background:#28a745; color:white; padding:10px 20px; border:none; cursor:pointer; margin-right:10px;">
        ✓ Approve to Next Stage (REVIEWED)
    </button>
    
    <button type="submit" name="reject" value="1" style="background:#dc3545; color:white; padding:10px 20px; border:none; cursor:pointer;">
        ✗ Reject Request
    </button>
    
    <a href="operator_rtbf_requests.php" style="margin-left:20px;">Cancel</a>
</form>

</body></html>
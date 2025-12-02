<?php
// operator_rtbf_requests.php
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

// Get all RTBF requests with details
$sql = "
SELECT 
    r.rtbf_id,
    r.user_id,
    u.full_name,
    u.email,
    r.submitted_at,
    r.status,
    r.decided_at,
    r.decided_by,
    decider.full_name AS decided_by_name
FROM dbo.RTBF_REQUEST r
JOIN dbo.[USER] u ON u.user_id = r.user_id
LEFT JOIN dbo.[USER] decider ON decider.user_id = r.decided_by
ORDER BY 
    CASE r.status 
        WHEN 'PENDING' THEN 1
        WHEN 'REVIEWED' THEN 2
        WHEN 'PRE_APPROVED' THEN 3
        WHEN 'APPROVED' THEN 4
        WHEN 'EXECUTED' THEN 5
        WHEN 'REJECTED' THEN 6
    END,
    r.submitted_at DESC";

$stmt = sqlsrv_query($conn, $sql);
$requests = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $requests[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>🔒 GDPR Deletion Requests Management</h2>

<p>Total Requests: <strong><?= count($requests) ?></strong></p>

<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
    <thead style="background:#343a40; color:white;">
        <tr>
            <th>Request ID</th>
            <th>User ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Submitted At</th>
            <th>Status</th>
            <th>Decided By</th>
            <th>Decided At</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($requests as $req): ?>
        <tr style="background:<?= 
            $req['status'] === 'PENDING' ? '#fff3cd' : 
            ($req['status'] === 'APPROVED' ? '#d4edda' : 
            ($req['status'] === 'EXECUTED' ? '#d1ecf1' : 
            ($req['status'] === 'REJECTED' ? '#f8d7da' : '#ffffff'))) ?>">
            <td><?= $req['rtbf_id'] ?></td>
            <td><?= $req['user_id'] ?></td>
            <td><?= htmlspecialchars($req['full_name']) ?></td>
            <td><?= htmlspecialchars($req['email']) ?></td>
            <td><?= $req['submitted_at']->format('Y-m-d H:i') ?></td>
            <td><strong><?= $req['status'] ?></strong></td>
            <td><?= $req['decided_by_name'] ? htmlspecialchars($req['decided_by_name']) : '-' ?></td>
            <td><?= $req['decided_at'] ? $req['decided_at']->format('Y-m-d H:i') : '-' ?></td>
            <td>
                <?php if ($req['status'] === 'PENDING'): ?>
                    <a href="operator_review_rtbf.php?id=<?= $req['rtbf_id'] ?>" style="color:#007bff;">Review</a>
                <?php elseif ($req['status'] === 'REVIEWED'): ?>
                    <a href="operator_preapprove_rtbf.php?id=<?= $req['rtbf_id'] ?>" style="color:#ffc107;">Pre-Approve</a>
                <?php elseif ($req['status'] === 'PRE_APPROVED'): ?>
                    <a href="operator_approve_rtbf.php?id=<?= $req['rtbf_id'] ?>" style="color:#28a745;">Final Approve</a>
                <?php elseif ($req['status'] === 'APPROVED'): ?>
                    <a href="operator_execute_rtbf.php?id=<?= $req['rtbf_id'] ?>" style="color:#dc3545; font-weight:bold;">Execute</a>
                <?php else: ?>
                    <a href="operator_view_rtbf_audit.php?id=<?= $req['rtbf_id'] ?>" style="color:#6c757d;">View Audit</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body></html>
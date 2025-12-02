<?php
// operator_view_rtbf_audit.php
require_once __DIR__ . '/include/header.php';
require_role('OPERATOR');

$rtbfId = (int)($_GET['id'] ?? 0);

// Get audit trail
$sql = "
SELECT 
    a.audit_id,
    a.action,
    u.full_name AS actor_name,
    a.ts,
    a.details
FROM dbo.AUDIT_LOG a
LEFT JOIN dbo.[USER] u ON u.user_id = a.actor_user_id
WHERE a.entity = 'RTBF_REQUEST'
  AND a.entity_id = ?
ORDER BY a.ts DESC";

$params = [[strval($rtbfId), SQLSRV_PARAM_IN]];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    die('Error loading audit trail: ' . print_r(sqlsrv_errors(), true));
}

$auditTrail = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $auditTrail[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>📋 Audit Trail for RTBF Request #<?= $rtbfId ?></h2>

<p><a href="operator_rtbf_requests.php">← Back to RTBF Requests</a></p>

<?php if (empty($auditTrail)): ?>
    <p>No audit entries found for this request.</p>
<?php else: ?>
<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
    <thead style="background:#343a40; color:white;">
        <tr>
            <th>Timestamp</th>
            <th>Action</th>
            <th>Actor</th>
            <th>Details</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($auditTrail as $entry): ?>
        <tr>
            <td><?= $entry['ts'] instanceof DateTime ? $entry['ts']->format('Y-m-d H:i:s') : htmlspecialchars($entry['ts']) ?></td>
            <td><strong><?= htmlspecialchars($entry['action']) ?></strong></td>
            <td><?= htmlspecialchars($entry['actor_name'] ?? 'System') ?></td>
            <td><?= htmlspecialchars($entry['details']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

</body></html>
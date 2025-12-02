<?php
// driver_payments.php
// Driver: view payouts received for completed rides

require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "<p>You are not a driver.</p>";
    echo "</body></html>";
    exit;
}

$driverId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';

$sql = "{CALL dbo.usp_DriverPayments(?)}";
$params = [[$driverId, SQLSRV_PARAM_IN]];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$rows = [];
$totalNet = 0.0;

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = $row;
    if (isset($row['net_amount'])) {
        $totalNet += (float)$row['net_amount'];
    }
}
sqlsrv_free_stmt($stmt);
?>

<h2>My Payments</h2>

<p>Logged in as driver: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if (empty($rows)): ?>
    <p>No payouts recorded for you yet.</p>
<?php else: ?>
    <p><strong>Total net amount:</strong> <?= number_format($totalNet, 2) ?> €</p>

    <table border="1">
        <tr>
            <th>Payout ID</th>
            <th>Booking</th>
            <th>Service</th>
            <th>Booking Requested</th>
            <th>Created At</th>
            <th>Gross (€)</th>
            <th>Platform Fee (€)</th>
            <th>Net (€)</th>
        </tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['payout_id']) ?></td>
                <td><?= htmlspecialchars($r['booking_id']) ?></td>
                <td><?= htmlspecialchars($r['service_type']) ?></td>
                <td>
                    <?php
                    if ($r['requested_at'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($r['requested_at']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
                <td>
                    <?php
                    if ($r['created_at'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($r['created_at']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
                <td><?= number_format((float)$r['gross_amount'], 2) ?></td>
                <td><?= number_format((float)$r['platform_fee_amount'], 2) ?></td>
                <td><?= number_format((float)$r['net_amount'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body></html>

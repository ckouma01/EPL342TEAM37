<?php
// driver_history.php
// Driver: view history of routes (bookings assigned to this driver)

require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "<p>You are not a driver.</p>";
    echo "</body></html>";
    exit;
}

$driverId = $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? '';

$sql  = "{CALL dbo.usp_DriverRouteHistory(?)}";
$params = [[$driverId, SQLSRV_PARAM_IN]];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$rows = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>My Route History</h2>

<p>Logged in as driver: <strong><?= htmlspecialchars($fullName) ?></strong></p>

<?php if (empty($rows)): ?>
    <p>No routes in your history yet.</p>
<?php else: ?>
    <table border="1">
        <tr>
            <th>Booking</th>
            <th>Requested At</th>
            <th>Service</th>
            <th>Status</th>
            <th>Pickup</th>
            <th>Dropoff</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['booking_id']) ?></td>
                <td>
                    <?php
                    if ($r['requested_at'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($r['requested_at']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
                <td><?= htmlspecialchars($r['service_type']) ?></td>
                <td><?= htmlspecialchars($r['booking_status']) ?></td>
                <td><?= htmlspecialchars($r['pickup_label'] ?? '') ?></td>
                <td><?= htmlspecialchars($r['dropoff_label'] ?? '') ?></td>
                <td>
                    <?php if (($r['booking_status'] ?? '') === 'ACCEPTED'): ?>
                        <a href="review_passenger.php?booking_id=<?= (int)$r['booking_id'] ?>">Review passenger</a>
                    <?php else: ?>
                        &mdash;
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="driver_home.php">Back to Driver Home</a>
</p>

</body></html>

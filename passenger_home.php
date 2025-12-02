
<?php
// passenger_home.php

require_once __DIR__ . '/include/header.php';
require_login();

$userId = $_SESSION['user_id'] ?? null;
if ($userId === null) {
    header('Location: index.php');
    exit;
}

/* ---------------------------------------------
 * Load this passenger's bookings
 * --------------------------------------------- */
$sql = "{CALL dbo.usp_GetPassengerBookings(?)}";
$params = [
    [$userId, SQLSRV_PARAM_IN],
];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>

<div class="card mb-8">
    <h2 class="heading-2 mb-6">🚕 My Bookings</h2>

<table class="table-modern">
    <tr>
        <th>ID</th>
        <th>Requested At</th>
        <th>Service</th>
        <th>Status</th>
        <th>Actions<br>(per booking)</th>
    </tr>
    <?php while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
        <tr>
            <td><?= htmlspecialchars($row['booking_id']) ?></td>
            <td>
                <?php
                if ($row['requested_at'] instanceof DateTimeInterface) {
                    echo htmlspecialchars($row['requested_at']->format('Y-m-d H:i'));
                }
                ?>
            </td>
            <td><?= htmlspecialchars($row['service_type']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td>
                <?php $bid = (int)$row['booking_id']; ?>
                <a href="track_ride.php?booking_id=<?= $bid ?>">Track</a> |
                <a href="contact_driver.php?booking_id=<?= $bid ?>">Contact driver</a> |
                <a href="payride.php?bid=<?= $bid ?>">Pay</a> |
                <a href="review_booking.php?booking_id=<?= $bid ?>">Review driver</a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>
</div>

<?php sqlsrv_free_stmt($stmt); ?>

<?php
/* ---------------------------------------------
 * Messages from drivers to this passenger
 * --------------------------------------------- */
$messagesFromDrivers = [];

$sqlMsg  = "{CALL dbo.usp_PassengerGetDriverMessages(?)}";
$paramsMsg = [[$userId, SQLSRV_PARAM_IN]];

$stmtMsg = sqlsrv_query($conn, $sqlMsg, $paramsMsg);
if ($stmtMsg === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtMsg, SQLSRV_FETCH_ASSOC)) {
    $messagesFromDrivers[] = $row;
}
sqlsrv_free_stmt($stmtMsg);
?>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">💬 Messages from Drivers</h3>

    <?php if (empty($messagesFromDrivers)): ?>
        <p class="text-gray-500 text-center py-8">No messages yet.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>Booking</th>
            <th>Driver</th>
            <th>Sent At</th>
            <th>Message</th>
        </tr>
        <?php foreach ($messagesFromDrivers as $m): ?>
            <tr>
                <td><?= (int)$m['booking_id'] ?></td>
                <td><?= htmlspecialchars($m['driver_name']) ?></td>
                <td>
                    <?php
                    if ($m['ts'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($m['ts']->format('Y-m-d H:i'));
                    } else {
                        echo htmlspecialchars((string)$m['ts']);
                    }
                    ?>
                </td>
                <td><?= nl2br(htmlspecialchars($m['message_text'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3 class="heading-3 mb-4">⚡ Quick Actions</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="request_ride.php" class="card card-hover text-center p-6 bg-gradient-to-br from-blue-50 to-blue-100 border-2 border-blue-200">
            <div class="text-4xl mb-3">🚕</div>
            <h4 class="font-semibold text-gray-800 mb-2">Request Ride</h4>
            <p class="text-sm text-gray-600">Book a new ride now</p>
        </a>
        
        <a href="passenger_history.php" class="card card-hover text-center p-6 bg-gradient-to-br from-purple-50 to-purple-100 border-2 border-purple-200">
            <div class="text-4xl mb-3">📊</div>
            <h4 class="font-semibold text-gray-800 mb-2">Ride History</h4>
            <p class="text-sm text-gray-600">View past rides & reviews</p>
        </a>
        
        <a href="driver_register.php" class="card card-hover text-center p-6 bg-gradient-to-br from-green-50 to-green-100 border-2 border-green-200">
            <div class="text-4xl mb-3">🚗</div>
            <h4 class="font-semibold text-gray-800 mb-2">Become Driver</h4>
            <p class="text-sm text-gray-600">Start earning today</p>
        </a>
    </div>
</div>

</div>

</body></html>

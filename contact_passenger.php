<?php
// contact_passenger.php – driver sends a message to passenger for a booking

require_once __DIR__ . '/include/header.php';
require_role('DRIVER');

$driverId  = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$infoMessage = '';
$messageText = '';

// ----------------------------------------------------------
// Load booking + passenger info, verify it belongs to driver
// ----------------------------------------------------------
$bookingRow = null;

if ($bookingId > 0) {
    $sql = "
        SELECT TOP 1
               b.booking_id,
               b.status              AS booking_status,
               u.user_id             AS passenger_id,
               u.full_name           AS passenger_name,
               st.name               AS service_type
        FROM dbo.BOOKING b
        JOIN dbo.[USER] u
          ON u.user_id = b.user_id
        JOIN dbo.SERVICE_TYPE st
          ON st.service_type_id = b.service_type_id
        JOIN dbo.ASSIGNMENT a
          ON a.booking_id = b.booking_id
        JOIN dbo.DRIVER_SERVICE_REG dsr
          ON dsr.driver_service_id = a.driver_service_id
        WHERE b.booking_id = ?
          AND dsr.driver_id = ?
        ORDER BY a.assigned_at DESC;
    ";

    $stmt = sqlsrv_query(
        $conn,
        $sql,
        [
            [$bookingId, SQLSRV_PARAM_IN],
            [$driverId,  SQLSRV_PARAM_IN],
        ]
    );

    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    $bookingRow = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);

    if (!$bookingRow) {
        $infoMessage = 'This booking is not assigned to you, or it does not exist.';
    }
} else {
    $infoMessage = 'Missing or invalid booking id.';
}

// ----------------------------------------------------------
// Handle POST – send message via usp_DriverContactPassenger
// ----------------------------------------------------------
if ($bookingRow && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageText = trim($_POST['message'] ?? '');

    if ($messageText === '') {
        $infoMessage = 'Please enter a message.';
    } else {
        $sql = "{CALL dbo.usp_DriverContactPassenger(?, ?, ?)}";
        $params = [
            [$driverId,  SQLSRV_PARAM_IN],
            [$bookingId, SQLSRV_PARAM_IN],
            [$messageText, SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $infoMessage = 'Could not send message: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            sqlsrv_free_stmt($stmt);
            $infoMessage = 'Your message has been sent to the passenger.';
            // clear textarea
            $messageText = '';
        }
    }
}
?>

<h2>Contact Passenger – Booking #<?= htmlspecialchars($bookingId) ?></h2>

<?php if ($infoMessage !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoMessage) ?></p>
<?php endif; ?>

<?php if ($bookingRow): ?>
    <p>
        <strong>Passenger:</strong> <?= htmlspecialchars($bookingRow['passenger_name']) ?><br>
        <strong>Service:</strong> <?= htmlspecialchars($bookingRow['service_type']) ?><br>
        <strong>Booking status:</strong> <?= htmlspecialchars($bookingRow['booking_status']) ?><br>
    </p>

    <form method="post">
        <label>Message to passenger:<br>
            <textarea name="message" cols="60" rows="4"><?= htmlspecialchars($messageText) ?></textarea>
        </label><br><br>

        <button type="submit">Send message</button>
    </form>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="driver_home.php">Back to Driver Home</a>
</p>

</body></html>

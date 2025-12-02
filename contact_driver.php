<?php
// contact_driver.php – passenger sends a message about a booking
require_once __DIR__ . '/include/header.php';
require_role('PASSENGER');

$userId    = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$messageText = '';
$infoMessage = '';

if ($bookingId <= 0) {
    $infoMessage = 'Missing or invalid booking id.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $messageText = trim($_POST['message'] ?? '');

    if ($messageText === '') {
        $infoMessage = 'Please enter a message.';
    } else {
        $sql = "{CALL dbo.usp_PassengerContactDriver(?, ?, ?)}";
        $params = [
            [$userId,     SQLSRV_PARAM_IN],
            [$bookingId,  SQLSRV_PARAM_IN],
            [$messageText,SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $infoMessage = 'Could not send message: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            sqlsrv_free_stmt($stmt);
            $infoMessage = 'Your message has been recorded. The operator/driver can see it in the system logs.';
            $messageText = '';
        }
    }
}
?>

<h2>Contact Driver – Booking #<?= htmlspecialchars($bookingId) ?></h2>

<?php if ($infoMessage !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoMessage) ?></p>
<?php endif; ?>

<?php if ($bookingId > 0): ?>
<form method="post">
    <label>Your message to the driver/operator:<br>
        <textarea name="message" cols="60" rows="5" required><?= htmlspecialchars($messageText) ?></textarea>
    </label><br><br>

    <button type="submit">Send message</button>
</form>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="passenger_home.php">Back to My Bookings</a>
</p>

</body></html>

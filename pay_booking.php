<?php
// pay_booking.php – passenger records a payment for a booking
require_once __DIR__ . '/include/header.php';
require_role('PASSENGER');

$userId    = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$amount    = '';
$method    = 'CARD';
$infoMessage = '';

if ($bookingId <= 0) {
    $infoMessage = 'Missing or invalid booking id.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? '');
    $method = trim($_POST['method'] ?? 'CARD');

    if ($amount === '' || !is_numeric($amount)) {
        $infoMessage = 'Please enter a numeric amount.';
    } else {
        $amountVal = (float)$amount;

        $sql = "{CALL dbo.usp_PassengerPayBooking(?, ?, ?, ?)}";
        $params = [
            [$userId,     SQLSRV_PARAM_IN],
            [$bookingId,  SQLSRV_PARAM_IN],
            [$amountVal,  SQLSRV_PARAM_IN],
            [$method,     SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $infoMessage = 'Could not record payment: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            sqlsrv_free_stmt($stmt);
            $infoMessage = 'Payment recorded successfully.';
        }
    }
}
?>

<h2>Pay for Ride – Booking #<?= htmlspecialchars($bookingId) ?></h2>

<?php if ($infoMessage !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoMessage) ?></p>
<?php endif; ?>

<?php if ($bookingId > 0): ?>
<form method="post">
    <label>Amount:
        <input type="number" step="0.01" name="amount" value="<?= htmlspecialchars($amount) ?>" required>
    </label><br><br>

    <label>Method:
        <select name="method">
            <option value="CARD"   <?= $method === 'CARD'   ? 'selected' : '' ?>>Card</option>
            <option value="CASH"   <?= $method === 'CASH'   ? 'selected' : '' ?>>Cash</option>
            <option value="WALLET" <?= $method === 'WALLET' ? 'selected' : '' ?>>Wallet</option>
        </select>
    </label><br><br>

    <button type="submit">Confirm payment</button>
</form>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="passenger_home.php">Back to My Bookings</a>
</p>

</body></html>

<?php
// payride.php – passenger records a payment for a booking

require_once __DIR__ . '/include/header.php';
require_role('PASSENGER');

$userId    = $_SESSION['user_id'];
// IMPORTANT: use "bid" instead of "booking_id" in the URL
$bookingId = isset($_GET['bid']) ? (int)$_GET['bid'] : 0;

$infoMessage = '';
$amount      = '';
$method      = 'CARD';
$bookingOk   = false;

// --------------------------------------------------
// 1. Basic validation: booking id & ownership
// --------------------------------------------------
if ($bookingId <= 0) {
    $infoMessage = 'Missing or invalid booking id.';
} else {
    $sql = "SELECT booking_id FROM dbo.BOOKING WHERE booking_id = ? AND user_id = ?";
    $stmt = sqlsrv_query($conn, $sql, [
        [$bookingId, SQLSRV_PARAM_IN],
        [$userId,    SQLSRV_PARAM_IN],
    ]);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $bookingOk = true;
    } else {
        $infoMessage = 'Booking not found for this passenger.';
    }
    sqlsrv_free_stmt($stmt);
}

// --------------------------------------------------
// 2. Ensure fare is calculated (idempotent SP)
// --------------------------------------------------
if ($bookingOk) {
    $sql = "{CALL dbo.usp_CalculateFareForBooking(?)}";
    $params = [[$bookingId, SQLSRV_PARAM_IN]];
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    sqlsrv_free_stmt($stmt);

    // Fetch calculated amount from FARE_APPLIED
    $sql = "SELECT total_amount FROM dbo.FARE_APPLIED WHERE booking_id = ?";
    $stmt = sqlsrv_query($conn, $sql, [[$bookingId, SQLSRV_PARAM_IN]]);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $amount = (string)$row['total_amount'];
    } else {
        $infoMessage = 'Could not find calculated fare for this booking.';
        $bookingOk = false;
    }
    sqlsrv_free_stmt($stmt);
}

// --------------------------------------------------
// 3. Handle payment submission
// --------------------------------------------------
if ($bookingOk && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Always trust DB amount, not user input
    $method = trim($_POST['method'] ?? 'CARD');

    // Re-read amount to be sure
    $sql = "SELECT total_amount FROM dbo.FARE_APPLIED WHERE booking_id = ?";
    $stmt = sqlsrv_query($conn, $sql, [[$bookingId, SQLSRV_PARAM_IN]]);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $amountVal = (float)$row['total_amount'];
        $amount    = (string)$row['total_amount'];
    } else {
        $infoMessage = 'Could not find calculated fare for this booking.';
        $amountVal   = 0;
    }
    sqlsrv_free_stmt($stmt);

    if ($amountVal > 0) {
        $sql = "{CALL dbo.usp_PassengerPayBooking(?, ?, ?, ?)}";
        $params = [
            [$userId,    SQLSRV_PARAM_IN],
            [$bookingId, SQLSRV_PARAM_IN],
            [$amountVal, SQLSRV_PARAM_IN],
            [$method,    SQLSRV_PARAM_IN],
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

<?php if ($bookingOk): ?>
    <p>Total fare for this ride: <strong><?= htmlspecialchars($amount) ?></strong></p>

    <form method="post">
        <label>Amount:
            <input type="number" step="0.01" name="amount"
                   value="<?= htmlspecialchars($amount) ?>" readonly>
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

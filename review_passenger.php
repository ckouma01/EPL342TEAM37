<?php
// review_passenger.php – driver rates the passenger for a booking
require_once __DIR__ . '/include/header.php';
require_role('DRIVER');

$driverId  = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

$rating      = 5;
$comment     = '';
$infoMessage = '';

if ($bookingId <= 0) {
    $infoMessage = 'Missing or invalid booking id.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating  = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $infoMessage = 'Rating must be between 1 and 5.';
    } else {
        $sql = "{CALL dbo.usp_DriverReviewPassenger(?, ?, ?, ?)}";
        $params = [
            [$driverId,  SQLSRV_PARAM_IN],
            [$bookingId, SQLSRV_PARAM_IN],
            [$rating,    SQLSRV_PARAM_IN],
            [$comment,   SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $infoMessage = 'Could not save review: ' . ($err[0]['message'] ?? 'Unknown error');
        } else {
            sqlsrv_free_stmt($stmt);
            $infoMessage = 'Thank you! Your review has been recorded.';
        }
    }
}
?>

<h2>Review Passenger – Booking #<?= htmlspecialchars($bookingId) ?></h2>

<?php if ($infoMessage !== ''): ?>
    <p style="color:blue;"><?= htmlspecialchars($infoMessage) ?></p>
<?php endif; ?>

<?php if ($bookingId > 0): ?>
<form method="post">
    <label>Rating:
        <select name="rating">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <option value="<?= $i ?>" <?= $rating == $i ? 'selected' : '' ?>>
                    <?= $i ?> star<?= $i > 1 ? 's' : '' ?>
                </option>
            <?php endfor; ?>
        </select>
    </label><br><br>

    <label>Comment (optional):<br>
        <textarea name="comment" cols="60" rows="4"><?= htmlspecialchars($comment) ?></textarea>
    </label><br><br>

    <button type="submit">Submit review</button>
</form>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="driver_home.php">Back to Driver Home</a>
</p>

</body></html>

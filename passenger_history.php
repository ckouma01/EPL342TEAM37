<?php
// passenger_history.php
require_once __DIR__ . '/include/header.php';
require_login();

$userId = $_SESSION['user_id'] ?? null;
if ($userId === null) {
    header('Location: index.php');
    exit;
}

/* ---------------------------------------------
 * Ride history (reuse usp_GetPassengerBookings)
 * --------------------------------------------- */
$sql = "{CALL dbo.usp_GetPassengerBookings(?)}";
$params = [
    [$userId, SQLSRV_PARAM_IN],
];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

$rides = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rides[] = $row;
}
sqlsrv_free_stmt($stmt);

/* ---------------------------------------------
 * Reviews about this passenger
 * --------------------------------------------- */
$reviewsAboutMe = [];

$sqlRev  = "{CALL dbo.usp_GetUserReviewsAbout(?)}";
$paramsRev = [[$userId, SQLSRV_PARAM_IN]];

$stmtRev = sqlsrv_query($conn, $sqlRev, $paramsRev);
if ($stmtRev === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtRev, SQLSRV_FETCH_ASSOC)) {
    $reviewsAboutMe[] = $row;
}
sqlsrv_free_stmt($stmtRev);
?>
<h2>My Ride History</h2>

<p>This page shows all rides requested by you (past and current).</p>

<?php if (empty($rides)): ?>
    <p>No rides yet.</p>
<?php else: ?>
<table border="1">
    <tr>
        <th>ID</th>
        <th>Requested At</th>
        <th>Service</th>
        <th>Status</th>
    </tr>
    <?php foreach ($rides as $row): ?>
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
        </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<h3 style="margin-top:2em;">Reviews about Me (from drivers)</h3>

<?php if (empty($reviewsAboutMe)): ?>
    <p>No reviews yet.</p>
<?php else: ?>
<table border="1">
    <tr>
        <th>Booking</th>
        <th>Service</th>
        <th>Rating</th>
        <th>Comment</th>
        <th>By</th>
        <th>Date</th>
    </tr>
    <?php foreach ($reviewsAboutMe as $r): ?>
        <tr>
            <td><?= (int)$r['booking_id'] ?></td>
            <td><?= htmlspecialchars($r['service_type'] ?? '') ?></td>
            <td><?= (int)$r['rating'] ?></td>
            <td><?= nl2br(htmlspecialchars($r['comment'] ?? '')) ?></td>
            <td><?= htmlspecialchars($r['rater_name'] ?? '') ?></td>
            <td>
                <?php
                if ($r['created_at'] instanceof DateTimeInterface) {
                    echo htmlspecialchars($r['created_at']->format('Y-m-d H:i'));
                } else {
                    echo htmlspecialchars((string)$r['created_at']);
                }
                ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>

<p style="margin-top:1em;">
    <a href="passenger_home.php">Back to Passenger Home</a>
</p>

</body></html>

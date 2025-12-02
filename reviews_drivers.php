<?php
require_once __DIR__ . '/include/header.php';
require_login(); // any logged-in user can see

$rows = [];

$stmt = sqlsrv_query($conn, "{CALL dbo.usp_GetAllReviewsAboutDrivers}");
if ($stmt === false) { die(print_r(sqlsrv_errors(), true)); }
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<h2>Reviews about Drivers</h2>

<?php if (empty($rows)): ?>
    <p>No reviews yet.</p>
<?php else: ?>
<table border="1">
    <tr>
        <th>Driver</th>
        <th>Rating</th>
        <th>Comment</th>
        <th>By Passenger</th>
        <th>Service</th>
        <th>Booking</th>
        <th>Date</th>
    </tr>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['driver_name']) ?></td>
            <td><?= (int)$r['rating'] ?></td>
            <td><?= nl2br(htmlspecialchars($r['comment'] ?? '')) ?></td>
            <td><?= htmlspecialchars($r['rater_name']) ?></td>
            <td><?= htmlspecialchars($r['service_type'] ?? '') ?></td>
            <td><?= (int)$r['booking_id'] ?></td>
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

</body></html>

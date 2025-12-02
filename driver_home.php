<?php
// driver_home.php
require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "You are not a driver.";
    echo "</body></html>";
    exit;
}

$driverId = $_SESSION['user_id'];
$message  = "";

/* ---------------------------------------------
 * Handle POST: driver accepts / rejects ride
 * --------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $decision     = $_POST['decision'] ?? '';

    if ($assignmentId <= 0 || !in_array($decision, ['ACCEPT', 'REJECT'], true)) {
        $message = "Invalid action.";
    } else {
        $sql = "{CALL dbo.usp_DriverRespondAssignment(?, ?, ?)}";
        $params = [
            [$assignmentId, SQLSRV_PARAM_IN],
            [$driverId,     SQLSRV_PARAM_IN],
            [$decision,     SQLSRV_PARAM_IN],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $err = sqlsrv_errors();
            $message = "Could not update assignment: " . ($err[0]['message'] ?? 'Unknown error');
        } else {
            $message = ($decision === 'ACCEPT')
                ? "You accepted this assignment."
                : "You rejected this assignment.";
            sqlsrv_free_stmt($stmt);
        }
    }
}

/* ---------------------------------------------
 * Load assignments for this driver
 * (usp_DriverAssignments returns passenger + route info)
 * --------------------------------------------- */
$assignments = [];

$sql  = "{CALL dbo.usp_DriverAssignments(?)}";
$params = [[$driverId, SQLSRV_PARAM_IN]];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $assignments[] = $row;
}
sqlsrv_free_stmt($stmt);

/* ---------------------------------------------
 * Load messages from passengers (AUDIT_LOG)
 * --------------------------------------------- */
$messagesFromPassengers = [];

$sqlMsg  = "{CALL dbo.usp_DriverGetPassengerMessages(?)}";
$paramsMsg = [[$driverId, SQLSRV_PARAM_IN]];

$stmtMsg = sqlsrv_query($conn, $sqlMsg, $paramsMsg);
if ($stmtMsg === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtMsg, SQLSRV_FETCH_ASSOC)) {
    $messagesFromPassengers[] = $row;
}
sqlsrv_free_stmt($stmtMsg);

/* ---------------------------------------------
 * Load reviews about this driver
 * --------------------------------------------- */
$reviewsAboutMe = [];

$sqlRev  = "{CALL dbo.usp_GetUserReviewsAbout(?)}";
$paramsRev = [[$driverId, SQLSRV_PARAM_IN]];

$stmtRev = sqlsrv_query($conn, $sqlRev, $paramsRev);
if ($stmtRev === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtRev, SQLSRV_FETCH_ASSOC)) {
    $reviewsAboutMe[] = $row;
}
sqlsrv_free_stmt($stmtRev);
?>

<div class="card mb-6 bg-gradient-to-br from-blue-50 to-blue-100 border-2 border-blue-200">
    <h3 class="heading-3 mb-4">📍 Your Location</h3>
    <p id="locationStatus" class="body-text mb-4">Location not yet updated</p>
    <button onclick="updateLocation()" id="updateBtn" class="btn-base btn-primary">Update My Location</button>
    
    <form id="locationUpdateForm" method="post" action="update_driver_location.php" style="display:none;">
        <input type="hidden" name="lat" id="currentLat">
        <input type="hidden" name="lon" id="currentLon">
    </form>
</div>

<script>
function updateLocation() {
    const btn = document.getElementById('updateBtn');
    const status = document.getElementById('locationStatus');
    
    btn.disabled = true;
    btn.textContent = 'Getting location...';
    status.textContent = 'Requesting location...';
    
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lon = position.coords.longitude;
                
                status.textContent = `Location: ${lat.toFixed(6)}, ${lon.toFixed(6)}`;
                status.style.color = 'green';
                
                // Save to server via AJAX (no page refresh)
                const formData = new FormData();
                formData.append('lat', lat);
                formData.append('lon', lon);
                
                fetch('update_driver_location.php', {
                    method: 'POST',
                    body: formData
                }).then(response => {
                    if (response.ok) {
                        btn.disabled = false;
                        btn.textContent = 'Update My Location';
                    }
                }).catch(error => {
                    console.error('Error updating location:', error);
                    btn.disabled = false;
                    btn.textContent = 'Update My Location';
                });
            },
            function(error) {
                status.textContent = 'Error: Could not get location';
                status.style.color = 'red';
                btn.disabled = false;
                btn.textContent = 'Update My Location';
            },
            {
                enableHighAccuracy: true,
                timeout: 10000
            }
        );
    } else {
        status.textContent = 'Geolocation not supported';
        btn.disabled = false;
    }
}

// Auto-update location every 3 minutes (180,000 milliseconds)
setInterval(updateLocation, 3 * 60 * 1000);

// Update on page load
window.addEventListener('load', updateLocation);
</script>

<div class="card mb-8">
    <h2 class="heading-2 mb-6">🚗 My Assignments</h2>

    <?php if ($message !== ""): ?>
        <div class="mb-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
            <p class="text-blue-700 font-semibold"><?= htmlspecialchars($message) ?></p>
        </div>
    <?php endif; ?>

    <?php if (empty($assignments)): ?>
        <p class="text-gray-500 text-center py-8">No assignments yet.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>Assignment</th>
            <th>Booking</th>
            <th>Service</th>
            <th>Passenger</th>
            <th>Pickup</th>
            <th>Dropoff</th>
            <th>Cargo (kg)</th>
            <th>Notes</th>
            <th>Booking Status</th>
            <th>Assigned At</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($assignments as $row): ?>
            <?php
            $bookingStatus = $row['booking_status'] ?? '';
            $pickupInfo = $row['pickup_label'] ?? '';
            if (isset($row['pickup_lat'], $row['pickup_lon'])) {
                $pickupInfo .= " (" . $row['pickup_lat'] . ", " . $row['pickup_lon'] . ")";
            }
            $dropInfo = $row['dropoff_label'] ?? '';
            if (isset($row['dropoff_lat'], $row['dropoff_lon'])) {
                $dropInfo .= " (" . $row['dropoff_lat'] . ", " . $row['dropoff_lon'] . ")";
            }
            $bid = (int)$row['booking_id'];
            ?>
            <tr>
                <td><?= (int)$row['assignment_id'] ?></td>
                <td><?= $bid ?></td>
                <td><?= htmlspecialchars($row['service_type']) ?></td>
                <td><?= htmlspecialchars($row['passenger_name'] ?? '') ?></td>
                <td><?= htmlspecialchars($pickupInfo) ?></td>
                <td><?= htmlspecialchars($dropInfo) ?></td>
                <td><?= htmlspecialchars($row['declared_cargo_weight_kg'] ?? '') ?></td>
                <td><?= nl2br(htmlspecialchars($row['notes'] ?? '')) ?></td>
                <td><?= htmlspecialchars($bookingStatus) ?></td>
                <td>
                    <?php
                    if ($row['assigned_at'] instanceof DateTimeInterface) {
                        echo htmlspecialchars($row['assigned_at']->format('Y-m-d H:i'));
                    }
                    ?>
                </td>
                <td>
                    <?php if ($bookingStatus === 'DISPATCHED'): ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="assignment_id" value="<?= (int)$row['assignment_id'] ?>">
                            <input type="hidden" name="decision" value="ACCEPT">
                            <button type="submit" class="btn-base btn-success">✓ Accept</button>
                        </form>
                        <form method="post" style="display:inline; margin-left:4px;">
                            <input type="hidden" name="assignment_id" value="<?= (int)$row['assignment_id'] ?>">
                            <input type="hidden" name="decision" value="REJECT">
                            <button type="submit" class="btn-base btn-danger">✗ Reject</button>
                        </form>
                    <?php else: ?>
                        &mdash;
                    <?php endif; ?>

                    <br><br>
                    <a href="contact_passenger.php?booking_id=<?= $bid ?>">Contact passenger</a>

                    <?php if ($bookingStatus === 'ACCEPTED'): ?>
                        <br>
                        <a href="review_passenger.php?booking_id=<?= $bid ?>">Review passenger</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">💬 Messages from Passengers</h3>

    <?php if (empty($messagesFromPassengers)): ?>
        <p class="text-gray-500 text-center py-8">No messages yet.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>Booking</th>
            <th>Passenger</th>
            <th>Sent At</th>
            <th>Message</th>
        </tr>
        <?php foreach ($messagesFromPassengers as $m): ?>
            <tr>
                <td><?= (int)$m['booking_id'] ?></td>
                <td><?= htmlspecialchars($m['passenger_name']) ?></td>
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

<div class="card mb-8">
    <h3 class="heading-3 mb-4">⭐ Reviews about Me</h3>

    <?php if (empty($reviewsAboutMe)): ?>
        <p class="text-gray-500 text-center py-8">No reviews yet.</p>
    <?php else: ?>
        <table class="table-modern">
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
</div>

<div class="card">
    <h3 class="heading-3 mb-4">⚡ Quick Actions</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="driver_availability.php" class="btn-base btn-outline text-center py-4">
            ⏰ Manage Availability
        </a>
        <a href="driver_history.php" class="btn-base btn-outline text-center py-4">
            📊 View Route History
        </a>
        <a href="driver_payments.php" class="btn-base btn-outline text-center py-4">
            💰 View Payments
        </a>
    </div>
</div>

</div>

</body></html>
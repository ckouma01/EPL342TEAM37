<?php
// driver_availability.php
// Show driver's approved services + availability, with links to toggle via toggle_availability.php

require_once __DIR__ . '/include/header.php';
require_login();

if (!user_has_role('DRIVER')) {
    echo "You are not a driver.";
    echo "</body></html>";
    exit;
}

$driverId = $_SESSION['user_id'];
$message  = $_GET['msg'] ?? "";   // message coming from toggle_availability.php

// --------------------------------------------------
// Load APPROVED services for this driver
// via usp_DriverServicesWithAvailability
// --------------------------------------------------
$services = [];

$sql = "{CALL dbo.usp_DriverServicesWithAvailability(?)}";
$params = [
    [$driverId, SQLSRV_PARAM_IN],
];

$stmt = sqlsrv_query($conn, $sql, $params);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $services[] = $row;
}
sqlsrv_free_stmt($stmt);
?>

<div class="card mb-8">
    <h2 class="heading-2 mb-6">⏰ My Services & Availability</h2>

    <?php if ($message !== ""): ?>
        <div class="mb-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
            <p class="text-blue-700 font-semibold"><?= htmlspecialchars($message) ?></p>
        </div>
    <?php endif; ?>

    <?php if (empty($services)): ?>
        <p class="text-gray-500 text-center py-8">You have no approved services yet.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>ID</th>
            <th>Service</th>
            <th>Plate</th>
            <th>Approval Status</th>
            <th>Current Availability</th>
            <th>Actions</th>
        </tr>

        <?php foreach ($services as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['driver_service_id']) ?></td>
                <td><?= htmlspecialchars($s['service_type']) ?></td>
                <td><?= htmlspecialchars($s['plate']) ?></td>
                <td><?= htmlspecialchars($s['approval_status']) ?></td>
                <td><?= htmlspecialchars($s['current_status'] ?? 'UNKNOWN') ?></td>
                <td>
                    <a href="toggle_availability.php?driver_service_id=<?= (int)$s['driver_service_id'] ?>&new_status=AVAILABLE" class="btn-base btn-success" style="margin-right: 4px;">
                        ✓ Available
                    </a>
                    <a href="toggle_availability.php?driver_service_id=<?= (int)$s['driver_service_id'] ?>&new_status=UNAVAILABLE" class="btn-base btn-ghost">
                        ✗ Unavailable
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</div>

</body>
</html>

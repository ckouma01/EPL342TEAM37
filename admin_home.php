<?php
// admin_home.php – System admin dashboard
require_once __DIR__ . '/include/header.php';
require_role('ADMIN');

$adminId = $_SESSION['user_id'];
$message = '';
$infoTop = $_GET['info'] ?? '';

// -------------------------------------------------
// Handle "make operator" form
// -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'make_operator') {
        $userId = (int)($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            $message = 'Please select a valid user.';
        } else {
            // Use stored procedure to grant OPERATOR role
            $sql = "{CALL dbo.usp_AdminGrantOperatorRole(?)}";
            $params = [
                [$userId, SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $err     = sqlsrv_errors();
                $message = 'Could not grant OPERATOR role: ' . ($err[0]['message'] ?? 'Unknown error');
            } else {
                $message = 'User has been granted the OPERATOR role.';
                sqlsrv_free_stmt($stmt);
            }
        }
    }
}

// -------------------------------------------------
// 1) Latest driver registrations
// -------------------------------------------------
$driverRegs = [];
$sqlRegs = "{CALL dbo.usp_AdminDriverRegistrations()}";
$stmt = sqlsrv_query($conn, $sqlRegs);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $driverRegs[] = $row;
}
sqlsrv_free_stmt($stmt);

// -------------------------------------------------
// 2) Users WITHOUT OPERATOR role
// -------------------------------------------------
$candidateOps = [];
$sqlCand = "{CALL dbo.usp_AdminListUsersWithoutOperator()}";
$stmtCand = sqlsrv_query($conn, $sqlCand);
if ($stmtCand === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtCand, SQLSRV_FETCH_ASSOC)) {
    $candidateOps[] = $row;
}
sqlsrv_free_stmt($stmtCand);

// -------------------------------------------------
// 3) Current operators
// -------------------------------------------------
$operators = [];
$sqlOps = "
    SELECT u.user_id, u.full_name, u.email, ur.since
    FROM dbo.USER_ROLE ur
    JOIN dbo.ROLE r ON r.role_id = ur.role_id
    JOIN dbo.[USER] u ON u.user_id = ur.user_id
    WHERE r.name = 'OPERATOR'
    ORDER BY u.full_name
";
$stmtOps = sqlsrv_query($conn, $sqlOps);
if ($stmtOps === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmtOps, SQLSRV_FETCH_ASSOC)) {
    $operators[] = $row;
}
sqlsrv_free_stmt($stmtOps);
?>

<div class="card mb-6 bg-gradient-to-br from-purple-50 to-purple-100 border-2 border-purple-200">
    <h2 class="heading-2 mb-2">⚙️ Admin Dashboard</h2>
    <p class="body-text">Logged in as: <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></strong></p>
</div>

<?php if ($infoTop !== ''): ?>
    <div class="mb-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
        <p class="text-blue-700"><?= htmlspecialchars($infoTop) ?></p>
    </div>
<?php endif; ?>

<?php if ($message !== ''): ?>
    <div class="mb-4 p-4 bg-blue-50 border-l-4 border-blue-500 rounded">
        <p class="text-blue-700 font-semibold"><?= htmlspecialchars($message) ?></p>
    </div>
<?php endif; ?>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">🧭 System Navigation</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <a href="passenger_home.php" class="btn-base btn-ghost justify-start">🏠 Passenger Home</a>
        <a href="operator_dashboard.php" class="btn-base btn-ghost justify-start">🎛️ Operator Dashboard</a>
        <a href="review_driver.php" class="btn-base btn-ghost justify-start">👨‍✈️ Review Drivers</a>
        <a href="review_passenger.php" class="btn-base btn-ghost justify-start">👥 Review Passengers</a>
        <a href="service_types.php" class="btn-base btn-ghost justify-start">🚕 Service Types</a>
        <a href="vehicle_standards.php" class="btn-base btn-ghost justify-start">🚗 Vehicle Standards</a>
        <a href="reviews_drivers.php" class="btn-base btn-ghost justify-start">⭐ Driver Reviews</a>
    </div>
</div>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">👤 Create / Promote Operator Account</h3>

    <p class="body-text mb-4">
        Admins can grant the <strong>OPERATOR</strong> role to any existing user.
        This gives them access to the Operator Dashboard and review functions.
    </p>

    <?php if (empty($candidateOps)): ?>
        <p class="text-gray-500 italic">All users already have the OPERATOR role; no candidates available.</p>
    <?php else: ?>
        <form method="post" class="space-y-4">
        <input type="hidden" name="action" value="make_operator">

            <div>
                <label for="operatorSearch">
                    Search by email (or name):
                </label>
                <input type="text" id="operatorSearch" onkeyup="filterOperatorOptions()"
                       placeholder="type part of email..." class="input-base">
            </div>

            <div>
                <label for="operatorUserSelect">Select user:</label>
                <select name="user_id" id="operatorUserSelect" required class="input-base">
                <option value="">-- choose user --</option>
                <?php foreach ($candidateOps as $u): ?>
                    <option value="<?= (int)$u['user_id'] ?>">
                        <?= htmlspecialchars($u['full_name']) ?>
                        (<?= htmlspecialchars($u['email']) ?>)
                    </option>
                <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-base btn-primary">Grant OPERATOR role</button>
        </form>
    <?php endif; ?>
</div>

<div class="card mb-8">
    <h3 class="heading-3 mb-4">👥 Existing Operators</h3>

    <?php if (empty($operators)): ?>
        <p class="text-gray-500 text-center py-8">No operators defined yet.</p>
    <?php else: ?>
        <table class="table-modern">
        <tr>
            <th>User ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Since</th>
        </tr>
        <?php foreach ($operators as $op): ?>
            <tr>
                <td><?= (int)$op['user_id'] ?></td>
                <td><?= htmlspecialchars($op['full_name']) ?></td>
                <td><?= htmlspecialchars($op['email']) ?></td>
                <td>
                    <?php if ($op['since'] instanceof DateTimeInterface): ?>
                        <?= htmlspecialchars($op['since']->format('Y-m-d H:i')) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</div>

<script>
// Simple client-side filter for the operator select box
function filterOperatorOptions() {
    var input  = document.getElementById('operatorSearch');
    var filter = input.value.toLowerCase();
    var select = document.getElementById('operatorUserSelect');

    for (var i = 0; i < select.options.length; i++) {
        var opt = select.options[i];

        // keep the placeholder option always visible
        if (opt.value === '') {
            opt.style.display = '';
            continue;
        }

        var text = opt.text.toLowerCase(); // includes name + email
        if (text.indexOf(filter) !== -1) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    }
}
</script>

</body></html>

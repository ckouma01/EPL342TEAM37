<?php
// admin_reports.php
require_once __DIR__ . '/include/header.php';
// Allow both admins and operators to access reports
if (!user_has_role('ADMIN') && !user_has_role('OPERATOR')) {
    die('Access denied. Only administrators and operators can view reports.');
}

$reportType = $_GET['report'] ?? 'booking_count';
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$serviceTypeId = $_GET['service_type_id'] ?? null;
$groupBy = $_GET['group_by'] ?? 'DAY';

$reportData = [];
$reportGenerated = false;

// Load service types for filter
$serviceTypes = [];
$stmt = sqlsrv_query($conn, "SELECT service_type_id, name, code FROM dbo.SERVICE_TYPE WHERE active = 1");
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $serviceTypes[] = $row;
}
sqlsrv_free_stmt($stmt);

// Generate report if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['generate'])) {
    $reportGenerated = true;
    
    switch ($reportType) {
        case 'booking_count':
            $sql = "{CALL dbo.usp_ReportBookingCount(?, ?, ?, ?, ?)}";
            $params = [
                [$startDate, SQLSRV_PARAM_IN],
                [$endDate, SQLSRV_PARAM_IN],
                [$serviceTypeId, SQLSRV_PARAM_IN],
                [null, SQLSRV_PARAM_IN],  // geofence_id
                [$groupBy, SQLSRV_PARAM_IN],
            ];
            break;
            
        case 'service_distribution':
            $sql = "{CALL dbo.usp_ReportServiceTypeDistribution(?, ?)}";
            $params = [
                [$startDate, SQLSRV_PARAM_IN],
                [$endDate, SQLSRV_PARAM_IN],
            ];
            break;
            
        case 'peak_activity':
            $sql = "{CALL dbo.usp_ReportPeakActivity(?)}";
            $params = [[10, SQLSRV_PARAM_IN]];
            break;
            
        case 'avg_cost':
            $sql = "{CALL dbo.usp_ReportAverageCost(?, ?)}";
            $params = [
                [$startDate, SQLSRV_PARAM_IN],
                [$endDate, SQLSRV_PARAM_IN],
            ];
            break;
            
        case 'cost_extremes':
            $sql = "{CALL dbo.usp_ReportCostExtremes(?, ?, ?)}";
            $params = [
                [$startDate, SQLSRV_PARAM_IN],
                [$endDate, SQLSRV_PARAM_IN],
                [10, SQLSRV_PARAM_IN],
            ];
            break;
            
        case 'driver_performance':
            $sql = "{CALL dbo.usp_ReportDriverPerformance(?, ?, ?)}";
            $params = [
                [$startDate, SQLSRV_PARAM_IN],
                [$endDate, SQLSRV_PARAM_IN],
                [5, SQLSRV_PARAM_IN],
            ];
            break;
            
        case 'driver_earnings':
            $sql = "{CALL dbo.usp_ReportDriverEarnings(?, ?)}";
            $params = [
                [null, SQLSRV_PARAM_IN],
                [date('Y'), SQLSRV_PARAM_IN],
            ];
            break;
            
        default:
            $sql = null;
    }
    
    if ($sql) {
        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt !== false) {
            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                $reportData[] = $row;
            }
            sqlsrv_free_stmt($stmt);
        }
    }
}
?>

<h2>📊 Reports & Analytics</h2>

<div style="border:1px solid #ccc; padding:20px; background:#f8f9fa; margin-bottom:20px;">
    <h3>Select Report Type</h3>
    <form method="get" style="margin-bottom:20px;">
        <label><strong>Report Type:</strong><br>
            <select name="report" onchange="this.form.submit()" style="padding:5px; min-width:300px;">
                <optgroup label="Booking Statistics">
                    <option value="booking_count" <?= $reportType === 'booking_count' ? 'selected' : '' ?>>Booking Count Analysis</option>
                    <option value="service_distribution" <?= $reportType === 'service_distribution' ? 'selected' : '' ?>>Service Type Distribution</option>
                    <option value="peak_activity" <?= $reportType === 'peak_activity' ? 'selected' : '' ?>>Peak Activity Periods</option>
                </optgroup>
                <optgroup label="Cost Analysis">
                    <option value="avg_cost" <?= $reportType === 'avg_cost' ? 'selected' : '' ?>>Average Cost by Service</option>
                    <option value="cost_extremes" <?= $reportType === 'cost_extremes' ? 'selected' : '' ?>>Highest/Lowest Cost Bookings</option>
                </optgroup>
                <optgroup label="Driver Reports">
                    <option value="driver_performance" <?= $reportType === 'driver_performance' ? 'selected' : '' ?>>Driver Performance</option>
                    <option value="driver_earnings" <?= $reportType === 'driver_earnings' ? 'selected' : '' ?>>Driver Earnings</option>
                </optgroup>
            </select>
        </label>
    </form>
    
    <h3>Filters</h3>
    <form method="get">
        <input type="hidden" name="report" value="<?= htmlspecialchars($reportType) ?>">
        <input type="hidden" name="generate" value="1">
        
        <?php if (in_array($reportType, ['booking_count', 'service_distribution', 'avg_cost', 'cost_extremes', 'driver_performance'])): ?>
        <label>Start Date:
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>">
        </label>
        
        <label>End Date:
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>">
        </label>
        <?php endif; ?>
        
        <?php if ($reportType === 'booking_count'): ?>
        <label>Service Type:
            <select name="service_type_id">
                <option value="">All Services</option>
                <?php foreach ($serviceTypes as $st): ?>
                    <option value="<?= $st['service_type_id'] ?>" <?= $serviceTypeId == $st['service_type_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($st['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <label>Group By:
            <select name="group_by">
                <option value="DAY" <?= $groupBy === 'DAY' ? 'selected' : '' ?>>Daily</option>
                <option value="WEEK" <?= $groupBy === 'WEEK' ? 'selected' : '' ?>>Weekly</option>
                <option value="MONTH" <?= $groupBy === 'MONTH' ? 'selected' : '' ?>>Monthly</option>
                <option value="QUARTER" <?= $groupBy === 'QUARTER' ? 'selected' : '' ?>>Quarterly</option>
                <option value="YEAR" <?= $groupBy === 'YEAR' ? 'selected' : '' ?>>Yearly</option>
            </select>
        </label>
        <?php endif; ?>
        
        <br><br>
        <button type="submit" style="background:#007bff; color:white; padding:10px 20px; border:none; cursor:pointer;">
            📊 Generate Report
        </button>
    </form>
</div>

<?php if ($reportGenerated && !empty($reportData)): ?>
<div style="border:1px solid #28a745; padding:20px; background:#d4edda;">
    <h3>Report Results</h3>
    <table border="1" cellpadding="8" style="width:100%; border-collapse:collapse; background:white;">
        <thead style="background:#343a40; color:white;">
            <tr>
                <?php foreach (array_keys($reportData[0]) as $header): ?>
                    <th><?= htmlspecialchars(ucwords(str_replace('_', ' ', $header))) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportData as $row): ?>
                <tr>
                    <?php foreach ($row as $key => $value): ?>
    <td>
        <?php 
        if ($value === null) {
            echo '-';
        } elseif ($value instanceof DateTime) {
            echo htmlspecialchars($value->format('Y-m-d H:i'));
        } elseif (is_numeric($value) && in_array($key, ['avg_rating', 'min_rating', 'max_rating'])) {
            echo number_format($value, 2);
        } elseif (is_numeric($value) && strpos($key, 'cost') !== false) {
            echo '€' . number_format($value, 2);
        } elseif (is_numeric($value) && strpos($key, 'amount') !== false) {
            echo '€' . number_format($value, 2);
        } elseif (is_numeric($value) && strpos($key, 'percentage') !== false) {
            echo number_format($value, 1) . '%';
        } else {
            echo htmlspecialchars($value);
        }
        ?>
    </td>
<?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><strong>Total Records:</strong> <?= count($reportData) ?></p>
</div>
<?php elseif ($reportGenerated): ?>
<p style="color:#856404; background:#fff3cd; padding:15px; border:1px solid #ffc107;">
    ⚠️ No data found for the selected filters.
</p>
<?php endif; ?>

</body></html>
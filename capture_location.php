<?php
// capture_location.php
session_start();
require_once __DIR__ . '/include/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$message = '';
$success = false;

// Handle location submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = trim($_POST['lat'] ?? '');
    $lon = trim($_POST['lon'] ?? '');

    if ($lat !== '' && $lon !== '') {
        // Save location
        $sql = "{CALL dbo.usp_DriverUpdateLocation(?, ?, ?)}";
        $params = [
            [$userId, SQLSRV_PARAM_IN],
            [$lat, SQLSRV_PARAM_IN],
            [$lon, SQLSRV_PARAM_IN]
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);
        if ($stmt === false) {
            $message = "Could not save location: " . print_r(sqlsrv_errors(), true);
        } else {
            sqlsrv_free_stmt($stmt);
            $success = true;
            
            // Redirect to driver home after 1 second
            header('Refresh: 1; URL=driver_home.php');
            $message = "Location saved! Redirecting...";
        }
    } else {
        $message = "Location not available. Redirecting anyway...";
        header('Refresh: 2; URL=driver_home.php');
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Getting Your Location</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            text-align: center;
        }
        .loader {
            border: 8px solid #f3f3f3;
            border-top: 8px solid #3498db;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .success {
            color: green;
            font-weight: bold;
        }
        .error {
            color: red;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h2>📍 Getting Your Location</h2>
    
    <?php if ($message !== ''): ?>
        <p class="<?= $success ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php else: ?>
        <div class="loader"></div>
        <p id="status">Requesting location access...</p>
        
        <form id="locationForm" method="post" style="display:none;">
            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lon" id="lon">
        </form>

        <p style="margin-top: 30px; font-size: 0.9em; color: #666;">
            Please allow location access when prompted by your browser.
        </p>

        <p>
            <a href="driver_home.php">Skip and continue without location</a>
        </p>
    <?php endif; ?>

    <script>
        // Only run if we haven't already submitted
        <?php if ($message === ''): ?>
        
        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    // Success - got location
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    
                    document.getElementById('status').textContent = 
                        `Location obtained: ${lat.toFixed(6)}, ${lon.toFixed(6)}`;
                    
                    // Fill form and submit
                    document.getElementById('lat').value = lat;
                    document.getElementById('lon').value = lon;
                    document.getElementById('locationForm').submit();
                },
                function(error) {
                    // Error getting location
                    let errorMsg = 'Could not get location: ';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMsg += "Permission denied. Please enable location access.";
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMsg += "Location unavailable.";
                            break;
                        case error.TIMEOUT:
                            errorMsg += "Request timeout.";
                            break;
                        default:
                            errorMsg += "Unknown error.";
                    }
                    
                    document.getElementById('status').innerHTML = 
                        `<span style="color: red;">${errorMsg}</span><br><br>` +
                        `<a href="driver_home.php" style="font-size: 1.1em;">Continue to dashboard</a>`;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        } else {
            document.getElementById('status').innerHTML = 
                '<span style="color: red;">Geolocation not supported by browser.</span><br><br>' +
                '<a href="driver_home.php">Continue to dashboard</a>';
        }
        
        <?php endif; ?>
    </script>
</body>
</html>
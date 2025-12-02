<?php
// track_ride.php
require_once __DIR__ . '/include/header.php';
require_role('PASSENGER');

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($bookingId <= 0) {
    echo "<p>Invalid booking id.</p>";
    echo "</body></html>";
    exit;
}

/* ---------------------------------------------------------
   Load booking + route (BOOKING_LEG + LOCATION labels)
---------------------------------------------------------- */
$routeRows = [];
$sql = "
SELECT
    bl.seq_no,
    p.label AS pickup_label,
    p.lat   AS pickup_lat,
    p.lon   AS pickup_lon,
    d.label AS dropoff_label,
    d.lat   AS dropoff_lat,
    d.lon   AS dropoff_lon,
    gf1.name AS pickup_geofence_name,
    gf2.name AS dropoff_geofence_name,
    br.code AS bridge_code,
    br.lat  AS bridge_lat,
    br.lon  AS bridge_lon
FROM dbo.BOOKING_LEG bl
JOIN dbo.LOCATION p ON bl.pickup_location_id = p.location_id
JOIN dbo.LOCATION d ON bl.dropoff_location_id = d.location_id
LEFT JOIN dbo.GEOFENCE gf1 ON bl.pickup_geofence_id = gf1.geofence_id
LEFT JOIN dbo.GEOFENCE gf2 ON bl.dropoff_geofence_id = gf2.geofence_id
LEFT JOIN dbo.BRIDGE br ON bl.bridge_id = br.bridge_id
WHERE bl.booking_id = ?
ORDER BY bl.seq_no;
";
$stmt = sqlsrv_query($conn, $sql, [[$bookingId, SQLSRV_PARAM_IN]]);
if ($stmt !== false) {
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $routeRows[] = $row;
    }
    sqlsrv_free_stmt($stmt);
}

/* ---------------------------------------------------------
   Call SP: get latest driver location
---------------------------------------------------------- */
$driverLoc = null;

$sql = "{CALL dbo.usp_GetDriverLatestLocationForBooking(?)}";
$stmt = sqlsrv_query($conn, $sql, [[$bookingId, SQLSRV_PARAM_IN]]);

if ($stmt !== false) {
    $driverLoc = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
}
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/osrh/assets/js/map-helper.js"></script>

<div class="card mb-8">
    <h2 class="heading-2 mb-6">🗺️ Track Ride – Booking #<?= htmlspecialchars($bookingId) ?></h2>

    <!-- Driver Location Card -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Driver Info -->
        <div class="card bg-gradient-to-br from-green-50 to-green-100 border-2 border-green-200">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-green-500 rounded-full flex items-center justify-center text-2xl">
                    🚗
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 text-lg">Driver Location</h3>
                    <?php if ($driverLoc && $driverLoc['lat'] !== null): ?>
                        <p class="text-sm text-gray-600">
                            Last updated: <?= htmlspecialchars($driverLoc['last_update']->format('H:i:s')) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($driverLoc && $driverLoc['lat'] !== null): ?>
                <div id="driverLocationMap" style="height: 250px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"></div>
                <div class="bg-white p-3 rounded-lg">
                    <p class="text-xs text-gray-500 mb-1">Coordinates:</p>
                    <p class="text-sm font-mono text-gray-700">
                        <?= htmlspecialchars(number_format($driverLoc['lat'], 6)) ?>, 
                        <?= htmlspecialchars(number_format($driverLoc['lon'], 6)) ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="bg-white p-6 rounded-lg text-center">
                    <div class="text-4xl mb-2">📍</div>
                    <p class="text-gray-600">No driver location available yet.</p>
                    <p class="text-sm text-gray-500 mt-2">Waiting for driver to update location...</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Auto-refresh Info -->
        <div class="card bg-gradient-to-br from-blue-50 to-blue-100 border-2 border-blue-200">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center text-2xl">
                    🔄
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800 text-lg">Live Tracking</h3>
                    <p class="text-sm text-gray-600">Real-time updates</p>
                </div>
            </div>
            
            <div class="bg-white p-4 rounded-lg mb-4">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <span class="text-lg">⏱️</span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800">Auto-refresh</p>
                        <p class="text-xs text-gray-600">Every 10 seconds</p>
                    </div>
                </div>
                <div id="refreshCountdown" class="text-center">
                    <div class="text-2xl font-bold text-blue-600" id="countdownNumber">10</div>
                    <div class="text-xs text-gray-500">seconds until refresh</div>
                    <div class="mt-2 bg-gray-200 rounded-full h-2 overflow-hidden">
                        <div id="progressBar" class="bg-blue-500 h-full transition-all duration-1000" style="width: 100%;"></div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-white p-3 rounded-lg text-center">
                    <div class="text-2xl mb-1">🗺️</div>
                    <p class="text-xs text-gray-600">Live Map</p>
                </div>
                <div class="bg-white p-3 rounded-lg text-center">
                    <div class="text-2xl mb-1">📍</div>
                    <p class="text-xs text-gray-600">GPS Tracking</p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($driverLoc && $driverLoc['lat'] !== null): ?>
        <script>
            // Countdown timer
            let countdown = 10;
            const countdownElement = document.getElementById('countdownNumber');
            const progressBar = document.getElementById('progressBar');
            
            const timer = setInterval(function() {
                countdown--;
                if (countdownElement) {
                    countdownElement.textContent = countdown;
                }
                if (progressBar) {
                    progressBar.style.width = (countdown / 10 * 100) + '%';
                }
                
                if (countdown <= 0) {
                    location.reload();
                }
            }, 1000);
            
            // Initialize driver location map
            window.addEventListener('load', function() {
                const driverMap = L.map('driverLocationMap').setView([<?= $driverLoc['lat'] ?>, <?= $driverLoc['lon'] ?>], 15);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(driverMap);
                
                // Add pulsing driver marker
                const driverIcon = L.divIcon({
                    className: 'custom-map-marker',
                    html: '<div style="font-size: 2.5rem; text-align: center; animation: pulse 2s infinite; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">🚗</div>',
                    iconSize: [50, 50],
                    iconAnchor: [25, 50]
                });
                
                const driverMarker = L.marker([<?= $driverLoc['lat'] ?>, <?= $driverLoc['lon'] ?>], { icon: driverIcon })
                    .addTo(driverMap)
                    .bindPopup('<b>🚗 Driver</b><br>Current Location<br><small>Updated: <?= htmlspecialchars($driverLoc['last_update']->format('H:i:s')) ?></small>')
                    .openPopup();
                
                // Add accuracy circle
                L.circle([<?= $driverLoc['lat'] ?>, <?= $driverLoc['lon'] ?>], {
                    radius: 50,
                    color: '#10b981',
                    fillColor: '#10b981',
                    fillOpacity: 0.1,
                    weight: 2
                }).addTo(driverMap);
            });
        </script>
    <?php endif; ?>

    <!-- Live Map -->
    <div class="mb-6">
        <h3 class="heading-3 mb-4">🗺️ Live Route Map</h3>
        <div id="trackingMap" style="height: 500px; border-radius: 0.75rem; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);"></div>
    </div>
</div>

<!-- Route Details Table -->
<div class="card mb-8">
    <h3 class="heading-3 mb-4">📋 Route Details</h3>

    <?php if (empty($routeRows)): ?>
        <p class="text-gray-500 text-center py-8">No route data available.</p>
    <?php else: ?>
        <table class="table-modern">
            <tr>
                <th>Leg</th>
                <th>From</th>
                <th>To</th>
                <th>Pickup Geofence</th>
                <th>Dropoff Geofence</th>
                <th>Bridge</th>
            </tr>
            <?php foreach ($routeRows as $r): ?>
                <tr>
                    <td><?= (int)$r['seq_no'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($r['pickup_label']) ?></strong><br>
                        <span class="text-sm text-gray-600">
                            <?= htmlspecialchars(number_format($r['pickup_lat'], 6)) ?>, 
                            <?= htmlspecialchars(number_format($r['pickup_lon'], 6)) ?>
                        </span>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($r['dropoff_label']) ?></strong><br>
                        <span class="text-sm text-gray-600">
                            <?= htmlspecialchars(number_format($r['dropoff_lat'], 6)) ?>, 
                            <?= htmlspecialchars(number_format($r['dropoff_lon'], 6)) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($r['pickup_geofence_name'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($r['dropoff_geofence_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($r['bridge_code']): ?>
                            <?= htmlspecialchars($r['bridge_code']) ?><br>
                            <span class="text-sm text-gray-600">
                                <?= htmlspecialchars(number_format($r['bridge_lat'], 6)) ?>, 
                                <?= htmlspecialchars(number_format($r['bridge_lon'], 6)) ?>
                            </span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

</div>

<script>
// Initialize tracking map
window.addEventListener('load', function() {
    <?php if (!empty($routeRows)): ?>
    
    // Prepare route data
    const routeData = {
        pickup: {
            lat: <?= $routeRows[0]['pickup_lat'] ?>,
            lon: <?= $routeRows[0]['pickup_lon'] ?>,
            label: '<?= addslashes($routeRows[0]['pickup_label']) ?>'
        },
        dropoff: {
            lat: <?= $routeRows[count($routeRows)-1]['dropoff_lat'] ?>,
            lon: <?= $routeRows[count($routeRows)-1]['dropoff_lon'] ?>,
            label: '<?= addslashes($routeRows[count($routeRows)-1]['dropoff_label']) ?>'
        },
        waypoints: [
            <?php 
            // Add intermediate stops
            for ($i = 0; $i < count($routeRows) - 1; $i++) {
                echo "{";
                echo "lat: " . $routeRows[$i]['dropoff_lat'] . ",";
                echo "lon: " . $routeRows[$i]['dropoff_lon'] . ",";
                echo "label: '" . addslashes($routeRows[$i]['dropoff_label']) . "'";
                echo "},";
            }
            ?>
        ]
    };
    
    // Create map
    const map = L.map('trackingMap');
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    // Collect all points for bounds
    const allPoints = [];
    
    // Add pickup marker
    const pickupIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="font-size: 2.5rem; text-align: center; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">🟢</div>',
        iconSize: [50, 50],
        iconAnchor: [25, 50]
    });
    L.marker([routeData.pickup.lat, routeData.pickup.lon], { icon: pickupIcon })
        .addTo(map)
        .bindPopup('<b>🟢 Pickup</b><br>' + routeData.pickup.label);
    allPoints.push([routeData.pickup.lat, routeData.pickup.lon]);
    
    // Add waypoint markers
    routeData.waypoints.forEach((waypoint, index) => {
        if (waypoint.lat && waypoint.lon) {
            const waypointIcon = L.divIcon({
                className: 'custom-map-marker',
                html: `<div style="font-size: 1.5rem; text-align: center; background: white; border-radius: 50%; width: 35px; height: 35px; line-height: 35px; border: 3px solid #3b82f6; font-weight: bold; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">${index + 1}</div>`,
                iconSize: [35, 35],
                iconAnchor: [17.5, 35]
            });
            L.marker([waypoint.lat, waypoint.lon], { icon: waypointIcon })
                .addTo(map)
                .bindPopup(`<b>Stop ${index + 1}</b><br>${waypoint.label}`);
            allPoints.push([waypoint.lat, waypoint.lon]);
        }
    });
    
    // Add dropoff marker
    const dropoffIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="font-size: 2.5rem; text-align: center; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">🔴</div>',
        iconSize: [50, 50],
        iconAnchor: [25, 50]
    });
    L.marker([routeData.dropoff.lat, routeData.dropoff.lon], { icon: dropoffIcon })
        .addTo(map)
        .bindPopup('<b>🔴 Dropoff</b><br>' + routeData.dropoff.label);
    allPoints.push([routeData.dropoff.lat, routeData.dropoff.lon]);
    
    // Add driver location if available
    <?php if ($driverLoc && $driverLoc['lat'] !== null): ?>
    const driverIcon = L.divIcon({
        className: 'custom-map-marker',
        html: '<div style="font-size: 2.5rem; text-align: center; animation: pulse 2s infinite; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));">🚗</div>',
        iconSize: [50, 50],
        iconAnchor: [25, 50]
    });
    L.marker([<?= $driverLoc['lat'] ?>, <?= $driverLoc['lon'] ?>], { icon: driverIcon })
        .addTo(map)
        .bindPopup('<b>🚗 Driver</b><br>Current Location')
        .openPopup();
    allPoints.push([<?= $driverLoc['lat'] ?>, <?= $driverLoc['lon'] ?>]);
    <?php endif; ?>
    
    // Draw route line
    L.polyline(allPoints, {
        color: '#3b82f6',
        weight: 5,
        opacity: 0.7,
        dashArray: '10, 10',
        lineJoin: 'round'
    }).addTo(map);
    
    // Fit bounds to show all markers
    const bounds = L.latLngBounds(allPoints);
    map.fitBounds(bounds, { padding: [50, 50] });
    
    <?php endif; ?>
});

// Add pulse animation for driver marker
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
            opacity: 1;
        }
        50% {
            transform: scale(1.1);
            opacity: 0.8;
        }
    }
`;
document.head.appendChild(style);
</script>

</body></html>
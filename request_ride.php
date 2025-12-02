<?php
// request_ride.php
require_once __DIR__ . '/include/header.php';
require_role('PASSENGER');

$userId  = $_SESSION['user_id'];
$message = '';

// Load service types
$serviceTypes = [];
$stStmt = sqlsrv_query($conn, "{CALL dbo.usp_GetServiceTypesActive}");
if ($stStmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stStmt, SQLSRV_FETCH_ASSOC)) {
    $serviceTypes[] = $row;
}
sqlsrv_free_stmt($stStmt);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_type_id = (int)($_POST['service_type_id'] ?? 0);
    $service_code = trim($_POST['service_code'] ?? '');

    $pickup_lat  = trim($_POST['pickup_lat']  ?? '');
    $pickup_lon  = trim($_POST['pickup_lon']  ?? '');
    $drop_lat    = trim($_POST['drop_lat']    ?? '');
    $drop_lon    = trim($_POST['drop_lon']    ?? '');
    
    $cargo_weight = trim($_POST['declared_cargo_weight_kg'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');

    // Basic validation
    if ($service_type_id <= 0) {
        $message = 'Please choose a service type.';
    } elseif ($pickup_lat === '' || $pickup_lon === '' || $drop_lat === '' || $drop_lon === '') {
        $message = 'Please enter pickup and dropoff coordinates.';
    } elseif (!is_numeric($pickup_lat) || !is_numeric($pickup_lon) ||
              !is_numeric($drop_lat) || !is_numeric($drop_lon)) {
        $message = 'Coordinates must be numeric.';
    } else {
        
        // Format coordinates
        $pickup_lat = str_replace(',', '.', $pickup_lat);
        $pickup_lon = str_replace(',', '.', $pickup_lon);
        $drop_lat = str_replace(',', '.', $drop_lat);
        $drop_lon = str_replace(',', '.', $drop_lon);
        
        $pickup_lat = sprintf('%.6f', (float)$pickup_lat);
        $pickup_lon = sprintf('%.6f', (float)$pickup_lon);
        $drop_lat = sprintf('%.6f', (float)$drop_lat);
        $drop_lon = sprintf('%.6f', (float)$drop_lon);

        if ($cargo_weight === '') {
            $cargo_weight = null;
        }

        // ================================================
        // INTERMEDIATE STOP RIDE - Use usp_CreateBookingWithLegs
        // ================================================
        if ($service_code === 'RIDE_INT') {
            
            $a_label = trim($_POST['a_label'] ?? 'Pickup');
            $o_label = trim($_POST['o_label'] ?? 'Dropoff');
            
            // Get waypoints (optional)
            $v1_label = trim($_POST['v1_label'] ?? '');
            $v1_lat = trim($_POST['v1_lat'] ?? '');
            $v1_lon = trim($_POST['v1_lon'] ?? '');
            
            $v2_label = trim($_POST['v2_label'] ?? '');
            $v2_lat = trim($_POST['v2_lat'] ?? '');
            $v2_lon = trim($_POST['v2_lon'] ?? '');
            
            $v3_label = trim($_POST['v3_label'] ?? '');
            $v3_lat = trim($_POST['v3_lat'] ?? '');
            $v3_lon = trim($_POST['v3_lon'] ?? '');
            
            // Format waypoints
            if ($v1_lat !== '' && $v1_lon !== '') {
                $v1_lat = str_replace(',', '.', $v1_lat);
                $v1_lon = str_replace(',', '.', $v1_lon);
                $v1_lat = sprintf('%.6f', (float)$v1_lat);
                $v1_lon = sprintf('%.6f', (float)$v1_lon);
            } else {
                $v1_label = null;
                $v1_lat = null;
                $v1_lon = null;
            }
            
            if ($v2_lat !== '' && $v2_lon !== '') {
                $v2_lat = str_replace(',', '.', $v2_lat);
                $v2_lon = str_replace(',', '.', $v2_lon);
                $v2_lat = sprintf('%.6f', (float)$v2_lat);
                $v2_lon = sprintf('%.6f', (float)$v2_lon);
            } else {
                $v2_label = null;
                $v2_lat = null;
                $v2_lon = null;
            }
            
            if ($v3_lat !== '' && $v3_lon !== '') {
                $v3_lat = str_replace(',', '.', $v3_lat);
                $v3_lon = str_replace(',', '.', $v3_lon);
                $v3_lat = sprintf('%.6f', (float)$v3_lat);
                $v3_lon = sprintf('%.6f', (float)$v3_lon);
            } else {
                $v3_label = null;
                $v3_lat = null;
                $v3_lon = null;
            }
            
            // Call usp_CreateBookingWithLegs
            $sql = "{CALL dbo.usp_CreateBookingWithLegs(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)}";
            $params = [
                [$userId, SQLSRV_PARAM_IN],
                [$service_type_id, SQLSRV_PARAM_IN],
                [$a_label, SQLSRV_PARAM_IN],
                [$pickup_lat, SQLSRV_PARAM_IN],
                [$pickup_lon, SQLSRV_PARAM_IN],
                [$v1_label, SQLSRV_PARAM_IN],
                [$v1_lat, SQLSRV_PARAM_IN],
                [$v1_lon, SQLSRV_PARAM_IN],
                [$v2_label, SQLSRV_PARAM_IN],
                [$v2_lat, SQLSRV_PARAM_IN],
                [$v2_lon, SQLSRV_PARAM_IN],
                [$v3_label, SQLSRV_PARAM_IN],
                [$v3_lat, SQLSRV_PARAM_IN],
                [$v3_lon, SQLSRV_PARAM_IN],
                [$o_label, SQLSRV_PARAM_IN],
                [$drop_lat, SQLSRV_PARAM_IN],
                [$drop_lon, SQLSRV_PARAM_IN],
            ];
            
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $errors = sqlsrv_errors();
                $message = 'Could not create booking: ' . ($errors[0]['message'] ?? 'Unknown error');
            } else {
                sqlsrv_free_stmt($stmt);
                header('Location: passenger_home.php?info=Booking+created');
                exit;
            }
            
        } else {
            // ================================================
            // ALL OTHER SERVICES - Use usp_CreateBookingSimple
            // ================================================
            
            // Insert pickup location
            $pickupLocationId = null;
            $sql = "INSERT INTO dbo.LOCATION (label, lat, lon) OUTPUT INSERTED.location_id VALUES (?, ?, ?)";
            $params = [
                ['Pickup for user ' . $userId, SQLSRV_PARAM_IN],
                [$pickup_lat, SQLSRV_PARAM_IN],
                [$pickup_lon, SQLSRV_PARAM_IN],
            ];
            $stmt = sqlsrv_query($conn, $sql, $params);
            if ($stmt === false) {
                $errors = sqlsrv_errors();
                $message = 'Could not save pickup location: ' . ($errors[0]['message'] ?? 'Unknown error');
            } else {
                $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
                sqlsrv_free_stmt($stmt);
                $pickupLocationId = $row['location_id'] ?? null;
            }

            // Insert dropoff location
            $dropoffLocationId = null;
            if ($pickupLocationId !== null && $message === '') {
                $sql = "INSERT INTO dbo.LOCATION (label, lat, lon) OUTPUT INSERTED.location_id VALUES (?, ?, ?)";
                $params = [
                    ['Dropoff for user ' . $userId, SQLSRV_PARAM_IN],
                    [$drop_lat, SQLSRV_PARAM_IN],
                    [$drop_lon, SQLSRV_PARAM_IN],
                ];
                $stmt = sqlsrv_query($conn, $sql, $params);
                if ($stmt === false) {
                    $errors = sqlsrv_errors();
                    $message = 'Could not save dropoff location: ' . ($errors[0]['message'] ?? 'Unknown error');
                } else {
                    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
                    sqlsrv_free_stmt($stmt);
                    $dropoffLocationId = $row['location_id'] ?? null;
                }
            }

            // Create booking
            if ($pickupLocationId !== null && $dropoffLocationId !== null && $message === '') {
                $newBookingId = 0;
                $sql = "{CALL dbo.usp_CreateBookingSimple(?, ?, ?, ?, ?, ?, ?)}";
                $params = [
                    [$userId, SQLSRV_PARAM_IN],
                    [$service_type_id, SQLSRV_PARAM_IN],
                    [$pickupLocationId, SQLSRV_PARAM_IN],
                    [$dropoffLocationId, SQLSRV_PARAM_IN],
                    [$cargo_weight, SQLSRV_PARAM_IN],
                    [$notes, SQLSRV_PARAM_IN],
                    [&$newBookingId, SQLSRV_PARAM_OUT],
                ];

                $stmt = sqlsrv_query($conn, $sql, $params);
                if ($stmt === false) {
                    $errors = sqlsrv_errors();
                    $message = 'Could not create booking: ' . ($errors[0]['message'] ?? 'Unknown error');
                } else {
                    sqlsrv_free_stmt($stmt);
                    header('Location: passenger_home.php?info=Booking+created');
                    exit;
                }
            }
        }
    }
}
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/osrh/assets/js/map-helper.js"></script>

<div class="card mb-8">
    <h2 class="heading-2 mb-6">🚕 Request a Ride</h2>

    <?php if ($message !== ''): ?>
        <div class="mb-4 p-4 bg-red-50 border-l-4 border-red-500 rounded">
            <p class="text-red-700 font-semibold"><?= htmlspecialchars($message) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" id="rideForm" class="space-y-4">
        <div class="mb-6">
            <label for="serviceType" class="block mb-2 font-semibold text-gray-800">Service Type</label>
            <select name="service_type_id" id="serviceType" required onchange="toggleIntermediateFields()" class="input-base">
                <option value="">-- Select Service Type --</option>
                <?php foreach ($serviceTypes as $st): ?>
                    <option value="<?= (int)$st['service_type_id'] ?>" data-code="<?= htmlspecialchars($st['code']) ?>">
                        <?= htmlspecialchars($st['name']) ?> (<?= htmlspecialchars($st['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="service_code" id="serviceCode">
        </div>

        <!-- Pickup Location -->
        <div class="card bg-green-50 border-2 border-green-200 mb-6">
            <h3 class="heading-3 mb-4">🟢 Pickup Location (A)</h3>
            <div id="pickupLabelSection" style="display:none;" class="mb-4">
                <label for="a_label">Location Label</label>
                <input type="text" name="a_label" id="a_label" placeholder="e.g., Home, Office" class="input-base">
            </div>
            
            <div class="mb-4">
                <div id="pickupMap" style="height: 300px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                <p class="text-sm text-gray-600 mb-2">📍 Click on the map or drag the marker to set pickup location</p>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="pickup_lat">Latitude</label>
                    <input type="number" step="0.000001" name="pickup_lat" id="pickup_lat" required class="input-base" readonly>
                </div>
                <div>
                    <label for="pickup_lon">Longitude</label>
                    <input type="number" step="0.000001" name="pickup_lon" id="pickup_lon" required class="input-base" readonly>
                </div>
            </div>
        </div>

        <!-- Intermediate Waypoints (only for RIDE_INT) -->
        <div id="intermediateSection" style="display:none;">
            <div class="card bg-blue-50 border-2 border-blue-200 mb-6">
                <h3 class="heading-3 mb-4">🔵 Waypoint 1 (Optional)</h3>
                <div class="mb-4">
                    <label for="v1_label">Location Label</label>
                    <input type="text" name="v1_label" id="v1_label" placeholder="e.g., Stop 1" class="input-base">
                </div>
                <div class="mb-4">
                    <div id="waypoint1Map" style="height: 250px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="v1_lat">Latitude</label>
                        <input type="number" step="0.000001" name="v1_lat" id="v1_lat" class="input-base" readonly>
                    </div>
                    <div>
                        <label for="v1_lon">Longitude</label>
                        <input type="number" step="0.000001" name="v1_lon" id="v1_lon" class="input-base" readonly>
                    </div>
                </div>
            </div>

            <div class="card bg-blue-50 border-2 border-blue-200 mb-6">
                <h3 class="heading-3 mb-4">🔵 Waypoint 2 (Optional)</h3>
                <div class="mb-4">
                    <label for="v2_label">Location Label</label>
                    <input type="text" name="v2_label" id="v2_label" placeholder="e.g., Stop 2" class="input-base">
                </div>
                <div class="mb-4">
                    <div id="waypoint2Map" style="height: 250px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="v2_lat">Latitude</label>
                        <input type="number" step="0.000001" name="v2_lat" id="v2_lat" class="input-base" readonly>
                    </div>
                    <div>
                        <label for="v2_lon">Longitude</label>
                        <input type="number" step="0.000001" name="v2_lon" id="v2_lon" class="input-base" readonly>
                    </div>
                </div>
            </div>

            <div class="card bg-blue-50 border-2 border-blue-200 mb-6">
                <h3 class="heading-3 mb-4">🔵 Waypoint 3 (Optional)</h3>
                <div class="mb-4">
                    <label for="v3_label">Location Label</label>
                    <input type="text" name="v3_label" id="v3_label" placeholder="e.g., Stop 3" class="input-base">
                </div>
                <div class="mb-4">
                    <div id="waypoint3Map" style="height: 250px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="v3_lat">Latitude</label>
                        <input type="number" step="0.000001" name="v3_lat" id="v3_lat" class="input-base" readonly>
                    </div>
                    <div>
                        <label for="v3_lon">Longitude</label>
                        <input type="number" step="0.000001" name="v3_lon" id="v3_lon" class="input-base" readonly>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dropoff Location -->
        <div class="card bg-red-50 border-2 border-red-200 mb-6">
            <h3 class="heading-3 mb-4">🔴 Dropoff Location (Ω)</h3>
            <div id="dropoffLabelSection" style="display:none;" class="mb-4">
                <label for="o_label">Location Label</label>
                <input type="text" name="o_label" id="o_label" placeholder="e.g., Work, Airport" class="input-base">
            </div>
            
            <div class="mb-4">
                <div id="dropoffMap" style="height: 300px; border-radius: 0.5rem; overflow: hidden; margin-bottom: 1rem;"></div>
                <p class="text-sm text-gray-600 mb-2">📍 Click on the map or drag the marker to set dropoff location</p>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="drop_lat">Latitude</label>
                    <input type="number" step="0.000001" name="drop_lat" id="drop_lat" required class="input-base" readonly>
                </div>
                <div>
                    <label for="drop_lon">Longitude</label>
                    <input type="number" step="0.000001" name="drop_lon" id="drop_lon" required class="input-base" readonly>
                </div>
            </div>
        </div>

        <!-- Additional Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
                <label for="cargo_weight">Declared Cargo Weight (kg, optional)</label>
                <input type="number" step="0.1" name="declared_cargo_weight_kg" id="cargo_weight" class="input-base" placeholder="0.0">
            </div>
        </div>

        <div class="mb-6">
            <label for="notes">Notes (optional)</label>
            <textarea name="notes" id="notes" rows="3" class="input-base" placeholder="Any special instructions or requirements..."></textarea>
        </div>

        <button type="submit" class="btn-base btn-primary w-full" style="padding: 1rem; font-size: 1rem;">
            <span>Submit Ride Request</span>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
            </svg>
        </button>
    </form>
</div>

</div>

<script>
let pickupMapInstance, dropoffMapInstance;
let waypoint1MapInstance, waypoint2MapInstance, waypoint3MapInstance;

function toggleIntermediateFields() {
    const select = document.getElementById('serviceType');
    const selectedOption = select.options[select.selectedIndex];
    const serviceCode = selectedOption ? selectedOption.getAttribute('data-code') : '';
    
    document.getElementById('serviceCode').value = serviceCode;
    
    const intermediateSection = document.getElementById('intermediateSection');
    const pickupLabelSection = document.getElementById('pickupLabelSection');
    const dropoffLabelSection = document.getElementById('dropoffLabelSection');
    
    if (serviceCode === 'RIDE_INT') {
        intermediateSection.style.display = 'block';
        pickupLabelSection.style.display = 'block';
        dropoffLabelSection.style.display = 'block';
        document.getElementById('a_label').required = true;
        document.getElementById('o_label').required = true;
        
        // Initialize waypoint maps if not already done
        setTimeout(() => {
            if (!waypoint1MapInstance) {
                waypoint1MapInstance = initMapPicker('waypoint1Map', 'v1_lat', 'v1_lon', {
                    markerIcon: '1️⃣',
                    initialLat: 35.16,
                    initialLon: 33.36
                });
            }
            if (!waypoint2MapInstance) {
                waypoint2MapInstance = initMapPicker('waypoint2Map', 'v2_lat', 'v2_lon', {
                    markerIcon: '2️⃣',
                    initialLat: 35.17,
                    initialLon: 33.37
                });
            }
            if (!waypoint3MapInstance) {
                waypoint3MapInstance = initMapPicker('waypoint3Map', 'v3_lat', 'v3_lon', {
                    markerIcon: '3️⃣',
                    initialLat: 35.18,
                    initialLon: 33.38
                });
            }
        }, 100);
    } else {
        intermediateSection.style.display = 'none';
        pickupLabelSection.style.display = 'none';
        dropoffLabelSection.style.display = 'none';
        document.getElementById('a_label').required = false;
        document.getElementById('o_label').required = false;
    }
}

// Initialize maps on page load
window.addEventListener('load', function() {
    toggleIntermediateFields();
    
    // Initialize pickup map
    pickupMapInstance = initMapPicker('pickupMap', 'pickup_lat', 'pickup_lon', {
        markerIcon: '🟢',
        initialLat: 35.15,
        initialLon: 33.35
    });
    
    // Initialize dropoff map
    dropoffMapInstance = initMapPicker('dropoffMap', 'drop_lat', 'drop_lon', {
        markerIcon: '🔴',
        initialLat: 35.16,
        initialLon: 33.36
    });
});
</script>

</body></html>
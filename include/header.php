<?php
// include/header.php
// Common header used on all "inside" pages (not login.php)

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$fullName = $_SESSION['full_name'] ?? 'Guest';
$roles    = $_SESSION['roles']     ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSRH - Online Service Ride Hailing</title>
    <link rel="stylesheet" href="/osrh/assets/css/app.css">
</head>
<body class="bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">

<!-- Modern Navigation Bar -->
<nav class="glass-effect shadow-lg sticky top-0 z-50">
    <div class="container-custom">
        <div class="flex items-center justify-between py-4">
            <!-- Logo -->
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center text-white font-bold text-xl">
                    <img style="height: 50px; width: 50px;" src="/osrh/assets/image.png" alt="OSRH Logo" class="w-12 h-12">
                </div>
                <span class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                    OSRH
                </span>
            </div>

            <!-- User Info -->
            <div class="flex items-center gap-4">
                <div class="hidden md:flex items-center gap-2 px-4 py-2 bg-white/50 rounded-lg">
                    <span class="text-sm text-gray-600">👤</span>
                    <span class="text-sm font-medium text-gray-800"><?= htmlspecialchars($fullName) ?></span>
                </div>
                
                <!-- Mobile Menu Button -->
                <button onclick="toggleMobileMenu()" class="md:hidden btn-base btn-ghost">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Navigation Links -->
        <div id="navLinks" class="hidden md:block pb-4">
            <div class="flex flex-wrap gap-2">
                <?php if (user_has_role('PASSENGER') && !user_has_role('DRIVER')): ?>
                    <a href="passenger_home.php" class="btn-base btn-ghost">🏠 Home</a>
                    <a href="request_ride.php" class="btn-base btn-primary">🚕 Request Ride</a>
                    <a href="driver_register.php" class="btn-base btn-outline">🚗 Become Driver</a>
                    <a href="request_deletion.php" class="btn-base bg-red-50 text-red-600 hover:bg-red-100">🔒 GDPR</a>
                <?php endif; ?>

                <?php if (user_has_role('DRIVER')): ?>
                    <a href="driver_home.php" class="btn-base btn-primary">🚗 Driver Home</a>
                    <a href="vehicle_register.php" class="btn-base btn-ghost">🚙 Vehicle</a>
                    <a href="driver_documents.php" class="btn-base btn-ghost">📄 Documents</a>
                    <a href="driver_history.php" class="btn-base btn-ghost">📊 History</a>
                    <a href="driver_payments.php" class="btn-base btn-ghost">💰 Payments</a>
                    <a href="driver_availability.php" class="btn-base btn-ghost">⏰ Availability</a>
                    <a href="driver_services.php" class="btn-base btn-ghost">⚙️ Services</a>
                    <a href="request_deletion.php" class="btn-base bg-red-50 text-red-600 hover:bg-red-100">🔒 GDPR</a>
                <?php endif; ?>

                <?php if (user_has_role('ADMIN')): ?>
                    <a href="admin_home.php" class="btn-base btn-secondary">⚙️ Admin</a>
                    <a href="admin_reports.php" class="btn-base btn-ghost">📊 Reports</a>
                <?php endif; ?>

                <?php if (user_has_role('OPERATOR')): ?>
                    <a href="operator_dashboard.php" class="btn-base btn-secondary">🎛️ Operator</a>
                    <a href="operator_rtbf_requests.php" class="btn-base bg-red-50 text-red-600 hover:bg-red-100">🔒 GDPR Requests</a>
                    <a href="admin_reports.php" class="btn-base btn-ghost">📊 Reports</a>
                <?php endif; ?>

                <a href="logout.php" class="btn-base bg-gray-100 text-gray-700 hover:bg-gray-200">🚪 Logout</a>
            </div>
        </div>
    </div>
</nav>

<script>
function toggleMobileMenu() {
    const navLinks = document.getElementById('navLinks');
    navLinks.classList.toggle('hidden');
}
</script>

<!-- Main Content Container -->
<div class="container-custom py-8 fade-in">

<?php
$showPrefsPopup = false;

if (isset($_SESSION['user_id']) && empty($_SESSION['prefs_popup_shown'])) {
    $showPrefsPopup = true;
    $_SESSION['prefs_popup_shown'] = true;
}
?>

<?php if ($showPrefsPopup): ?>
<div id="prefs-popup-backdrop" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 9999;">
    <div id="prefs-popup" class="card" style="max-width: 500px; width: 90%;">
        <h2 class="heading-2" style="margin-top:0;">OSRH – User Preferences</h2>
        <p class="body-text">
            The OSRH platform can store certain information to improve your experience,
            such as your favourite pickup locations, ride history and notifications
            when a driver accepts your ride.
        </p>
        <form id="prefs-form" style="margin-top: 1.5rem;">
            <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="checkbox" name="store_location" checked>
                <span>Allow OSRH to store my pickup/dropoff locations and route history.</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="checkbox" name="notifications" checked>
                <span>Receive notifications (e.g. email/SMS) when a ride is accepted or completed.</span>
            </label>

            <label style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="checkbox" name="public_ratings" checked>
                <span>Allow my ratings (as driver/passenger) to be shown in public review pages.</span>
            </label>

            <p class="text-small" style="margin-top: 1rem;">
                You can change these preferences later by contacting the OSRH administrator.
            </p>

            <button type="button" id="prefs-accept-btn" class="btn-base btn-primary" style="margin-top: 1.5rem;">Save preferences</button>
        </form>
    </div>
</div>

<script>
document.getElementById('prefs-accept-btn').addEventListener('click', function () {
    var backdrop = document.getElementById('prefs-popup-backdrop');
    if (backdrop) backdrop.style.display = 'none';
});
</script>
<?php endif; ?>
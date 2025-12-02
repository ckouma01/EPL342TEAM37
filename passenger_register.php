<?php
// passenger_register.php
require_once __DIR__ . '/include/db.php';
session_start();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $dob       = trim($_POST['date_of_birth'] ?? '');
    $sex       = trim($_POST['sex'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($full_name === '' || $email === '' || $dob === '' ||
        $sex === '' || $username === '' || $password === '') {
        $message = 'Please fill in all required fields.';
    } elseif ($password !== $password2) {
        $message = 'Passwords do not match.';
    } else {
        $newUserId = 0;

        $sql = "{CALL dbo.usp_PassengerSelfRegister(?, ?, ?, ?, ?, ?, ?)}";
        $params = [
            [&$full_name,  SQLSRV_PARAM_IN],
            [&$email,      SQLSRV_PARAM_IN],
            [&$dob,        SQLSRV_PARAM_IN],
            [&$sex,        SQLSRV_PARAM_IN],
            [&$username,   SQLSRV_PARAM_IN],
            [&$password,   SQLSRV_PARAM_IN],
            [&$newUserId,  SQLSRV_PARAM_OUT],
        ];

        $stmt = sqlsrv_query($conn, $sql, $params);

        if ($stmt === false) {
            $errors = sqlsrv_errors();
            $message = 'Registration failed: ' . ($errors[0]['message'] ?? 'Unknown error');
        } else {
            header('Location: index.php?info=Registration+successful,+please+login');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSRH - Create Account</title>
    <link rel="stylesheet" href="/osrh/assets/css/app.css">
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50">
    
    <!-- Animated Background Elements -->
    <div style="position: fixed; top: 10%; left: 10%; width: 300px; height: 300px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(168, 85, 247, 0.1)); border-radius: 50%; filter: blur(60px); animation: float 6s ease-in-out infinite;"></div>
    <div style="position: fixed; bottom: 10%; right: 10%; width: 400px; height: 400px; background: linear-gradient(135deg, rgba(236, 72, 153, 0.1), rgba(239, 68, 68, 0.1)); border-radius: 50%; filter: blur(60px); animation: float 8s ease-in-out infinite reverse;"></div>

    <div class="container-custom py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Logo and Brand -->
            <div class="text-center mb-8 slide-up">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl mb-4 shadow-lg">
                    <span class="text-4xl">🚗</span>
                </div>
                <h1 class="heading-1 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 bg-clip-text text-transparent">
                    Create OSRH Account
                </h1>
                <p class="body-text mt-2">Join thousands of riders today</p>
            </div>

            <!-- Registration Card -->
            <div class="card card-hover fade-in" style="animation-delay: 0.2s;">
                <h2 class="heading-2 text-center mb-6">Sign Up</h2>
                
                <?php if ($message !== ''): ?>
                    <div class="mb-4 p-4 bg-red-50 border-l-4 border-red-500 rounded">
                        <p class="text-sm text-red-700">
                            <?= htmlspecialchars($message) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-4">
                    <!-- Full Name -->
                    <div>
                        <label for="full_name" class="block mb-2 font-medium text-gray-700">
                            Full Name *
                        </label>
                        <input 
                            type="text" 
                            id="full_name"
                            name="full_name" 
                            required 
                            class="input-base"
                            placeholder="John Doe"
                            value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                        >
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block mb-2 font-medium text-gray-700">
                            Email Address *
                        </label>
                        <input 
                            type="email" 
                            id="email"
                            name="email" 
                            required 
                            class="input-base"
                            placeholder="john@example.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        >
                    </div>

                    <!-- Date of Birth and Sex -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="date_of_birth" class="block mb-2 font-medium text-gray-700">
                                Date of Birth *
                            </label>
                            <input 
                                type="date" 
                                id="date_of_birth"
                                name="date_of_birth" 
                                required 
                                class="input-base"
                                value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>"
                            >
                        </div>

                        <div>
                            <label for="sex" class="block mb-2 font-medium text-gray-700">
                                Gender *
                            </label>
                            <select 
                                id="sex"
                                name="sex" 
                                required 
                                class="input-base"
                            >
                                <option value="">-- Select Gender --</option>
                                <option value="M" <?= (($_POST['sex'] ?? '') === 'M') ? 'selected' : '' ?>>Male</option>
                                <option value="F" <?= (($_POST['sex'] ?? '') === 'F') ? 'selected' : '' ?>>Female</option>
                            </select>
                        </div>
                    </div>

                    <!-- Username -->
                    <div>
                        <label for="username" class="block mb-2 font-medium text-gray-700">
                            Username *
                        </label>
                        <input 
                            type="text" 
                            id="username"
                            name="username" 
                            required 
                            class="input-base"
                            placeholder="Choose a unique username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        >
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block mb-2 font-medium text-gray-700">
                            Password *
                        </label>
                        <input 
                            type="password" 
                            id="password"
                            name="password" 
                            required 
                            class="input-base"
                            placeholder="Create a strong password"
                        >
                        <p class="text-xs text-gray-500 mt-1">
                            💡 Use at least 8 characters with a mix of letters and numbers
                        </p>
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password2" class="block mb-2 font-medium text-gray-700">
                            Confirm Password *
                        </label>
                        <input 
                            type="password" 
                            id="password2"
                            name="password2" 
                            required 
                            class="input-base"
                            placeholder="Re-enter your password"
                        >
                    </div>

                    <!-- Terms -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input 
                                type="checkbox" 
                                required 
                                class="mt-1"
                                style="width: 18px; height: 18px; cursor: pointer;"
                            >
                            <span class="text-sm text-gray-700">
                                I agree to the <a href="#" class="text-blue-600 hover:underline">Terms of Service</a> and 
                                <a href="#" class="text-blue-600 hover:underline">Privacy Policy</a>
                            </span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-base btn-primary w-full" style="padding: 1rem; font-size: 1rem;">
                        <span>Create Account</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                    </button>
                </form>

                <!-- Divider -->
                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-4 bg-white text-gray-500">Already have an account?</span>
                    </div>
                </div>

                <!-- Back to Login Link -->
                <div class="text-center">
                    <a href="index.php" class="btn-base btn-ghost w-full">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        <span>Back to Sign In</span>
                    </a>
                </div>
            </div>

            <!-- Benefits -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4 fade-in" style="animation-delay: 0.4s;">
                <div class="card text-center bg-white/80">
                    <div class="w-12 h-12 mx-auto bg-blue-100 rounded-lg flex items-center justify-center mb-3">
                        <span class="text-2xl">🚀</span>
                    </div>
                    <h3 class="font-semibold text-gray-800 mb-1">Fast Booking</h3>
                    <p class="text-xs text-gray-600">Book rides in seconds</p>
                </div>
                <div class="card text-center bg-white/80">
                    <div class="w-12 h-12 mx-auto bg-purple-100 rounded-lg flex items-center justify-center mb-3">
                        <span class="text-2xl">💳</span>
                    </div>
                    <h3 class="font-semibold text-gray-800 mb-1">Secure Payment</h3>
                    <p class="text-xs text-gray-600">Safe & encrypted</p>
                </div>
                <div class="card text-center bg-white/80">
                    <div class="w-12 h-12 mx-auto bg-pink-100 rounded-lg flex items-center justify-center mb-3">
                        <span class="text-2xl">⭐</span>
                    </div>
                    <h3 class="font-semibold text-gray-800 mb-1">Top Drivers</h3>
                    <p class="text-xs text-gray-600">Verified & rated</p>
                </div>
            </div>
        </div>
    </div>

    <style>
        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(5deg);
            }
        }
    </style>
</body>
</html>
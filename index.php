<?php
// sources/index.php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: passenger_home.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OSRH - Welcome</title>
    <link rel="stylesheet" href="/osrh/assets/css/app.css">
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50">
    
    <!-- Animated Background Elements -->
    <div style="position: fixed; top: 10%; left: 10%; width: 300px; height: 300px; background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(168, 85, 247, 0.1)); border-radius: 50%; filter: blur(60px); animation: float 6s ease-in-out infinite;"></div>
    <div style="position: fixed; bottom: 10%; right: 10%; width: 400px; height: 400px; background: linear-gradient(135deg, rgba(236, 72, 153, 0.1), rgba(239, 68, 68, 0.1)); border-radius: 50%; filter: blur(60px); animation: float 8s ease-in-out infinite reverse;"></div>

    <div class="container-custom">
        <div class="max-w-md mx-auto">
            <!-- Logo and Brand -->
            <div class="text-center mb-8 slide-up">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl mb-4 shadow-lg">
                    <span class="text-4xl"><img style="height: 250px; width: 250px;" src="/osrh/assets/image.png" alt="OSRH Logo" class="w-12 h-12"></span>
                </div>
                <h1 class="heading-1 bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 bg-clip-text text-transparent">
                    Welcome to OSRH
                </h1>
                <p class="body-text mt-2">Your trusted ride-hailing platform</p>
            </div>

            <!-- Login Card -->
            <div class="card card-hover fade-in" style="animation-delay: 0.2s;">
                <h2 class="heading-2 text-center mb-6">Sign In</h2>
                
                <form method="post" action="login.php" class="space-y-4">
                    <div>
                        <label for="username" class="block mb-2 font-medium text-gray-700">
                            Username
                        </label>
                        <input 
                            type="text" 
                            id="username"
                            name="username" 
                            required 
                            class="input-base"
                            placeholder="Enter your username"
                        >
                    </div>

                    <div>
                        <label for="password" class="block mb-2 font-medium text-gray-700">
                            Password
                        </label>
                        <input 
                            type="password" 
                            id="password"
                            name="password" 
                            required 
                            class="input-base"
                            placeholder="Enter your password"
                        >
                    </div>

                    <button type="submit" class="btn-base btn-primary w-full mt-6" style="padding: 0.875rem;">
                        <span>Sign In</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                        </svg>
                    </button>
                </form>

                <?php if (isset($_GET['error'])): ?>
                    <div class="mt-4 p-4 bg-red-50 border-l-4 border-red-500 rounded">
                        <p class="text-sm text-red-700">
                            <?= htmlspecialchars($_GET['error']) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Divider -->
                <div class="relative my-6">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-4 bg-white text-gray-500">New to OSRH?</span>
                    </div>
                </div>

                <!-- Sign Up Link -->
                <div class="text-center">
                    <a href="passenger_register.php" class="btn-base btn-outline w-full">
                        <span>Create Account</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Features -->
            <div class="mt-8 grid grid-cols-3 gap-4 fade-in" style="animation-delay: 0.4s;">
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto bg-blue-100 rounded-lg flex items-center justify-center mb-2">
                        <span class="text-2xl">🚀</span>
                    </div>
                    <p class="text-xs text-gray-600">Fast Rides</p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto bg-purple-100 rounded-lg flex items-center justify-center mb-2">
                        <span class="text-2xl">🔒</span>
                    </div>
                    <p class="text-xs text-gray-600">Secure</p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto bg-pink-100 rounded-lg flex items-center justify-center mb-2">
                        <span class="text-2xl">⭐</span>
                    </div>
                    <p class="text-xs text-gray-600">Rated Drivers</p>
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
<?php
session_start();
require_once 'config/database.php';
require_once 'includes/auth.php';

// Check if user is already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    redirectToRoleDashboard($user);
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (login($email, $password)) {
        $user = getCurrentUser();
        redirectToRoleDashboard($user);
    } else {
        $error = 'Invalid email or password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Clinic - Booking System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Clinic Header -->
            <div class="text-center">
                <div class="mx-auto h-20 w-20 bg-blue-600 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-md text-white text-3xl"></i>
                </div>
                <h2 class="mt-6 text-3xl font-extrabold text-gray-900">
                    MediCare Clinic
                </h2>
                <p class="mt-2 text-sm text-gray-600">
                    Professional Medical Services & Appointment Booking
                </p>
                <div class="mt-4 text-xs text-gray-500">
                    <p><i class="fas fa-map-marker-alt mr-1"></i> Cebu Technological University, BSIS City</p>
                    <p><i class="fas fa-phone mr-1"></i> (+63) 991 863 0201</p>
                    <p><i class="fas fa-envelope mr-1"></i> info@medicare-clinic.com</p>
                </div>
            </div>

            <!-- Login Form -->
            <div class="bg-white py-8 px-6 shadow-xl rounded-lg">
                <h3 class="text-xl font-semibold text-gray-900 mb-6 text-center">
                    Sign in to your account
                </h3>
                
                <?php if ($error): ?>
                    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">
                            Email address
                        </label>
                        <div class="mt-1 relative">
                            <input id="email" name="email" type="email" required
                                class="appearance-none relative block w-full px-3 py-2 pl-10 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                                placeholder="Enter your email">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-envelope text-gray-400"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">
                            Password
                        </label>
                        <div class="mt-1 relative">
                            <input id="password" name="password" type="password" required
                                class="appearance-none relative block w-full px-3 py-2 pl-10 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm"
                                placeholder="Enter your password">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-gray-400"></i>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="submit" name="login"
                            class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150 ease-in-out">
                            <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                                <i class="fas fa-sign-in-alt text-blue-500 group-hover:text-blue-400"></i>
                            </span>
                            Sign in
                        </button>
                    </div>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-sm text-gray-600">
                        Don't have an account? 
                        <a href="register.php" class="font-medium text-blue-600 hover:text-blue-500">
                            Register as a patient
                        </a>
                    </p>
                </div>
            </div>

            <!-- Services Info -->
            <div class="bg-white py-6 px-6 shadow-lg rounded-lg">
                <h4 class="text-lg font-semibold text-gray-900 mb-4 text-center">
                    Our Services
                </h4>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div class="flex items-center">
                        <i class="fas fa-stethoscope text-blue-600 mr-2"></i>
                        <span>General Consultation</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-heartbeat text-red-600 mr-2"></i>
                        <span>Cardiology</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-brain text-purple-600 mr-2"></i>
                        <span>Neurology</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-baby text-pink-600 mr-2"></i>
                        <span>Pediatrics</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-eye text-green-600 mr-2"></i>
                        <span>Ophthalmology</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-tooth text-yellow-600 mr-2"></i>
                        <span>Dentistry</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

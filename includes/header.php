<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

$user = getCurrentUser();
if (!$user) {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'MediCare Clinic'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6',
                        secondary: '#1E40AF',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i class="fas fa-user-md text-blue-600 text-2xl mr-2"></i>
                        <span class="font-bold text-xl text-gray-900">MediCare Clinic</span>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <!-- User Info -->
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-white text-sm"></i>
                        </div>
                        <div class="hidden md:block">
                            <p class="text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($user['user_email']); ?>
                            </p>
                            <p class="text-xs text-gray-500 capitalize">
                                <?php echo htmlspecialchars($user['role']); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Logout -->
                    <a href="logout.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="flex">
        <!-- Sidebar -->
        <div class="w-64 bg-white shadow-lg min-h-screen">
            <div class="p-4">
                <nav class="space-y-2">
                    <?php if ($user['role'] === 'superadmin' || $user['role'] === 'staff'): ?>
                        <!-- Dashboard -->
                        <a href="dashboard.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-tachometer-alt mr-3"></i>
                            Dashboard
                        </a>
                        
                        <!-- User Management -->
                        <a href="admin/users.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/users.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-users mr-3"></i>
                            User Management
                        </a>
                        
                        <!-- Staff Management -->
                        <a href="admin/staff.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/staff.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-user-tie mr-3"></i>
                            Staff Management
                        </a>
                        
                        <!-- Patient Management -->
                        <a href="admin/patients.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/patients.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-user-injured mr-3"></i>
                            Patient Management
                        </a>
                        
                        <!-- Doctor Management -->
                        <a href="admin/doctors.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/doctors.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-user-md mr-3"></i>
                            Doctor Management
                        </a>
                        
                        <!-- Specialization Management -->
                        <a href="admin/specializations.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/specializations.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-graduation-cap mr-3"></i>
                            Specializations
                        </a>
                        
                        <!-- Schedule Management -->
                        <a href="admin/schedules.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/schedules.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-alt mr-3"></i>
                            Schedules
                        </a>
                        
                        <!-- Service Management -->
                        <a href="admin/services.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/services.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-concierge-bell mr-3"></i>
                            Services
                        </a>
                        
                        <!-- Appointment Management -->
                        <a href="admin/appointments.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/appointments.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-check mr-3"></i>
                            Appointments
                        </a>
                        
                        <!-- Medical Records -->
                        <a href="admin/medical-records.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/medical-records.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-file-medical mr-3"></i>
                            Medical Records
                        </a>
                        
                        <!-- Payment Management -->
                        <a href="admin/payments.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'admin/payments.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-credit-card mr-3"></i>
                            Payments
                        </a>
                        
                    <?php elseif ($user['role'] === 'doctor'): ?>
                        <!-- Doctor Dashboard -->
                        <a href="doctor/dashboard.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-tachometer-alt mr-3"></i>
                            Dashboard
                        </a>
                        
                        <!-- Today's Appointments -->
                        <a href="doctor/appointments.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'doctor/appointments.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-day mr-3"></i>
                            Today's Appointments
                        </a>
                        
                        <!-- All Appointments -->
                        <a href="doctor/all-appointments.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'doctor/all-appointments.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-alt mr-3"></i>
                            All Appointments
                        </a>
                        
                        <!-- Medical Records -->
                        <a href="doctor/medical-records.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'doctor/medical-records.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-file-medical mr-3"></i>
                            Medical Records
                        </a>
                        
                        <!-- Profile -->
                        <a href="doctor/profile.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'doctor/profile.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-user mr-3"></i>
                            Profile
                        </a>
                        
                    <?php elseif ($user['role'] === 'patient'): ?>
                        <!-- Patient Dashboard -->
                        <a href="patient/dashboard.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-tachometer-alt mr-3"></i>
                            Dashboard
                        </a>
                        
                        <!-- Book Appointment -->
                        <a href="patient/book-appointment.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'patient/book-appointment.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-plus mr-3"></i>
                            Book Appointment
                        </a>
                        
                        <!-- My Appointments -->
                        <a href="patient/appointments.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'patient/appointments.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-calendar-check mr-3"></i>
                            My Appointments
                        </a>
                        
                        <!-- Medical Records -->
                        <a href="patient/medical-records.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'patient/medical-records.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-file-medical mr-3"></i>
                            Medical Records
                        </a>
                        
                        <!-- Profile -->
                        <a href="patient/profile.php" class="flex items-center px-4 py-2 text-gray-700 rounded-lg hover:bg-blue-50 hover:text-blue-600 <?php echo strpos($_SERVER['PHP_SELF'], 'patient/profile.php') !== false ? 'bg-blue-50 text-blue-600' : ''; ?>">
                            <i class="fas fa-user mr-3"></i>
                            Profile
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 p-6">
            <?php if (isset($error) && $error): ?>
                <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success) && $success): ?>
                <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

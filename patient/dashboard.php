<?php
$pageTitle = 'Patient Dashboard - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['patient']);

// Get current patient ID
$patientId = $user['pat_id'];

// Get patient information
$patient = fetchOne("SELECT * FROM patients WHERE pat_id = :pat_id", ['pat_id' => $patientId]);

// Get appointment statistics
$stats = [
    'upcoming_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE pat_id = :pat_id AND appointment_date >= CURRENT_DATE", ['pat_id' => $patientId])['count'],
    'completed_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE a.pat_id = :pat_id AND s.status_name = 'Completed'", ['pat_id' => $patientId])['count'],
    'total_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE pat_id = :pat_id", ['pat_id' => $patientId])['count']
];

// Get upcoming appointments
$upcomingAppointments = fetchAll("
    SELECT a.*, d.doc_first_name, d.doc_last_name, d.doc_phone,
           s.service_name, s.service_price, st.status_name, st.status_color
    FROM appointments a
    JOIN doctors d ON a.doc_id = d.doc_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.pat_id = :pat_id AND a.appointment_date >= CURRENT_DATE
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
", ['pat_id' => $patientId]);

// Get recent appointments
$recentAppointments = fetchAll("
    SELECT a.*, d.doc_first_name, d.doc_last_name,
           s.service_name, st.status_name, st.status_color
    FROM appointments a
    JOIN doctors d ON a.doc_id = d.doc_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.pat_id = :pat_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 5
", ['pat_id' => $patientId]);
?>

<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg p-6 text-white">
        <h1 class="text-3xl font-bold mb-2">
            Welcome back, <?php echo htmlspecialchars($patient['pat_first_name']); ?>!
        </h1>
        <p class="text-blue-100">
            Here's your health dashboard overview.
        </p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-alt text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Upcoming Appointments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['upcoming_appointments']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Completed Appointments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['completed_appointments']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                    <i class="fas fa-calendar-check text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Appointments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_appointments']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="book-appointment.php" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                <i class="fas fa-calendar-plus text-blue-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-blue-800 font-medium">Book New Appointment</h4>
                    <p class="text-blue-600 text-sm">Schedule with our doctors</p>
                </div>
            </a>
            
            <a href="appointments.php" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                <i class="fas fa-calendar-check text-green-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-green-800 font-medium">View Appointments</h4>
                    <p class="text-green-600 text-sm">Check your schedule</p>
                </div>
            </a>
            
            <a href="medical-records.php" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                <i class="fas fa-file-medical text-purple-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-purple-800 font-medium">Medical Records</h4>
                    <p class="text-purple-600 text-sm">View your health history</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Upcoming Appointments -->
    <?php if (!empty($upcomingAppointments)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Upcoming Appointments</h3>
            </div>
            <div class="divide-y divide-gray-200">
                <?php foreach ($upcomingAppointments as $appointment): ?>
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                    <i class="fas fa-user-md text-blue-600"></i>
                                </div>
                                <div>
                                    <h4 class="text-lg font-medium text-gray-900">
                                        Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                    </h4>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($appointment['service_name']); ?>
                                    </p>
                                    <div class="mt-1 flex items-center space-x-4 text-sm text-gray-500">
                                        <span>
                                            <i class="fas fa-calendar mr-1"></i>
                                            <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-clock mr-1"></i>
                                            <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-semibold text-gray-900">
                                    $<?php echo number_format($appointment['service_price'], 2); ?>
                                </div>
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                    <?php echo htmlspecialchars($appointment['status_name']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Patient Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Your Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-sm font-medium text-gray-700 mb-2">Personal Details</h4>
                <div class="space-y-2 text-sm text-gray-600">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($patient['pat_first_name'] . ' ' . $patient['pat_last_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($patient['pat_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['pat_phone'] ?? 'Not provided'); ?></p>
                    <?php if ($patient['pat_date_of_birth']): ?>
                        <p><strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($patient['pat_date_of_birth'])); ?></p>
                    <?php endif; ?>
                    <?php if ($patient['pat_gender']): ?>
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars($patient['pat_gender']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-medium text-gray-700 mb-2">Emergency Contact</h4>
                <div class="space-y-2 text-sm text-gray-600">
                    <?php if ($patient['pat_emergency_contact']): ?>
                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($patient['pat_emergency_contact']); ?></p>
                    <?php endif; ?>
                    <?php if ($patient['pat_emergency_phone']): ?>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($patient['pat_emergency_phone']); ?></p>
                    <?php endif; ?>
                    <?php if ($patient['pat_insurance_provider']): ?>
                        <p><strong>Insurance:</strong> <?php echo htmlspecialchars($patient['pat_insurance_provider']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="mt-4">
            <a href="profile.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                <i class="fas fa-edit mr-1"></i>
                Update Profile Information
            </a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

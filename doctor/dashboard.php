<?php
$pageTitle = 'Doctor Dashboard - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['doctor']);

// Get current doctor ID
$doctorId = $user['doc_id'];

// Get doctor information
$doctor = fetchOne("
    SELECT d.*, s.spec_name
    FROM doctors d
    LEFT JOIN specializations s ON d.doc_specialization_id = s.spec_id
    WHERE d.doc_id = :doc_id
", ['doc_id' => $doctorId]);

// Get appointment statistics
$stats = [
    'today_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date = CURRENT_DATE", ['doc_id' => $doctorId])['count'],
    'upcoming_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date > CURRENT_DATE", ['doc_id' => $doctorId])['count'],
    'completed_appointments' => fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE a.doc_id = :doc_id AND s.status_name = 'Completed'", ['doc_id' => $doctorId])['count']
];

// Get today's appointments
$todayAppointments = fetchAll("
    SELECT a.*, p.pat_first_name, p.pat_last_name, p.pat_phone,
           s.service_name, s.service_price, st.status_name, st.status_color
    FROM appointments a
    JOIN patients p ON a.pat_id = p.pat_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.doc_id = :doc_id AND a.appointment_date = CURRENT_DATE
    ORDER BY a.appointment_time ASC
", ['doc_id' => $doctorId]);

// Get upcoming appointments (next 7 days)
$upcomingAppointments = fetchAll("
    SELECT a.*, p.pat_first_name, p.pat_last_name,
           s.service_name, st.status_name, st.status_color
    FROM appointments a
    JOIN patients p ON a.pat_id = p.pat_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.doc_id = :doc_id AND a.appointment_date > CURRENT_DATE AND a.appointment_date <= CURRENT_DATE + INTERVAL '7 days'
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
", ['doc_id' => $doctorId]);
?>

<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-green-600 to-green-800 rounded-lg p-6 text-white">
        <h1 class="text-3xl font-bold mb-2">
            Welcome, Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>!
        </h1>
        <p class="text-green-100">
            <?php echo htmlspecialchars($doctor['spec_name'] ?? 'General Practice'); ?> - Here's your daily overview.
        </p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-day text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Today's Appointments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['today_appointments']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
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
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="appointments.php" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                <i class="fas fa-calendar-day text-blue-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-blue-800 font-medium">Today's Schedule</h4>
                    <p class="text-blue-600 text-sm">View today's appointments</p>
                </div>
            </a>
            
            <a href="all-appointments.php" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                <i class="fas fa-calendar-alt text-green-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-green-800 font-medium">All Appointments</h4>
                    <p class="text-green-600 text-sm">View appointment history</p>
                </div>
            </a>
            
            <a href="medical-records.php" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                <i class="fas fa-file-medical text-purple-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="text-purple-800 font-medium">Medical Records</h4>
                    <p class="text-purple-600 text-sm">Access patient records</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Today's Appointments -->
    <?php if (!empty($todayAppointments)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Today's Schedule - <?php echo date('l, F j, Y'); ?></h3>
            </div>
            <div class="divide-y divide-gray-200">
                <?php foreach ($todayAppointments as $appointment): ?>
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                    <i class="fas fa-user-injured text-purple-600"></i>
                                </div>
                                <div>
                                    <h4 class="text-lg font-medium text-gray-900">
                                        <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                    </h4>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($appointment['service_name']); ?>
                                    </p>
                                    <div class="mt-1 flex items-center space-x-4 text-sm text-gray-500">
                                        <span>
                                            <i class="fas fa-clock mr-1"></i>
                                            <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-phone mr-1"></i>
                                            <?php echo htmlspecialchars($appointment['pat_phone'] ?? 'No phone'); ?>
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
    <?php else: ?>
        <div class="bg-white rounded-lg shadow p-6 text-center">
            <i class="fas fa-calendar-check text-gray-400 text-4xl mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No appointments today</h3>
            <p class="text-gray-600">You have a free day! Enjoy your time off.</p>
        </div>
    <?php endif; ?>

    <!-- Upcoming Appointments -->
    <?php if (!empty($upcomingAppointments)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Upcoming Appointments (Next 7 Days)</h3>
            </div>
            <div class="divide-y divide-gray-200">
                <?php foreach ($upcomingAppointments as $appointment): ?>
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="h-8 w-8 rounded-full bg-blue-100 flex items-center justify-center">
                                    <i class="fas fa-user-injured text-blue-600 text-sm"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo htmlspecialchars($appointment['service_name']); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo date('M j', strtotime($appointment['appointment_date'])); ?>
                                </div>
                                <div class="text-xs text-gray-500">
                                    <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Doctor Information -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Your Profile</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-sm font-medium text-gray-700 mb-2">Professional Details</h4>
                <div class="space-y-2 text-sm text-gray-600">
                    <p><strong>Name:</strong> Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?></p>
                    <p><strong>Specialization:</strong> <?php echo htmlspecialchars($doctor['spec_name'] ?? 'General Practice'); ?></p>
                    <p><strong>License:</strong> <?php echo htmlspecialchars($doctor['doc_license_number'] ?? 'Not provided'); ?></p>
                    <?php if ($doctor['doc_experience_years']): ?>
                        <p><strong>Experience:</strong> <?php echo $doctor['doc_experience_years']; ?> years</p>
                    <?php endif; ?>
                    <?php if ($doctor['doc_consultation_fee']): ?>
                        <p><strong>Consultation Fee:</strong> $<?php echo number_format($doctor['doc_consultation_fee'], 2); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h4 class="text-sm font-medium text-gray-700 mb-2">Contact Information</h4>
                <div class="space-y-2 text-sm text-gray-600">
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($doctor['doc_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($doctor['doc_phone'] ?? 'Not provided'); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo ($doctor['doc_status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo ucfirst($doctor['doc_status'] ?? 'active'); ?>
                        </span>
                    </p>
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

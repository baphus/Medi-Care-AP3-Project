<?php
$pageTitle = 'Dashboard - MediCare Clinic';
require_once 'includes/header.php';

// Get dashboard statistics based on user role
$stats = [];

if ($user['role'] === 'superadmin' || $user['role'] === 'staff') {
    // Admin/Staff Dashboard Stats
    $stats['total_patients'] = fetchOne("SELECT COUNT(*) as count FROM patients")['count'];
    $stats['total_doctors'] = fetchOne("SELECT COUNT(*) as count FROM doctors")['count'];
    $stats['total_staff'] = fetchOne("SELECT COUNT(*) as count FROM staff")['count'];
    $stats['today_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = CURRENT_DATE")['count'];
    $stats['pending_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE s.status_name = 'Scheduled'")['count'];
    $stats['completed_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE s.status_name = 'Completed'")['count'];
    
    // Recent appointments
    $recentAppointments = fetchAll("
        SELECT a.*, p.pat_first_name, p.pat_last_name, d.doc_first_name, d.doc_last_name, 
               s.service_name, st.status_name, st.status_color
        FROM appointments a
        JOIN patients p ON a.pat_id = p.pat_id
        JOIN doctors d ON a.doc_id = d.doc_id
        JOIN services s ON a.service_id = s.service_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 10
    ");
    
} elseif ($user['role'] === 'doctor') {
    // Doctor Dashboard Stats
    $docId = $user['doc_id'];
    $stats['today_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date = CURRENT_DATE", ['doc_id' => $docId])['count'];
    $stats['upcoming_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date > CURRENT_DATE", ['doc_id' => $docId])['count'];
    $stats['completed_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE a.doc_id = :doc_id AND s.status_name = 'Completed'", ['doc_id' => $docId])['count'];
    
    // Today's appointments for doctor
    $todayAppointments = fetchAll("
        SELECT a.*, p.pat_first_name, p.pat_last_name, p.pat_phone,
               s.service_name, st.status_name, st.status_color
        FROM appointments a
        JOIN patients p ON a.pat_id = p.pat_id
        JOIN services s ON a.service_id = s.service_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        WHERE a.doc_id = :doc_id AND a.appointment_date = CURRENT_DATE
        ORDER BY a.appointment_time ASC
    ", ['doc_id' => $docId]);
    
} elseif ($user['role'] === 'patient') {
    // Patient Dashboard Stats
    $patId = $user['pat_id'];
    $stats['upcoming_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments WHERE pat_id = :pat_id AND appointment_date >= CURRENT_DATE", ['pat_id' => $patId])['count'];
    $stats['completed_appointments'] = fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE a.pat_id = :pat_id AND s.status_name = 'Completed'", ['pat_id' => $patId])['count'];
    
    // Upcoming appointments for patient
    $upcomingAppointments = fetchAll("
        SELECT a.*, d.doc_first_name, d.doc_last_name, d.doc_phone,
               s.service_name, st.status_name, st.status_color
        FROM appointments a
        JOIN doctors d ON a.doc_id = d.doc_id
        JOIN services s ON a.service_id = s.service_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        WHERE a.pat_id = :pat_id AND a.appointment_date >= CURRENT_DATE
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 5
    ", ['pat_id' => $patId]);
}
?>

<div class="space-y-6">
    <!-- Welcome Section -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-lg p-6 text-white">
        <h1 class="text-3xl font-bold mb-2">
            Welcome back, <?php echo htmlspecialchars($user['user_email']); ?>!
        </h1>
        <p class="text-blue-100">
            <?php 
            $role = ucfirst($user['role']);
            echo "Here's your {$role} dashboard overview.";
            ?>
        </p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php if ($user['role'] === 'superadmin' || $user['role'] === 'staff'): ?>
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                        <i class="fas fa-user-injured text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Patients</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_patients']; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600">
                        <i class="fas fa-user-md text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Doctors</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_doctors']; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                        <i class="fas fa-user-tie text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Total Staff</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_staff']; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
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
                    <div class="p-3 rounded-full bg-orange-100 text-orange-600">
                        <i class="fas fa-clock text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Pending Appointments</p>
                        <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['pending_appointments']; ?></p>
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

        <?php elseif ($user['role'] === 'doctor'): ?>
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

        <?php elseif ($user['role'] === 'patient'): ?>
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
        <?php endif; ?>
    </div>

    <!-- Recent Data Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <?php if ($user['role'] === 'superadmin' || $user['role'] === 'staff'): ?>
            <!-- Recent Appointments -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Appointments</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($recentAppointments as $appointment): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                            <?php echo htmlspecialchars($appointment['status_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($user['role'] === 'doctor'): ?>
            <!-- Today's Appointments -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Today's Appointments</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($todayAppointments as $appointment): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($appointment['service_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                            <?php echo htmlspecialchars($appointment['status_name']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($user['role'] === 'patient'): ?>
            <!-- Upcoming Appointments -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Upcoming Appointments</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo htmlspecialchars($appointment['service_name']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <?php if ($user['role'] === 'superadmin' || $user['role'] === 'staff'): ?>
                        <a href="admin/appointments.php" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-calendar-plus text-blue-600 mr-3"></i>
                            <span class="text-blue-800 font-medium">Manage Appointments</span>
                        </a>
                        <a href="admin/patients.php" class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <i class="fas fa-user-injured text-green-600 mr-3"></i>
                            <span class="text-green-800 font-medium">Manage Patients</span>
                        </a>
                        <a href="admin/doctors.php" class="flex items-center p-3 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                            <i class="fas fa-user-md text-purple-600 mr-3"></i>
                            <span class="text-purple-800 font-medium">Manage Doctors</span>
                        </a>
                    <?php elseif ($user['role'] === 'doctor'): ?>
                        <a href="doctor/appointments.php" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-calendar-day text-blue-600 mr-3"></i>
                            <span class="text-blue-800 font-medium">View Today's Appointments</span>
                        </a>
                        <a href="doctor/medical-records.php" class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <i class="fas fa-file-medical text-green-600 mr-3"></i>
                            <span class="text-green-800 font-medium">Medical Records</span>
                        </a>
                    <?php elseif ($user['role'] === 'patient'): ?>
                        <a href="patient/book-appointment.php" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <i class="fas fa-calendar-plus text-blue-600 mr-3"></i>
                            <span class="text-blue-800 font-medium">Book New Appointment</span>
                        </a>
                        <a href="patient/appointments.php" class="flex items-center p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <i class="fas fa-calendar-check text-green-600 mr-3"></i>
                            <span class="text-green-800 font-medium">View My Appointments</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

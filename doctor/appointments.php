<?php
$pageTitle = 'Today\'s Appointments - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['doctor']);

$error = '';
$success = '';

// Get current doctor ID
$doctorId = $user['doc_id'];

// Handle appointment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointmentId = $_POST['appointment_id'] ?? '';
    $statusId = $_POST['status_id'] ?? '';
    
    if ($appointmentId && $statusId) {
        try {
            $sql = "UPDATE appointments SET status_id = :status_id WHERE appointment_id = :appointment_id AND doc_id = :doc_id";
            executeQuery($sql, [
                'status_id' => $statusId,
                'appointment_id' => $appointmentId,
                'doc_id' => $doctorId
            ]);
            
            $success = 'Appointment status updated successfully!';
            
        } catch (Exception $e) {
            $error = 'Failed to update appointment status. Please try again.';
        }
    }
}

// Get today's appointments
$todayAppointments = fetchAll("
    SELECT a.*, p.pat_first_name, p.pat_last_name, p.pat_phone, p.pat_email,
           s.service_name, s.service_price, s.service_duration_minutes,
           st.status_name, st.status_color
    FROM appointments a
    JOIN patients p ON a.pat_id = p.pat_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.doc_id = :doc_id AND a.appointment_date = CURRENT_DATE
    ORDER BY a.appointment_time ASC
", ['doc_id' => $doctorId]);

// Get appointment statuses
$statuses = fetchAll("SELECT status_id, status_name FROM appointment_statuses ORDER BY status_name");

// Get appointment statistics
$stats = [
    'today_total' => count($todayAppointments),
    'today_completed' => 0,
    'today_scheduled' => 0,
    'today_cancelled' => 0
];

foreach ($todayAppointments as $appointment) {
    switch ($appointment['status_name']) {
        case 'Completed':
            $stats['today_completed']++;
            break;
        case 'Scheduled':
            $stats['today_scheduled']++;
            break;
        case 'Cancelled':
            $stats['today_cancelled']++;
            break;
    }
}

// Get upcoming appointments (next 7 days)
$upcomingAppointments = fetchAll("
    SELECT a.*, p.pat_first_name, p.pat_last_name, p.pat_phone,
           s.service_name, st.status_name, st.status_color
    FROM appointments a
    JOIN patients p ON a.pat_id = p.pat_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    WHERE a.doc_id = :doc_id AND a.appointment_date > CURRENT_DATE AND a.appointment_date <= CURRENT_DATE + INTERVAL '7 days'
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 10
", ['doc_id' => $doctorId]);
?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Today's Appointments</h1>
        <p class="text-gray-600">Manage your daily patient appointments</p>
    </div>

    <!-- Today's Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-day text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Today</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['today_total']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Scheduled</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['today_scheduled']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Completed</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['today_completed']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-times-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Cancelled</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['today_cancelled']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Appointments -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Today's Schedule - <?php echo date('l, F j, Y'); ?></h3>
        </div>
        
        <?php if (empty($todayAppointments)): ?>
            <div class="p-6 text-center">
                <i class="fas fa-calendar-check text-gray-400 text-4xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No appointments today</h3>
                <p class="text-gray-600">You have a free day! Enjoy your time off.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($todayAppointments as $appointment): ?>
                    <div class="p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-4">
                                    <div class="flex-shrink-0">
                                        <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                            <i class="fas fa-user-injured text-purple-600"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <h4 class="text-lg font-medium text-gray-900">
                                                <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                            </h4>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                                <?php echo htmlspecialchars($appointment['status_name']); ?>
                                            </span>
                                        </div>
                                        <div class="mt-2 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-500">
                                            <div>
                                                <i class="fas fa-clock mr-1"></i>
                                                <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                            </div>
                                            <div>
                                                <i class="fas fa-concierge-bell mr-1"></i>
                                                <?php echo htmlspecialchars($appointment['service_name']); ?>
                                            </div>
                                            <div>
                                                <i class="fas fa-hourglass-half mr-1"></i>
                                                <?php echo $appointment['service_duration_minutes']; ?> minutes
                                            </div>
                                        </div>
                                        <div class="mt-2 text-sm text-gray-500">
                                            <i class="fas fa-id-card mr-1"></i>
                                            Appointment ID: <span class="font-mono font-medium"><?php echo htmlspecialchars($appointment['appointment_id']); ?></span>
                                        </div>
                                        <?php if ($appointment['appointment_notes']): ?>
                                            <div class="mt-2 text-sm text-gray-600">
                                                <i class="fas fa-sticky-note mr-1"></i>
                                                Notes: <?php echo htmlspecialchars($appointment['appointment_notes']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-end space-y-3">
                                <div class="text-right">
                                    <div class="text-lg font-semibold text-gray-900">
                                        $<?php echo number_format($appointment['service_price'], 2); ?>
                                    </div>
                                </div>
                                
                                <!-- Status Update Form -->
                                <form method="POST" class="flex items-center space-x-2">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                    <select name="status_id" class="text-sm border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?php echo $status['status_id']; ?>" <?php echo $appointment['status_id'] == $status['status_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($status['status_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" name="update_status" class="text-blue-600 hover:text-blue-800 text-sm">
                                        <i class="fas fa-save"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Patient Contact Info -->
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <div class="flex items-center space-x-6 text-sm text-gray-500">
                                <div>
                                    <i class="fas fa-phone mr-1"></i>
                                    <?php echo htmlspecialchars($appointment['pat_phone'] ?? 'N/A'); ?>
                                </div>
                                <div>
                                    <i class="fas fa-envelope mr-1"></i>
                                    <?php echo htmlspecialchars($appointment['pat_email']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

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

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
            <div>
                <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
                <p class="text-sm text-gray-600">Manage your appointments and records</p>
            </div>
            <div class="flex space-x-3">
                <a href="all-appointments.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-calendar-alt mr-2"></i>
                    View All Appointments
                </a>
                <a href="medical-records.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-file-medical mr-2"></i>
                    Medical Records
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

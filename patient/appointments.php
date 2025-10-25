<?php
$pageTitle = 'My Appointments - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['patient']);

$error = '';
$success = '';

// Get current patient ID
$patientId = $user['pat_id'];

// Handle appointment cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_appointment'])) {
    $appointmentId = $_POST['appointment_id'] ?? '';
    
    if ($appointmentId) {
        try {
            // Get cancelled status ID
            $cancelledStatusId = fetchOne("SELECT status_id FROM appointment_statuses WHERE status_name = 'Cancelled'")['status_id'];
            
            $sql = "UPDATE appointments SET status_id = :status_id WHERE appointment_id = :appointment_id AND pat_id = :pat_id";
            executeQuery($sql, [
                'status_id' => $cancelledStatusId,
                'appointment_id' => $appointmentId,
                'pat_id' => $patientId
            ]);
            
            $success = 'Appointment cancelled successfully!';
            
        } catch (Exception $e) {
            $error = 'Failed to cancel appointment. Please try again.';
        }
    }
}

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$searchQuery = "WHERE a.pat_id = :pat_id";
$searchParams = ['pat_id' => $patientId];

if ($statusFilter) {
    $searchQuery .= " AND a.status_id = :status";
    $searchParams['status'] = $statusFilter;
}

if ($dateFilter) {
    $searchQuery .= " AND a.appointment_date = :date";
    $searchParams['date'] = $dateFilter;
}

// Get patient's appointments
$appointments = fetchAll("
    SELECT a.*, d.doc_first_name, d.doc_last_name, d.doc_phone, d.doc_email,
           s.service_name, s.service_price, s.service_duration_minutes,
           st.status_name, st.status_color,
           sp.spec_name
    FROM appointments a
    JOIN doctors d ON a.doc_id = d.doc_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    LEFT JOIN specializations sp ON d.doc_specialization_id = sp.spec_id
    {$searchQuery}
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
", $searchParams);

// Get appointment statuses for filter
$statuses = fetchAll("SELECT status_id, status_name FROM appointment_statuses ORDER BY status_name");

// Get appointment statistics
$stats = [
    'total' => count($appointments),
    'upcoming' => 0,
    'completed' => 0,
    'cancelled' => 0
];

foreach ($appointments as $appointment) {
    switch ($appointment['status_name']) {
        case 'Scheduled':
            if (strtotime($appointment['appointment_date']) >= strtotime('today')) {
                $stats['upcoming']++;
            }
            break;
        case 'Completed':
            $stats['completed']++;
            break;
        case 'Cancelled':
            $stats['cancelled']++;
            break;
    }
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-gray-900">My Appointments</h1>
        <p class="text-gray-600">View and manage your medical appointments</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-calendar-alt text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Appointments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Upcoming</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['upcoming']; ?></p>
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
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['completed']; ?></p>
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
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['cancelled']; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
            <div>
                <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
                <p class="text-sm text-gray-600">Manage your appointments</p>
            </div>
            <div class="flex space-x-3">
                <a href="book-appointment.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    Book New Appointment
                </a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Filter by Status</label>
                <select id="status" name="status" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo $status['status_id']; ?>" <?php echo $statusFilter == $status['status_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status['status_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="date" class="block text-sm font-medium text-gray-700">Filter by Date</label>
                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>
                    Filter
                </button>
                <?php if ($statusFilter || $dateFilter): ?>
                    <a href="appointments.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Appointments List -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Appointment History (<?php echo count($appointments); ?>)</h3>
        </div>
        
        <?php if (empty($appointments)): ?>
            <div class="p-6 text-center">
                <i class="fas fa-calendar-times text-gray-400 text-4xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No appointments found</h3>
                <p class="text-gray-600 mb-4">You haven't booked any appointments yet.</p>
                <a href="book-appointment.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>
                    Book Your First Appointment
                </a>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($appointments as $appointment): ?>
                    <div class="p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-4">
                                    <div class="flex-shrink-0">
                                        <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                            <i class="fas fa-user-md text-blue-600"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-2">
                                            <h4 class="text-lg font-medium text-gray-900">
                                                Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                            </h4>
                                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                                <?php echo htmlspecialchars($appointment['status_name']); ?>
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-600">
                                            <?php echo htmlspecialchars($appointment['spec_name'] ?? 'General Practice'); ?>
                                        </p>
                                        <div class="mt-2 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-500">
                                            <div>
                                                <i class="fas fa-calendar mr-1"></i>
                                                <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                            </div>
                                            <div>
                                                <i class="fas fa-clock mr-1"></i>
                                                <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                            </div>
                                            <div>
                                                <i class="fas fa-concierge-bell mr-1"></i>
                                                <?php echo htmlspecialchars($appointment['service_name']); ?>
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
                            <div class="flex flex-col items-end space-y-2">
                                <div class="text-right">
                                    <div class="text-lg font-semibold text-gray-900">
                                        $<?php echo number_format($appointment['service_price'], 2); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php echo $appointment['service_duration_minutes']; ?> minutes
                                    </div>
                                </div>
                                <?php if ($appointment['status_name'] === 'Scheduled' && strtotime($appointment['appointment_date']) >= strtotime('today')): ?>
                                    <form method="POST" class="inline" onsubmit="return confirmCancel()">
                                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                        <button type="submit" name="cancel_appointment" class="text-red-600 hover:text-red-800 text-sm">
                                            <i class="fas fa-times mr-1"></i>
                                            Cancel
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Doctor Contact Info -->
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <div class="flex items-center space-x-6 text-sm text-gray-500">
                                <div>
                                    <i class="fas fa-phone mr-1"></i>
                                    <?php echo htmlspecialchars($appointment['doc_phone'] ?? 'N/A'); ?>
                                </div>
                                <div>
                                    <i class="fas fa-envelope mr-1"></i>
                                    <?php echo htmlspecialchars($appointment['doc_email']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function confirmCancel() {
    return confirm('Are you sure you want to cancel this appointment? This action cannot be undone.');
}
</script>

<?php require_once '../includes/footer.php'; ?>

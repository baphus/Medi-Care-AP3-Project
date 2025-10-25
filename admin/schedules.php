<?php
$pageTitle = 'Schedule Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        $doctorId = $_POST['doctor_id'] ?? '';
        $scheduleDate = $_POST['schedule_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $maxAppointments = $_POST['max_appointments'] ?? '';
        
        if (empty($doctorId) || empty($scheduleDate) || empty($startTime) || empty($endTime)) {
            $error = 'Please fill in all required fields.';
        } elseif (strtotime($startTime) >= strtotime($endTime)) {
            $error = 'End time must be after start time.';
        } else {
            try {
                $sql = "INSERT INTO schedules (doc_id, schedule_date, start_time, end_time, max_appointments) 
                        VALUES (:doc_id, :schedule_date, :start_time, :end_time, :max_appointments)";
                
                executeQuery($sql, [
                    'doc_id' => $doctorId,
                    'schedule_date' => $scheduleDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'max_appointments' => $maxAppointments ?: 10
                ]);
                
                $success = 'Schedule added successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to add schedule. Please try again.';
            }
        }
    }
    
    if (isset($_POST['update_schedule'])) {
        $scheduleId = $_POST['schedule_id'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $maxAppointments = $_POST['max_appointments'] ?? '';
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        
        if (empty($startTime) || empty($endTime)) {
            $error = 'Please fill in all required fields.';
        } elseif (strtotime($startTime) >= strtotime($endTime)) {
            $error = 'End time must be after start time.';
        } else {
            try {
                $sql = "UPDATE schedules SET start_time = :start_time, end_time = :end_time, 
                        max_appointments = :max_appointments, is_available = :is_available 
                        WHERE schedule_id = :schedule_id";
                
                executeQuery($sql, [
                    'schedule_id' => $scheduleId,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'max_appointments' => $maxAppointments ?: 10,
                    'is_available' => $isAvailable
                ]);
                
                $success = 'Schedule updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update schedule. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_schedule'])) {
        $scheduleId = $_POST['schedule_id'] ?? '';
        if ($scheduleId) {
            try {
                executeQuery("DELETE FROM schedules WHERE schedule_id = :schedule_id", ['schedule_id' => $scheduleId]);
                $success = 'Schedule deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete schedule. Please try again.';
            }
        }
    }
}

// Get search parameters
$doctorFilter = $_GET['doctor'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$searchQuery = "WHERE 1=1";
$searchParams = [];

if ($doctorFilter) {
    $searchQuery .= " AND s.doc_id = :doctor";
    $searchParams['doctor'] = $doctorFilter;
}

if ($dateFilter) {
    $searchQuery .= " AND s.schedule_date = :date";
    $searchParams['date'] = $dateFilter;
}

// Get all schedules with doctor info
$schedules = fetchAll("
    SELECT s.*, d.doc_first_name, d.doc_last_name, sp.spec_name,
           COUNT(a.appointment_id) as booked_appointments
    FROM schedules s
    JOIN doctors d ON s.doc_id = d.doc_id
    LEFT JOIN specializations sp ON d.doc_specialization_id = sp.spec_id
    LEFT JOIN appointments a ON s.doc_id = a.doc_id AND s.schedule_date = a.appointment_date
    {$searchQuery}
    GROUP BY s.schedule_id, s.doc_id, s.schedule_date, s.start_time, s.end_time, s.max_appointments, s.is_available, s.created_at, s.updated_at, d.doc_first_name, d.doc_last_name, sp.spec_name
    ORDER BY s.schedule_date DESC, s.start_time ASC
", $searchParams);

// Get doctors for dropdown
$doctors = fetchAll("SELECT doc_id, doc_first_name, doc_last_name FROM doctors WHERE doc_status = 'active' ORDER BY doc_first_name, doc_last_name");

// Get schedule for editing
$editSchedule = null;
if (isset($_GET['edit'])) {
    $editSchedule = fetchOne("SELECT * FROM schedules WHERE schedule_id = :schedule_id", ['schedule_id' => $_GET['edit']]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Schedule Management</h1>
            <p class="text-gray-600">Manage doctor schedules and availability</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Schedule
        </button>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <select name="doctor" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Doctors</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?php echo $doctor['doc_id']; ?>" <?php echo $doctorFilter == $doctor['doc_id'] ? 'selected' : ''; ?>>
                            Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="flex space-x-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>
                    Filter
                </button>
                <?php if ($doctorFilter || $dateFilter): ?>
                    <a href="schedules.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Add/Edit Schedule Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editSchedule ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editSchedule ? 'Edit Schedule' : 'Add New Schedule'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editSchedule): ?>
                <input type="hidden" name="schedule_id" value="<?php echo $editSchedule['schedule_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700">Doctor *</label>
                    <select id="doctor_id" name="doctor_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Doctor</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo $doctor['doc_id']; ?>" <?php echo ($editSchedule['doc_id'] ?? '') == $doctor['doc_id'] ? 'selected' : ''; ?>>
                                Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="schedule_date" class="block text-sm font-medium text-gray-700">Date *</label>
                    <input type="date" id="schedule_date" name="schedule_date" required
                        value="<?php echo $editSchedule['schedule_date'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="start_time" class="block text-sm font-medium text-gray-700">Start Time *</label>
                    <input type="time" id="start_time" name="start_time" required
                        value="<?php echo $editSchedule['start_time'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="end_time" class="block text-sm font-medium text-gray-700">End Time *</label>
                    <input type="time" id="end_time" name="end_time" required
                        value="<?php echo $editSchedule['end_time'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="max_appointments" class="block text-sm font-medium text-gray-700">Max Appointments</label>
                    <input type="number" id="max_appointments" name="max_appointments" min="1" max="50"
                        value="<?php echo $editSchedule['max_appointments'] ?? '10'; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <?php if ($editSchedule): ?>
                <div class="flex items-center">
                    <input type="checkbox" id="is_available" name="is_available" <?php echo ($editSchedule['is_available'] ?? true) ? 'checked' : ''; ?>
                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="is_available" class="ml-2 block text-sm text-gray-900">
                        Available for booking
                    </label>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editSchedule ? 'update_schedule' : 'add_schedule'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editSchedule ? 'Update Schedule' : 'Add Schedule'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Schedules Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Doctor Schedules (<?php echo count($schedules); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Availability</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <i class="fas fa-user-md text-blue-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            Dr. <?php echo htmlspecialchars($schedule['doc_first_name'] . ' ' . $schedule['doc_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($schedule['spec_name'] ?? 'General Practice'); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y', strtotime($schedule['schedule_date'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('g:i A', strtotime($schedule['start_time'])); ?> - 
                                <?php echo date('g:i A', strtotime($schedule['end_time'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $schedule['booked_appointments']; ?> / <?php echo $schedule['max_appointments']; ?> booked
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                    <?php echo $schedule['is_available'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo $schedule['is_available'] ? 'Available' : 'Unavailable'; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?php echo $schedule['schedule_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this schedule?')">
                                    <input type="hidden" name="schedule_id" value="<?php echo $schedule['schedule_id']; ?>">
                                    <button type="submit" name="delete_schedule" class="text-red-600 hover:text-red-900" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCreateForm() {
    const form = document.getElementById('createForm');
    form.classList.toggle('hidden');
    
    // Clear form if not editing
    if (form.classList.contains('hidden')) {
        window.location.href = 'schedules.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

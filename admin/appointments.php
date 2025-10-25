<?php
$pageTitle = 'Appointment Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_appointment'])) {
        $patientId = $_POST['patient_id'] ?? '';
        $doctorId = $_POST['doctor_id'] ?? '';
        $serviceId = $_POST['service_id'] ?? '';
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($patientId) || empty($doctorId) || empty($serviceId) || empty($appointmentDate) || empty($appointmentTime)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                // Generate appointment ID
                $appointmentId = generateAppointmentId();
                
                // Get default status (Scheduled)
                $statusId = fetchOne("SELECT status_id FROM appointment_statuses WHERE status_name = 'Scheduled'")['status_id'];
                
                $sql = "INSERT INTO appointments (appointment_id, pat_id, doc_id, service_id, status_id, 
                        appointment_date, appointment_time, appointment_notes) 
                        VALUES (:appointment_id, :pat_id, :doc_id, :service_id, :status_id, 
                        :appointment_date, :appointment_time, :notes)";
                
                executeQuery($sql, [
                    'appointment_id' => $appointmentId,
                    'pat_id' => $patientId,
                    'doc_id' => $doctorId,
                    'service_id' => $serviceId,
                    'status_id' => $statusId,
                    'appointment_date' => $appointmentDate,
                    'appointment_time' => $appointmentTime,
                    'notes' => $notes
                ]);
                
                $success = "Appointment created successfully! Appointment ID: {$appointmentId}";
                
            } catch (Exception $e) {
                $error = 'Failed to create appointment. Please try again.';
            }
        }
    }
    
    if (isset($_POST['update_appointment'])) {
        $appointmentId = $_POST['appointment_id'] ?? '';
        $patientId = $_POST['patient_id'] ?? '';
        $doctorId = $_POST['doctor_id'] ?? '';
        $serviceId = $_POST['service_id'] ?? '';
        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $statusId = $_POST['status_id'] ?? '';
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($patientId) || empty($doctorId) || empty($serviceId) || empty($appointmentDate) || empty($appointmentTime)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                $sql = "UPDATE appointments SET pat_id = :pat_id, doc_id = :doc_id, service_id = :service_id, 
                        appointment_date = :appointment_date, appointment_time = :appointment_time, 
                        status_id = :status_id, appointment_notes = :notes 
                        WHERE appointment_id = :appointment_id";
                
                executeQuery($sql, [
                    'appointment_id' => $appointmentId,
                    'pat_id' => $patientId,
                    'doc_id' => $doctorId,
                    'service_id' => $serviceId,
                    'appointment_date' => $appointmentDate,
                    'appointment_time' => $appointmentTime,
                    'status_id' => $statusId,
                    'notes' => $notes
                ]);
                
                $success = 'Appointment updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update appointment. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_appointment'])) {
        $appointmentId = $_POST['appointment_id'] ?? '';
        if ($appointmentId) {
            try {
                executeQuery("DELETE FROM appointments WHERE appointment_id = :appointment_id", ['appointment_id' => $appointmentId]);
                $success = 'Appointment deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete appointment. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$dateFilter = $_GET['date'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$doctorFilter = $_GET['doctor'] ?? '';

$searchQuery = "WHERE 1=1";
$searchParams = [];

if ($search) {
    $searchQuery .= " AND (a.appointment_id ILIKE :search OR p.pat_first_name ILIKE :search OR p.pat_last_name ILIKE :search)";
    $searchParams['search'] = "%{$search}%";
}

if ($dateFilter) {
    $searchQuery .= " AND a.appointment_date = :date";
    $searchParams['date'] = $dateFilter;
}

if ($statusFilter) {
    $searchQuery .= " AND a.status_id = :status";
    $searchParams['status'] = $statusFilter;
}

if ($doctorFilter) {
    $searchQuery .= " AND a.doc_id = :doctor";
    $searchParams['doctor'] = $doctorFilter;
}

// Get all appointments with related data
$appointments = fetchAll("
    SELECT a.*, p.pat_first_name, p.pat_last_name, p.pat_phone,
           d.doc_first_name, d.doc_last_name, d.doc_phone,
           s.service_name, s.service_price,
           st.status_name, st.status_color
    FROM appointments a
    JOIN patients p ON a.pat_id = p.pat_id
    JOIN doctors d ON a.doc_id = d.doc_id
    JOIN services s ON a.service_id = s.service_id
    JOIN appointment_statuses st ON a.status_id = st.status_id
    {$searchQuery}
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
", $searchParams);

// Get dropdown data
$patients = fetchAll("SELECT pat_id, pat_first_name, pat_last_name FROM patients ORDER BY pat_first_name, pat_last_name");
$doctors = fetchAll("SELECT doc_id, doc_first_name, doc_last_name FROM doctors WHERE doc_status = 'active' ORDER BY doc_first_name, doc_last_name");
$services = fetchAll("SELECT service_id, service_name, service_price FROM services ORDER BY service_name");
$statuses = fetchAll("SELECT status_id, status_name FROM appointment_statuses ORDER BY status_name");

// Get appointment for editing
$editAppointment = null;
if (isset($_GET['edit'])) {
    $editAppointment = fetchOne("
        SELECT a.*, p.pat_first_name, p.pat_last_name,
               d.doc_first_name, d.doc_last_name,
               s.service_name, st.status_name
        FROM appointments a
        JOIN patients p ON a.pat_id = p.pat_id
        JOIN doctors d ON a.doc_id = d.doc_id
        JOIN services s ON a.service_id = s.service_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        WHERE a.appointment_id = :appointment_id
    ", ['appointment_id' => $_GET['edit']]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Appointment Management</h1>
            <p class="text-gray-600">Manage patient appointments and schedules</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Create Appointment
        </button>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" placeholder="Search by ID or patient name..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <input type="date" name="date" value="<?php echo htmlspecialchars($dateFilter); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Statuses</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo $status['status_id']; ?>" <?php echo $statusFilter == $status['status_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status['status_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <div class="flex space-x-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>
                    Search
                </button>
                <?php if ($search || $dateFilter || $statusFilter || $doctorFilter): ?>
                    <a href="appointments.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Create/Edit Appointment Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editAppointment ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editAppointment ? 'Edit Appointment' : 'Create New Appointment'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editAppointment): ?>
                <input type="hidden" name="appointment_id" value="<?php echo $editAppointment['appointment_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="patient_id" class="block text-sm font-medium text-gray-700">Patient *</label>
                    <select id="patient_id" name="patient_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Patient</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo $patient['pat_id']; ?>" <?php echo ($editAppointment['pat_id'] ?? '') == $patient['pat_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($patient['pat_first_name'] . ' ' . $patient['pat_last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700">Doctor *</label>
                    <select id="doctor_id" name="doctor_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Doctor</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo $doctor['doc_id']; ?>" <?php echo ($editAppointment['doc_id'] ?? '') == $doctor['doc_id'] ? 'selected' : ''; ?>>
                                Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="service_id" class="block text-sm font-medium text-gray-700">Service *</label>
                    <select id="service_id" name="service_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Service</option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['service_id']; ?>" <?php echo ($editAppointment['service_id'] ?? '') == $service['service_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($service['service_name']); ?> - $<?php echo number_format($service['service_price'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <?php if ($editAppointment): ?>
                <div>
                    <label for="status_id" class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status_id" name="status_id"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?php echo $status['status_id']; ?>" <?php echo ($editAppointment['status_id'] ?? '') == $status['status_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['status_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700">Date *</label>
                    <input type="date" id="appointment_date" name="appointment_date" required
                        value="<?php echo $editAppointment['appointment_date'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="appointment_time" class="block text-sm font-medium text-gray-700">Time *</label>
                    <input type="time" id="appointment_time" name="appointment_time" required
                        value="<?php echo $editAppointment['appointment_time'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                <textarea id="notes" name="notes" rows="3"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editAppointment['appointment_notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editAppointment ? 'update_appointment' : 'create_appointment'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editAppointment ? 'Update Appointment' : 'Create Appointment'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Appointments Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Appointments (<?php echo count($appointments); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointment ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($appointment['appointment_id']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-purple-100 flex items-center justify-center">
                                            <i class="fas fa-user-injured text-purple-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($appointment['pat_phone'] ?? ''); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($appointment['doc_phone'] ?? ''); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo htmlspecialchars($appointment['service_name']); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    $<?php echo number_format($appointment['service_price'], 2); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $appointment['status_color']; ?>20; color: <?php echo $appointment['status_color']; ?>;">
                                    <?php echo htmlspecialchars($appointment['status_name']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?php echo $appointment['appointment_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this appointment?')">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['appointment_id']; ?>">
                                    <button type="submit" name="delete_appointment" class="text-red-600 hover:text-red-900" title="Delete">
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
        window.location.href = 'appointments.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

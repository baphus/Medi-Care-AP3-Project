<?php
$pageTitle = 'Book Appointment - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['patient']);

$error = '';
$success = '';

// Get current patient ID
$patientId = $user['pat_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    $doctorId = $_POST['doctor_id'] ?? '';
    $serviceId = $_POST['service_id'] ?? '';
    $appointmentDate = $_POST['appointment_date'] ?? '';
    $appointmentTime = $_POST['appointment_time'] ?? '';
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if (empty($doctorId) || empty($serviceId) || empty($appointmentDate) || empty($appointmentTime)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Check if the selected time slot is available
        $existingAppointment = fetchOne("
            SELECT appointment_id FROM appointments 
            WHERE doc_id = :doc_id AND appointment_date = :date AND appointment_time = :time
        ", [
            'doc_id' => $doctorId,
            'date' => $appointmentDate,
            'time' => $appointmentTime
        ]);
        
        if ($existingAppointment) {
            $error = 'This time slot is already booked. Please select a different time.';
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
                
                $success = "Appointment booked successfully! Your Appointment ID is: <strong>{$appointmentId}</strong>. Please save this ID for your records.";
                
            } catch (Exception $e) {
                $error = 'Failed to book appointment. Please try again.';
            }
        }
    }
}

// Get available doctors with their specializations
$doctors = fetchAll("
    SELECT d.*, s.spec_name
    FROM doctors d
    LEFT JOIN specializations s ON d.doc_specialization_id = s.spec_id
    WHERE d.doc_status = 'active'
    ORDER BY s.spec_name, d.doc_first_name, d.doc_last_name
");

// Get available services
$services = fetchAll("SELECT service_id, service_name, service_price, service_duration_minutes FROM services ORDER BY service_name");

// Get doctor schedules for the selected date
$availableSlots = [];
if (isset($_GET['doctor']) && isset($_GET['date'])) {
    $selectedDoctor = $_GET['doctor'];
    $selectedDate = $_GET['date'];
    
    // Get doctor's schedule for the selected date
    $schedule = fetchOne("
        SELECT * FROM schedules 
        WHERE doc_id = :doc_id AND schedule_date = :date AND is_available = true
    ", ['doc_id' => $selectedDoctor, 'date' => $selectedDate]);
    
    if ($schedule) {
        // Generate time slots based on schedule
        $startTime = strtotime($schedule['start_time']);
        $endTime = strtotime($schedule['end_time']);
        $slotDuration = 30 * 60; // 30 minutes in seconds
        
        for ($time = $startTime; $time < $endTime; $time += $slotDuration) {
            $timeStr = date('H:i:s', $time);
            
            // Check if this slot is already booked
            $booked = fetchOne("
                SELECT appointment_id FROM appointments 
                WHERE doc_id = :doc_id AND appointment_date = :date AND appointment_time = :time
            ", ['doc_id' => $selectedDoctor, 'date' => $selectedDate, 'time' => $timeStr]);
            
            if (!$booked) {
                $availableSlots[] = [
                    'time' => $timeStr,
                    'display' => date('g:i A', $time)
                ];
            }
        }
    }
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Book an Appointment</h1>
        <p class="text-gray-600">Schedule your medical appointment with our qualified doctors</p>
    </div>

    <!-- Booking Form -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Appointment Details</h3>
        
        <form method="POST" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="doctor_id" class="block text-sm font-medium text-gray-700">Select Doctor *</label>
                    <select id="doctor_id" name="doctor_id" required onchange="loadDoctorSchedule()"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Choose a doctor</option>
                        <?php 
                        $currentSpecialization = '';
                        foreach ($doctors as $doctor): 
                            if ($currentSpecialization !== $doctor['spec_name']) {
                                if ($currentSpecialization !== '') echo '</optgroup>';
                                echo '<optgroup label="' . htmlspecialchars($doctor['spec_name'] ?? 'General Practice') . '">';
                                $currentSpecialization = $doctor['spec_name'];
                            }
                        ?>
                            <option value="<?php echo $doctor['doc_id']; ?>" <?php echo ($_POST['doctor_id'] ?? '') == $doctor['doc_id'] ? 'selected' : ''; ?>>
                                Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                                <?php if ($doctor['doc_experience_years']): ?>
                                    (<?php echo $doctor['doc_experience_years']; ?> years exp.)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($currentSpecialization !== '') echo '</optgroup>'; ?>
                    </select>
                </div>
                
                <div>
                    <label for="service_id" class="block text-sm font-medium text-gray-700">Select Service *</label>
                    <select id="service_id" name="service_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Choose a service</option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['service_id']; ?>" <?php echo ($_POST['service_id'] ?? '') == $service['service_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($service['service_name']); ?> 
                                - $<?php echo number_format($service['service_price'], 2); ?>
                                (<?php echo $service['service_duration_minutes']; ?> min)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="appointment_date" class="block text-sm font-medium text-gray-700">Select Date *</label>
                    <input type="date" id="appointment_date" name="appointment_date" required 
                        min="<?php echo date('Y-m-d'); ?>" onchange="loadDoctorSchedule()"
                        value="<?php echo $_POST['appointment_date'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="appointment_time" class="block text-sm font-medium text-gray-700">Select Time *</label>
                    <select id="appointment_time" name="appointment_time" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Choose a time slot</option>
                        <?php foreach ($availableSlots as $slot): ?>
                            <option value="<?php echo $slot['time']; ?>" <?php echo ($_POST['appointment_time'] ?? '') == $slot['time'] ? 'selected' : ''; ?>>
                                <?php echo $slot['display']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($availableSlots) && isset($_GET['doctor']) && isset($_GET['date'])): ?>
                        <p class="mt-1 text-sm text-red-600">No available time slots for the selected date.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700">Additional Notes</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Any specific concerns or information you'd like to share with the doctor..."
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">Important Information</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <ul class="list-disc list-inside space-y-1">
                                <li>Please arrive 15 minutes before your scheduled appointment time</li>
                                <li>Bring a valid ID and your insurance card (if applicable)</li>
                                <li>You can cancel or reschedule your appointment up to 24 hours in advance</li>
                                <li>Late arrivals may result in appointment cancellation</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" name="book_appointment" 
                    class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <i class="fas fa-calendar-plus mr-2"></i>
                    Book Appointment
                </button>
            </div>
        </form>
    </div>

    <!-- Available Doctors Info -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Available Doctors</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php 
            $currentSpecialization = '';
            foreach ($doctors as $doctor): 
                if ($currentSpecialization !== $doctor['spec_name']) {
                    if ($currentSpecialization !== '') echo '</div>';
                    echo '<div class="col-span-full"><h4 class="text-md font-medium text-gray-800 mb-2">' . htmlspecialchars($doctor['spec_name'] ?? 'General Practice') . '</h4></div><div class="col-span-full grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
                    $currentSpecialization = $doctor['spec_name'];
                }
            ?>
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center mb-2">
                        <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                            <i class="fas fa-user-md text-blue-600"></i>
                        </div>
                        <div>
                            <h5 class="text-sm font-medium text-gray-900">
                                Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                            </h5>
                            <p class="text-xs text-gray-500">
                                <?php echo $doctor['doc_experience_years'] ? $doctor['doc_experience_years'] . ' years experience' : 'Experienced'; ?>
                            </p>
                        </div>
                    </div>
                    <?php if ($doctor['doc_consultation_fee']): ?>
                        <p class="text-sm text-gray-600">
                            Consultation Fee: $<?php echo number_format($doctor['doc_consultation_fee'], 2); ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($doctor['doc_bio']): ?>
                        <p class="text-xs text-gray-500 mt-2">
                            <?php echo htmlspecialchars(substr($doctor['doc_bio'], 0, 100)) . (strlen($doctor['doc_bio']) > 100 ? '...' : ''); ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if ($currentSpecialization !== '') echo '</div>'; ?>
        </div>
    </div>
</div>

<script>
function loadDoctorSchedule() {
    const doctorId = document.getElementById('doctor_id').value;
    const date = document.getElementById('appointment_date').value;
    
    if (doctorId && date) {
        window.location.href = `?doctor=${doctorId}&date=${date}`;
    }
}

// Auto-populate time slots when page loads with parameters
document.addEventListener('DOMContentLoaded', function() {
    const doctorId = document.getElementById('doctor_id').value;
    const date = document.getElementById('appointment_date').value;
    
    if (doctorId && date) {
        loadDoctorSchedule();
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>

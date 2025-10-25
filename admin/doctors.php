<?php
$pageTitle = 'Doctor Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_doctor'])) {
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $licenseNumber = sanitizeInput($_POST['license_number'] ?? '');
        $specializationId = $_POST['specialization_id'] ?? '';
        $experienceYears = $_POST['experience_years'] ?? '';
        $consultationFee = $_POST['consultation_fee'] ?? '';
        $qualification = sanitizeInput($_POST['qualification'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        
        if (empty($firstName) || empty($lastName) || empty($email) || empty($licenseNumber)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if email or license already exists
            $existingDoctor = fetchOne("SELECT doc_id FROM doctors WHERE doc_email = :email OR doc_license_number = :license", 
                ['email' => $email, 'license' => $licenseNumber]);
            if ($existingDoctor) {
                $error = 'Email address or license number is already registered.';
            } else {
                try {
                    $sql = "INSERT INTO doctors (doc_first_name, doc_last_name, doc_email, doc_phone, 
                            doc_license_number, doc_specialization_id, doc_experience_years, doc_consultation_fee, 
                            doc_qualification, doc_bio) 
                            VALUES (:first_name, :last_name, :email, :phone, :license_number, :specialization_id, 
                            :experience_years, :consultation_fee, :qualification, :bio)";
                    
                    executeQuery($sql, [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'phone' => $phone,
                        'license_number' => $licenseNumber,
                        'specialization_id' => $specializationId ?: null,
                        'experience_years' => $experienceYears ?: null,
                        'consultation_fee' => $consultationFee ?: null,
                        'qualification' => $qualification,
                        'bio' => $bio
                    ]);
                    
                    $success = 'Doctor added successfully!';
                    
                } catch (Exception $e) {
                    $error = 'Failed to add doctor. Please try again.';
                }
            }
        }
    }
    
    if (isset($_POST['update_doctor'])) {
        $docId = $_POST['doc_id'] ?? '';
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $licenseNumber = sanitizeInput($_POST['license_number'] ?? '');
        $specializationId = $_POST['specialization_id'] ?? '';
        $experienceYears = $_POST['experience_years'] ?? '';
        $consultationFee = $_POST['consultation_fee'] ?? '';
        $qualification = sanitizeInput($_POST['qualification'] ?? '');
        $bio = sanitizeInput($_POST['bio'] ?? '');
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if (empty($firstName) || empty($lastName) || empty($email) || empty($licenseNumber)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                $sql = "UPDATE doctors SET doc_first_name = :first_name, doc_last_name = :last_name, 
                        doc_email = :email, doc_phone = :phone, doc_license_number = :license_number, 
                        doc_specialization_id = :specialization_id, doc_experience_years = :experience_years, 
                        doc_consultation_fee = :consultation_fee, doc_qualification = :qualification, 
                        doc_bio = :bio, doc_status = :status 
                        WHERE doc_id = :doc_id";
                
                executeQuery($sql, [
                    'doc_id' => $docId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'license_number' => $licenseNumber,
                    'specialization_id' => $specializationId ?: null,
                    'experience_years' => $experienceYears ?: null,
                    'consultation_fee' => $consultationFee ?: null,
                    'qualification' => $qualification,
                    'bio' => $bio,
                    'status' => $status
                ]);
                
                $success = 'Doctor updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update doctor. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_doctor'])) {
        $docId = $_POST['doc_id'] ?? '';
        if ($docId) {
            try {
                executeQuery("DELETE FROM doctors WHERE doc_id = :doc_id", ['doc_id' => $docId]);
                $success = 'Doctor deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete doctor. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$specializationFilter = $_GET['specialization'] ?? '';
$searchQuery = "WHERE 1=1";
$searchParams = [];

if ($search) {
    $searchQuery .= " AND (d.doc_first_name ILIKE :search OR d.doc_last_name ILIKE :search OR d.doc_email ILIKE :search)";
    $searchParams['search'] = "%{$search}%";
}

if ($specializationFilter) {
    $searchQuery .= " AND d.doc_specialization_id = :specialization";
    $searchParams['specialization'] = $specializationFilter;
}

// Get all doctors with specialization info
$doctors = fetchAll("
    SELECT d.*, s.spec_name
    FROM doctors d
    LEFT JOIN specializations s ON d.doc_specialization_id = s.spec_id
    {$searchQuery}
    ORDER BY d.doc_first_name, d.doc_last_name
", $searchParams);

// Get specializations for filter dropdown
$specializations = fetchAll("SELECT spec_id, spec_name FROM specializations ORDER BY spec_name");

// Get doctor for editing
$editDoctor = null;
if (isset($_GET['edit'])) {
    $editDoctor = fetchOne("SELECT * FROM doctors WHERE doc_id = :doc_id", ['doc_id' => $_GET['edit']]);
}

// Get appointment statistics for a doctor
$appointmentStats = [];
if (isset($_GET['view_appointments'])) {
    $docId = $_GET['view_appointments'];
    $appointmentStats = [
        'today' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date = CURRENT_DATE", ['doc_id' => $docId])['count'],
        'upcoming' => fetchOne("SELECT COUNT(*) as count FROM appointments WHERE doc_id = :doc_id AND appointment_date > CURRENT_DATE", ['doc_id' => $docId])['count'],
        'completed' => fetchOne("SELECT COUNT(*) as count FROM appointments a JOIN appointment_statuses s ON a.status_id = s.status_id WHERE a.doc_id = :doc_id AND s.status_name = 'Completed'", ['doc_id' => $docId])['count']
    ];
    
    $recentAppointments = fetchAll("
        SELECT a.*, p.pat_first_name, p.pat_last_name, s.service_name, st.status_name, st.status_color
        FROM appointments a
        JOIN patients p ON a.pat_id = p.pat_id
        JOIN services s ON a.service_id = s.service_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        WHERE a.doc_id = :doc_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 10
    ", ['doc_id' => $docId]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Doctor Management</h1>
            <p class="text-gray-600">Manage doctors and their specializations</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Doctor
        </button>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="flex space-x-4">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Search by name or email..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="w-48">
                <select name="specialization" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Specializations</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?php echo $spec['spec_id']; ?>" <?php echo $specializationFilter == $spec['spec_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($spec['spec_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                <i class="fas fa-search mr-2"></i>
                Search
            </button>
            <?php if ($search || $specializationFilter): ?>
                <a href="doctors.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Add/Edit Doctor Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editDoctor ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editDoctor ? 'Edit Doctor' : 'Add New Doctor'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editDoctor): ?>
                <input type="hidden" name="doc_id" value="<?php echo $editDoctor['doc_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required
                        value="<?php echo htmlspecialchars($editDoctor['doc_first_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required
                        value="<?php echo htmlspecialchars($editDoctor['doc_last_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address *</label>
                    <input type="email" id="email" name="email" required
                        value="<?php echo htmlspecialchars($editDoctor['doc_email'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                        value="<?php echo htmlspecialchars($editDoctor['doc_phone'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="license_number" class="block text-sm font-medium text-gray-700">License Number *</label>
                    <input type="text" id="license_number" name="license_number" required
                        value="<?php echo htmlspecialchars($editDoctor['doc_license_number'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="specialization_id" class="block text-sm font-medium text-gray-700">Specialization</label>
                    <select id="specialization_id" name="specialization_id"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Specialization</option>
                        <?php foreach ($specializations as $spec): ?>
                            <option value="<?php echo $spec['spec_id']; ?>" <?php echo ($editDoctor['doc_specialization_id'] ?? '') == $spec['spec_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($spec['spec_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="experience_years" class="block text-sm font-medium text-gray-700">Experience (Years)</label>
                    <input type="number" id="experience_years" name="experience_years" min="0"
                        value="<?php echo $editDoctor['doc_experience_years'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="consultation_fee" class="block text-sm font-medium text-gray-700">Consultation Fee</label>
                    <input type="number" id="consultation_fee" name="consultation_fee" step="0.01" min="0"
                        value="<?php echo $editDoctor['doc_consultation_fee'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div>
                <label for="qualification" class="block text-sm font-medium text-gray-700">Qualification</label>
                <textarea id="qualification" name="qualification" rows="2"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editDoctor['doc_qualification'] ?? ''); ?></textarea>
            </div>
            
            <div>
                <label for="bio" class="block text-sm font-medium text-gray-700">Bio</label>
                <textarea id="bio" name="bio" rows="3"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editDoctor['doc_bio'] ?? ''); ?></textarea>
            </div>
            
            <?php if ($editDoctor): ?>
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="status" name="status"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="active" <?php echo ($editDoctor['doc_status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($editDoctor['doc_status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editDoctor ? 'update_doctor' : 'add_doctor'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editDoctor ? 'Update Doctor' : 'Add Doctor'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Doctors Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Doctors (<?php echo count($doctors); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Specialization</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fee</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($doctors as $doctor): ?>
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
                                            Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($doctor['doc_email']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($doctor['spec_name'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $doctor['doc_experience_years'] ? $doctor['doc_experience_years'] . ' years' : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $doctor['doc_consultation_fee'] ? '$' . number_format($doctor['doc_consultation_fee'], 2) : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                    <?php echo ($doctor['doc_status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ucfirst($doctor['doc_status'] ?? 'active'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?view_appointments=<?php echo $doctor['doc_id']; ?>" class="text-green-600 hover:text-green-900" title="View Appointments">
                                    <i class="fas fa-calendar-check"></i>
                                </a>
                                <a href="?edit=<?php echo $doctor['doc_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this doctor?')">
                                    <input type="hidden" name="doc_id" value="<?php echo $doctor['doc_id']; ?>">
                                    <button type="submit" name="delete_doctor" class="text-red-600 hover:text-red-900" title="Delete">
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

    <!-- Doctor Appointments Modal -->
    <?php if (isset($appointmentStats) && !empty($appointmentStats)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-medium text-gray-900">Doctor Appointments</h3>
                    <a href="doctors.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
            
            <!-- Appointment Statistics -->
            <div class="px-6 py-4 bg-gray-50">
                <div class="grid grid-cols-3 gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600"><?php echo $appointmentStats['today']; ?></div>
                        <div class="text-sm text-gray-500">Today</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-yellow-600"><?php echo $appointmentStats['upcoming']; ?></div>
                        <div class="text-sm text-gray-500">Upcoming</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600"><?php echo $appointmentStats['completed']; ?></div>
                        <div class="text-sm text-gray-500">Completed</div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recentAppointments as $appointment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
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
    <?php endif; ?>
</div>

<script>
function toggleCreateForm() {
    const form = document.getElementById('createForm');
    form.classList.toggle('hidden');
    
    // Clear form if not editing
    if (form.classList.contains('hidden')) {
        window.location.href = 'doctors.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

<?php
$pageTitle = 'Patient Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_patient'])) {
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $dateOfBirth = $_POST['date_of_birth'] ?? '';
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $emergencyContact = sanitizeInput($_POST['emergency_contact'] ?? '');
        $emergencyPhone = sanitizeInput($_POST['emergency_phone'] ?? '');
        $medicalHistory = sanitizeInput($_POST['medical_history'] ?? '');
        $allergies = sanitizeInput($_POST['allergies'] ?? '');
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $insuranceNumber = sanitizeInput($_POST['insurance_number'] ?? '');
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if email already exists
            $existingPatient = fetchOne("SELECT pat_id FROM patients WHERE pat_email = :email", ['email' => $email]);
            if ($existingPatient) {
                $error = 'Email address is already registered.';
            } else {
                try {
                    $sql = "INSERT INTO patients (pat_first_name, pat_last_name, pat_email, pat_phone, 
                            pat_date_of_birth, pat_gender, pat_address, pat_emergency_contact, pat_emergency_phone,
                            pat_medical_history, pat_allergies, pat_insurance_provider, pat_insurance_number) 
                            VALUES (:first_name, :last_name, :email, :phone, :date_of_birth, :gender, :address, 
                            :emergency_contact, :emergency_phone, :medical_history, :allergies, :insurance_provider, :insurance_number)";
                    
                    executeQuery($sql, [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'phone' => $phone,
                        'date_of_birth' => $dateOfBirth ?: null,
                        'gender' => $gender,
                        'address' => $address,
                        'emergency_contact' => $emergencyContact,
                        'emergency_phone' => $emergencyPhone,
                        'medical_history' => $medicalHistory,
                        'allergies' => $allergies,
                        'insurance_provider' => $insuranceProvider,
                        'insurance_number' => $insuranceNumber
                    ]);
                    
                    $success = 'Patient added successfully!';
                    
                } catch (Exception $e) {
                    $error = 'Failed to add patient. Please try again.';
                }
            }
        }
    }
    
    if (isset($_POST['update_patient'])) {
        $patId = $_POST['pat_id'] ?? '';
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $dateOfBirth = $_POST['date_of_birth'] ?? '';
        $gender = sanitizeInput($_POST['gender'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $emergencyContact = sanitizeInput($_POST['emergency_contact'] ?? '');
        $emergencyPhone = sanitizeInput($_POST['emergency_phone'] ?? '');
        $medicalHistory = sanitizeInput($_POST['medical_history'] ?? '');
        $allergies = sanitizeInput($_POST['allergies'] ?? '');
        $insuranceProvider = sanitizeInput($_POST['insurance_provider'] ?? '');
        $insuranceNumber = sanitizeInput($_POST['insurance_number'] ?? '');
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                $sql = "UPDATE patients SET pat_first_name = :first_name, pat_last_name = :last_name, 
                        pat_email = :email, pat_phone = :phone, pat_date_of_birth = :date_of_birth, 
                        pat_gender = :gender, pat_address = :address, pat_emergency_contact = :emergency_contact, 
                        pat_emergency_phone = :emergency_phone, pat_medical_history = :medical_history, 
                        pat_allergies = :allergies, pat_insurance_provider = :insurance_provider, 
                        pat_insurance_number = :insurance_number 
                        WHERE pat_id = :pat_id";
                
                executeQuery($sql, [
                    'pat_id' => $patId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'date_of_birth' => $dateOfBirth ?: null,
                    'gender' => $gender,
                    'address' => $address,
                    'emergency_contact' => $emergencyContact,
                    'emergency_phone' => $emergencyPhone,
                    'medical_history' => $medicalHistory,
                    'allergies' => $allergies,
                    'insurance_provider' => $insuranceProvider,
                    'insurance_number' => $insuranceNumber
                ]);
                
                $success = 'Patient updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update patient. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_patient'])) {
        $patId = $_POST['pat_id'] ?? '';
        if ($patId) {
            try {
                executeQuery("DELETE FROM patients WHERE pat_id = :pat_id", ['pat_id' => $patId]);
                $success = 'Patient deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete patient. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$searchQuery = $search ? "WHERE (pat_first_name ILIKE :search OR pat_last_name ILIKE :search OR pat_email ILIKE :search)" : "";
$searchParams = $search ? ['search' => "%{$search}%"] : [];

// Get all patients
$patients = fetchAll("
    SELECT * FROM patients 
    {$searchQuery}
    ORDER BY pat_first_name, pat_last_name
", $searchParams);

// Get patient for editing
$editPatient = null;
if (isset($_GET['edit'])) {
    $editPatient = fetchOne("SELECT * FROM patients WHERE pat_id = :pat_id", ['pat_id' => $_GET['edit']]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Patient Management</h1>
            <p class="text-gray-600">Manage patient records and information</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Patient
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
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                <i class="fas fa-search mr-2"></i>
                Search
            </button>
            <?php if ($search): ?>
                <a href="patients.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Add/Edit Patient Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editPatient ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editPatient ? 'Edit Patient' : 'Add New Patient'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editPatient): ?>
                <input type="hidden" name="pat_id" value="<?php echo $editPatient['pat_id']; ?>">
            <?php endif; ?>
            
            <!-- Personal Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required
                        value="<?php echo htmlspecialchars($editPatient['pat_first_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required
                        value="<?php echo htmlspecialchars($editPatient['pat_last_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address *</label>
                    <input type="email" id="email" name="email" required
                        value="<?php echo htmlspecialchars($editPatient['pat_email'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                        value="<?php echo htmlspecialchars($editPatient['pat_phone'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="date_of_birth" class="block text-sm font-medium text-gray-700">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth"
                        value="<?php echo $editPatient['pat_date_of_birth'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="gender" class="block text-sm font-medium text-gray-700">Gender</label>
                    <select id="gender" name="gender"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select gender</option>
                        <option value="Male" <?php echo ($editPatient['pat_gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo ($editPatient['pat_gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo ($editPatient['pat_gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
            </div>
            
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700">Address</label>
                <textarea id="address" name="address" rows="3"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editPatient['pat_address'] ?? ''); ?></textarea>
            </div>
            
            <!-- Emergency Contact -->
            <div class="border-t pt-4">
                <h4 class="text-md font-medium text-gray-900 mb-3">Emergency Contact</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="emergency_contact" class="block text-sm font-medium text-gray-700">Emergency Contact Name</label>
                        <input type="text" id="emergency_contact" name="emergency_contact"
                            value="<?php echo htmlspecialchars($editPatient['pat_emergency_contact'] ?? ''); ?>"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="emergency_phone" class="block text-sm font-medium text-gray-700">Emergency Contact Phone</label>
                        <input type="tel" id="emergency_phone" name="emergency_phone"
                            value="<?php echo htmlspecialchars($editPatient['pat_emergency_phone'] ?? ''); ?>"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
            
            <!-- Medical Information -->
            <div class="border-t pt-4">
                <h4 class="text-md font-medium text-gray-900 mb-3">Medical Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="medical_history" class="block text-sm font-medium text-gray-700">Medical History</label>
                        <textarea id="medical_history" name="medical_history" rows="3"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editPatient['pat_medical_history'] ?? ''); ?></textarea>
                    </div>
                    
                    <div>
                        <label for="allergies" class="block text-sm font-medium text-gray-700">Allergies</label>
                        <textarea id="allergies" name="allergies" rows="3"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editPatient['pat_allergies'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Insurance Information -->
            <div class="border-t pt-4">
                <h4 class="text-md font-medium text-gray-900 mb-3">Insurance Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="insurance_provider" class="block text-sm font-medium text-gray-700">Insurance Provider</label>
                        <input type="text" id="insurance_provider" name="insurance_provider"
                            value="<?php echo htmlspecialchars($editPatient['pat_insurance_provider'] ?? ''); ?>"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="insurance_number" class="block text-sm font-medium text-gray-700">Insurance Number</label>
                        <input type="text" id="insurance_number" name="insurance_number"
                            value="<?php echo htmlspecialchars($editPatient['pat_insurance_number'] ?? ''); ?>"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editPatient ? 'update_patient' : 'add_patient'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editPatient ? 'Update Patient' : 'Add Patient'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Patients Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Patients (<?php echo count($patients); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gender</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($patients as $patient): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-purple-100 flex items-center justify-center">
                                            <i class="fas fa-user-injured text-purple-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($patient['pat_first_name'] . ' ' . $patient['pat_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: <?php echo $patient['pat_id']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($patient['pat_email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($patient['pat_phone'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                if ($patient['pat_date_of_birth']) {
                                    $age = date_diff(date_create($patient['pat_date_of_birth']), date_create('today'))->y;
                                    echo $age . ' years';
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($patient['pat_gender'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?php echo $patient['pat_id']; ?>" class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this patient?')">
                                    <input type="hidden" name="pat_id" value="<?php echo $patient['pat_id']; ?>">
                                    <button type="submit" name="delete_patient" class="text-red-600 hover:text-red-900">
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
        window.location.href = 'patients.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

<?php
$pageTitle = 'Specialization Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_specialization'])) {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Please fill in the specialization name.';
        } else {
            // Check if specialization already exists
            $existingSpec = fetchOne("SELECT spec_id FROM specializations WHERE spec_name = :name", ['name' => $name]);
            if ($existingSpec) {
                $error = 'Specialization already exists.';
            } else {
                try {
                    $sql = "INSERT INTO specializations (spec_name, spec_description) VALUES (:name, :description)";
                    executeQuery($sql, ['name' => $name, 'description' => $description]);
                    $success = 'Specialization added successfully!';
                } catch (Exception $e) {
                    $error = 'Failed to add specialization. Please try again.';
                }
            }
        }
    }
    
    if (isset($_POST['update_specialization'])) {
        $specId = $_POST['spec_id'] ?? '';
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        
        if (empty($name)) {
            $error = 'Please fill in the specialization name.';
        } else {
            try {
                $sql = "UPDATE specializations SET spec_name = :name, spec_description = :description WHERE spec_id = :spec_id";
                executeQuery($sql, ['spec_id' => $specId, 'name' => $name, 'description' => $description]);
                $success = 'Specialization updated successfully!';
            } catch (Exception $e) {
                $error = 'Failed to update specialization. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_specialization'])) {
        $specId = $_POST['spec_id'] ?? '';
        if ($specId) {
            try {
                // Check if specialization is being used by doctors
                $doctorsUsingSpec = fetchOne("SELECT COUNT(*) as count FROM doctors WHERE doc_specialization_id = :spec_id", ['spec_id' => $specId]);
                if ($doctorsUsingSpec['count'] > 0) {
                    $error = 'Cannot delete specialization. It is being used by ' . $doctorsUsingSpec['count'] . ' doctor(s).';
                } else {
                    executeQuery("DELETE FROM specializations WHERE spec_id = :spec_id", ['spec_id' => $specId]);
                    $success = 'Specialization deleted successfully!';
                }
            } catch (Exception $e) {
                $error = 'Failed to delete specialization. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$searchQuery = $search ? "WHERE spec_name ILIKE :search" : "";
$searchParams = $search ? ['search' => "%{$search}%"] : [];

// Get all specializations with doctor count
$specializations = fetchAll("
    SELECT s.*, COUNT(d.doc_id) as doctor_count
    FROM specializations s
    LEFT JOIN doctors d ON s.spec_id = d.doc_specialization_id
    {$searchQuery}
    GROUP BY s.spec_id, s.spec_name, s.spec_description, s.created_at, s.updated_at
    ORDER BY s.spec_name
", $searchParams);

// Get specialization for editing
$editSpecialization = null;
if (isset($_GET['edit'])) {
    $editSpecialization = fetchOne("SELECT * FROM specializations WHERE spec_id = :spec_id", ['spec_id' => $_GET['edit']]);
}

// Get doctors for a specific specialization
$specializationDoctors = [];
if (isset($_GET['view_doctors'])) {
    $specializationDoctors = fetchAll("
        SELECT d.*, s.spec_name
        FROM doctors d
        JOIN specializations s ON d.doc_specialization_id = s.spec_id
        WHERE d.doc_specialization_id = :spec_id
        ORDER BY d.doc_first_name, d.doc_last_name
    ", ['spec_id' => $_GET['view_doctors']]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Specialization Management</h1>
            <p class="text-gray-600">Manage medical specializations and view associated doctors</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Specialization
        </button>
    </div>

    <!-- Search -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="flex space-x-4">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Search specializations..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                <i class="fas fa-search mr-2"></i>
                Search
            </button>
            <?php if ($search): ?>
                <a href="specializations.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Add/Edit Specialization Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editSpecialization ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editSpecialization ? 'Edit Specialization' : 'Add New Specialization'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editSpecialization): ?>
                <input type="hidden" name="spec_id" value="<?php echo $editSpecialization['spec_id']; ?>">
            <?php endif; ?>
            
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Specialization Name *</label>
                <input type="text" id="name" name="name" required
                    value="<?php echo htmlspecialchars($editSpecialization['spec_name'] ?? ''); ?>"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="3"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editSpecialization['spec_description'] ?? ''); ?></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editSpecialization ? 'update_specialization' : 'add_specialization'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editSpecialization ? 'Update Specialization' : 'Add Specialization'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Specializations Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Specializations (<?php echo count($specializations); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctors</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($specializations as $spec): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                                            <i class="fas fa-graduation-cap text-green-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($spec['spec_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: <?php echo $spec['spec_id']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo htmlspecialchars($spec['spec_description'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <?php echo $spec['doctor_count']; ?> doctor(s)
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y', strtotime($spec['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?view_doctors=<?php echo $spec['spec_id']; ?>" class="text-green-600 hover:text-green-900" title="View Doctors">
                                    <i class="fas fa-user-md"></i>
                                </a>
                                <a href="?edit=<?php echo $spec['spec_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this specialization?')">
                                    <input type="hidden" name="spec_id" value="<?php echo $spec['spec_id']; ?>">
                                    <button type="submit" name="delete_specialization" class="text-red-600 hover:text-red-900" title="Delete">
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

    <!-- Doctors in Specialization Modal -->
    <?php if (!empty($specializationDoctors)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-medium text-gray-900">
                        Doctors in <?php echo htmlspecialchars($specializationDoctors[0]['spec_name']); ?>
                    </h3>
                    <a href="specializations.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Experience</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($specializationDoctors as $doctor): ?>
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
                                                License: <?php echo htmlspecialchars($doctor['doc_license_number'] ?? '-'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($doctor['doc_email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($doctor['doc_phone'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $doctor['doc_experience_years'] ? $doctor['doc_experience_years'] . ' years' : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                        <?php echo ($doctor['doc_status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo ucfirst($doctor['doc_status'] ?? 'active'); ?>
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
        window.location.href = 'specializations.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

<?php
$pageTitle = 'Staff Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_staff'])) {
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $position = sanitizeInput($_POST['position'] ?? '');
        $hireDate = $_POST['hire_date'] ?? '';
        $salary = $_POST['salary'] ?? '';
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if email already exists
            $existingStaff = fetchOne("SELECT staff_id FROM staff WHERE staff_email = :email", ['email' => $email]);
            if ($existingStaff) {
                $error = 'Email address is already registered.';
            } else {
                try {
                    $sql = "INSERT INTO staff (staff_first_name, staff_last_name, staff_email, staff_phone, 
                            staff_position, staff_hire_date, staff_salary) 
                            VALUES (:first_name, :last_name, :email, :phone, :position, :hire_date, :salary)";
                    
                    executeQuery($sql, [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'phone' => $phone,
                        'position' => $position,
                        'hire_date' => $hireDate ?: null,
                        'salary' => $salary ?: null
                    ]);
                    
                    $success = 'Staff member added successfully!';
                    
                } catch (Exception $e) {
                    $error = 'Failed to add staff member. Please try again.';
                }
            }
        }
    }
    
    if (isset($_POST['update_staff'])) {
        $staffId = $_POST['staff_id'] ?? '';
        $firstName = sanitizeInput($_POST['first_name'] ?? '');
        $lastName = sanitizeInput($_POST['last_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $position = sanitizeInput($_POST['position'] ?? '');
        $hireDate = $_POST['hire_date'] ?? '';
        $salary = $_POST['salary'] ?? '';
        $status = sanitizeInput($_POST['status'] ?? '');
        
        if (empty($firstName) || empty($lastName) || empty($email)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                $sql = "UPDATE staff SET staff_first_name = :first_name, staff_last_name = :last_name, 
                        staff_email = :email, staff_phone = :phone, staff_position = :position, 
                        staff_hire_date = :hire_date, staff_salary = :salary, staff_status = :status 
                        WHERE staff_id = :staff_id";
                
                executeQuery($sql, [
                    'staff_id' => $staffId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'position' => $position,
                    'hire_date' => $hireDate ?: null,
                    'salary' => $salary ?: null,
                    'status' => $status
                ]);
                
                $success = 'Staff member updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update staff member. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_staff'])) {
        $staffId = $_POST['staff_id'] ?? '';
        if ($staffId) {
            try {
                executeQuery("DELETE FROM staff WHERE staff_id = :staff_id", ['staff_id' => $staffId]);
                $success = 'Staff member deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete staff member. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$searchQuery = $search ? "WHERE (staff_first_name ILIKE :search OR staff_last_name ILIKE :search OR staff_email ILIKE :search)" : "";
$searchParams = $search ? ['search' => "%{$search}%"] : [];

// Get all staff
$staff = fetchAll("
    SELECT * FROM staff 
    {$searchQuery}
    ORDER BY staff_first_name, staff_last_name
", $searchParams);

// Get staff for editing
$editStaff = null;
if (isset($_GET['edit'])) {
    $editStaff = fetchOne("SELECT * FROM staff WHERE staff_id = :staff_id", ['staff_id' => $_GET['edit']]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Staff Management</h1>
            <p class="text-gray-600">Manage clinic staff members</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Staff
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
                <a href="staff.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Add/Edit Staff Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editStaff ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editStaff ? 'Edit Staff Member' : 'Add New Staff Member'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editStaff): ?>
                <input type="hidden" name="staff_id" value="<?php echo $editStaff['staff_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required
                        value="<?php echo htmlspecialchars($editStaff['staff_first_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required
                        value="<?php echo htmlspecialchars($editStaff['staff_last_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address *</label>
                    <input type="email" id="email" name="email" required
                        value="<?php echo htmlspecialchars($editStaff['staff_email'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700">Phone Number</label>
                    <input type="tel" id="phone" name="phone"
                        value="<?php echo htmlspecialchars($editStaff['staff_phone'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="position" class="block text-sm font-medium text-gray-700">Position</label>
                    <input type="text" id="position" name="position"
                        value="<?php echo htmlspecialchars($editStaff['staff_position'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="hire_date" class="block text-sm font-medium text-gray-700">Hire Date</label>
                    <input type="date" id="hire_date" name="hire_date"
                        value="<?php echo $editStaff['staff_hire_date'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="salary" class="block text-sm font-medium text-gray-700">Salary</label>
                    <input type="number" id="salary" name="salary" step="0.01"
                        value="<?php echo $editStaff['staff_salary'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <?php if ($editStaff): ?>
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                    <select id="status" name="status"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="active" <?php echo ($editStaff['staff_status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($editStaff['staff_status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editStaff ? 'update_staff' : 'add_staff'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editStaff ? 'Update Staff' : 'Add Staff'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Staff Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Staff Members (<?php echo count($staff); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Position</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hire Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($staff as $staffMember): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <i class="fas fa-user-tie text-blue-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($staffMember['staff_first_name'] . ' ' . $staffMember['staff_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: <?php echo $staffMember['staff_id']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($staffMember['staff_email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($staffMember['staff_position'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $staffMember['staff_hire_date'] ? date('M j, Y', strtotime($staffMember['staff_hire_date'])) : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                    <?php echo ($staffMember['staff_status'] ?? 'active') === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo ucfirst($staffMember['staff_status'] ?? 'active'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?php echo $staffMember['staff_id']; ?>" class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this staff member?')">
                                    <input type="hidden" name="staff_id" value="<?php echo $staffMember['staff_id']; ?>">
                                    <button type="submit" name="delete_staff" class="text-red-600 hover:text-red-900">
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
        window.location.href = 'staff.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

<?php
$pageTitle = 'User Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_user'])) {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? '');
        $entityId = $_POST['entity_id'] ?? '';
        
        if (empty($email) || empty($password) || empty($role)) {
            $error = 'Please fill in all required fields.';
        } elseif (!validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } else {
            // Check if email already exists
            $existingUser = fetchOne("SELECT user_id FROM users WHERE user_email = :email", ['email' => $email]);
            if ($existingUser) {
                $error = 'Email address is already registered.';
            } else {
                try {
                    $db = getDB();
                    $db->beginTransaction();
                    
                    $sql = "INSERT INTO users (user_email, user_password, user_is_superadmin";
                    $params = [
                        'email' => $email,
                        'password' => hashPassword($password),
                        'is_superadmin' => ($role === 'superadmin') ? 1 : 0
                    ];
                    
                    if ($role === 'patient') {
                        $sql .= ", pat_id) VALUES (:email, :password, :is_superadmin, :pat_id)";
                        $params['pat_id'] = $entityId;
                    } elseif ($role === 'staff') {
                        $sql .= ", staff_id) VALUES (:email, :password, :is_superadmin, :staff_id)";
                        $params['staff_id'] = $entityId;
                    } elseif ($role === 'doctor') {
                        $sql .= ", doc_id) VALUES (:email, :password, :is_superadmin, :doc_id)";
                        $params['doc_id'] = $entityId;
                    } else {
                        $sql .= ") VALUES (:email, :password, :is_superadmin)";
                    }
                    
                    executeQuery($sql, $params);
                    $db->commit();
                    $success = 'User created successfully!';
                    
                } catch (Exception $e) {
                    $db->rollback();
                    $error = 'Failed to create user. Please try again.';
                }
            }
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $userId = $_POST['user_id'] ?? '';
        if ($userId) {
            try {
                executeQuery("DELETE FROM users WHERE user_id = :user_id", ['user_id' => $userId]);
                $success = 'User deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete user. Please try again.';
            }
        }
    }
}

// Get all users with their role information
$users = fetchAll("
    SELECT u.*, 
           CASE 
               WHEN u.pat_id IS NOT NULL THEN 'patient'
               WHEN u.staff_id IS NOT NULL THEN 'staff'
               WHEN u.doc_id IS NOT NULL THEN 'doctor'
               ELSE 'superadmin'
           END as role,
           p.pat_first_name, p.pat_last_name,
           s.staff_first_name, s.staff_last_name,
           d.doc_first_name, d.doc_last_name
    FROM users u
    LEFT JOIN patients p ON u.pat_id = p.pat_id
    LEFT JOIN staff s ON u.staff_id = s.staff_id
    LEFT JOIN doctors d ON u.doc_id = d.doc_id
    ORDER BY u.created_at DESC
");

// Get entities for dropdowns
$patients = fetchAll("SELECT pat_id, pat_first_name, pat_last_name FROM patients ORDER BY pat_first_name, pat_last_name");
$staff = fetchAll("SELECT staff_id, staff_first_name, staff_last_name FROM staff ORDER BY staff_first_name, staff_last_name");
$doctors = fetchAll("SELECT doc_id, doc_first_name, doc_last_name FROM doctors ORDER BY doc_first_name, doc_last_name");
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">User Management</h1>
            <p class="text-gray-600">Manage system users and their roles</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Create User
        </button>
    </div>

    <!-- Create User Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 hidden">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Create New User</h3>
        <form method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email Address *</label>
                    <input type="email" id="email" name="email" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password *</label>
                    <input type="password" id="password" name="password" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700">Role *</label>
                    <select id="role" name="role" required onchange="toggleEntityField()"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Role</option>
                        <option value="superadmin">Super Admin</option>
                        <option value="staff">Staff</option>
                        <option value="doctor">Doctor</option>
                        <option value="patient">Patient</option>
                    </select>
                </div>
                
                <div id="entityField" class="hidden">
                    <label for="entity_id" class="block text-sm font-medium text-gray-700">Select Entity</label>
                    <select id="entity_id" name="entity_id"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="create_user" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    Create User
                </button>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">All Users</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Entity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                                            <i class="fas fa-user text-blue-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($user['user_email']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: <?php echo $user['user_id']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                    <?php 
                                    switch($user['role']) {
                                        case 'superadmin': echo 'bg-red-100 text-red-800'; break;
                                        case 'staff': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'doctor': echo 'bg-green-100 text-green-800'; break;
                                        case 'patient': echo 'bg-purple-100 text-purple-800'; break;
                                        default: echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                if ($user['role'] === 'patient' && $user['pat_first_name']) {
                                    echo htmlspecialchars($user['pat_first_name'] . ' ' . $user['pat_last_name']);
                                } elseif ($user['role'] === 'staff' && $user['staff_first_name']) {
                                    echo htmlspecialchars($user['staff_first_name'] . ' ' . $user['staff_last_name']);
                                } elseif ($user['role'] === 'doctor' && $user['doc_first_name']) {
                                    echo 'Dr. ' . htmlspecialchars($user['doc_first_name'] . ' ' . $user['doc_last_name']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this user?')">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <button type="submit" name="delete_user" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-gray-400">Current User</span>
                                <?php endif; ?>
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
}

function toggleEntityField() {
    const role = document.getElementById('role').value;
    const entityField = document.getElementById('entityField');
    const entitySelect = document.getElementById('entity_id');
    
    if (role === 'superadmin') {
        entityField.classList.add('hidden');
        entitySelect.innerHTML = '';
    } else {
        entityField.classList.remove('hidden');
        
        // Populate entity dropdown based on role
        let options = '<option value="">Select ' + role + '</option>';
        
        <?php if (!empty($patients)): ?>
        if (role === 'patient') {
            <?php foreach ($patients as $patient): ?>
            options += '<option value="<?php echo $patient['pat_id']; ?>"><?php echo htmlspecialchars($patient['pat_first_name'] . ' ' . $patient['pat_last_name']); ?></option>';
            <?php endforeach; ?>
        }
        <?php endif; ?>
        
        <?php if (!empty($staff)): ?>
        if (role === 'staff') {
            <?php foreach ($staff as $staffMember): ?>
            options += '<option value="<?php echo $staffMember['staff_id']; ?>"><?php echo htmlspecialchars($staffMember['staff_first_name'] . ' ' . $staffMember['staff_last_name']); ?></option>';
            <?php endforeach; ?>
        }
        <?php endif; ?>
        
        <?php if (!empty($doctors)): ?>
        if (role === 'doctor') {
            <?php foreach ($doctors as $doctor): ?>
            options += '<option value="<?php echo $doctor['doc_id']; ?>">Dr. <?php echo htmlspecialchars($doctor['doc_first_name'] . ' ' . $doctor['doc_last_name']); ?></option>';
            <?php endforeach; ?>
        }
        <?php endif; ?>
        
        entitySelect.innerHTML = options;
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

<?php
$pageTitle = 'Service Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_service'])) {
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '';
        $duration = $_POST['duration'] ?? '';
        $category = sanitizeInput($_POST['category'] ?? '');
        
        if (empty($name) || empty($price) || empty($duration)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($price) || $price < 0) {
            $error = 'Please enter a valid price.';
        } elseif (!is_numeric($duration) || $duration < 1) {
            $error = 'Please enter a valid duration (minimum 1 minute).';
        } else {
            try {
                $sql = "INSERT INTO services (service_name, service_description, service_price, 
                        service_duration_minutes, service_category) 
                        VALUES (:name, :description, :price, :duration, :category)";
                
                executeQuery($sql, [
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'duration' => $duration,
                    'category' => $category
                ]);
                
                $success = 'Service added successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to add service. Please try again.';
            }
        }
    }
    
    if (isset($_POST['update_service'])) {
        $serviceId = $_POST['service_id'] ?? '';
        $name = sanitizeInput($_POST['name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $price = $_POST['price'] ?? '';
        $duration = $_POST['duration'] ?? '';
        $category = sanitizeInput($_POST['category'] ?? '');
        
        if (empty($name) || empty($price) || empty($duration)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($price) || $price < 0) {
            $error = 'Please enter a valid price.';
        } elseif (!is_numeric($duration) || $duration < 1) {
            $error = 'Please enter a valid duration (minimum 1 minute).';
        } else {
            try {
                $sql = "UPDATE services SET service_name = :name, service_description = :description, 
                        service_price = :price, service_duration_minutes = :duration, service_category = :category 
                        WHERE service_id = :service_id";
                
                executeQuery($sql, [
                    'service_id' => $serviceId,
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'duration' => $duration,
                    'category' => $category
                ]);
                
                $success = 'Service updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update service. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_service'])) {
        $serviceId = $_POST['service_id'] ?? '';
        if ($serviceId) {
            try {
                // Check if service is being used by appointments
                $appointmentsUsingService = fetchOne("SELECT COUNT(*) as count FROM appointments WHERE service_id = :service_id", ['service_id' => $serviceId]);
                if ($appointmentsUsingService['count'] > 0) {
                    $error = 'Cannot delete service. It is being used by ' . $appointmentsUsingService['count'] . ' appointment(s).';
                } else {
                    executeQuery("DELETE FROM services WHERE service_id = :service_id", ['service_id' => $serviceId]);
                    $success = 'Service deleted successfully!';
                }
            } catch (Exception $e) {
                $error = 'Failed to delete service. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$searchQuery = "WHERE 1=1";
$searchParams = [];

if ($search) {
    $searchQuery .= " AND (service_name ILIKE :search OR service_description ILIKE :search)";
    $searchParams['search'] = "%{$search}%";
}

if ($categoryFilter) {
    $searchQuery .= " AND service_category = :category";
    $searchParams['category'] = $categoryFilter;
}

// Get all services
$services = fetchAll("
    SELECT s.*, COUNT(a.appointment_id) as appointment_count
    FROM services s
    LEFT JOIN appointments a ON s.service_id = a.service_id
    {$searchQuery}
    GROUP BY s.service_id, s.service_name, s.service_description, s.service_price, s.service_duration_minutes, s.service_category, s.created_at, s.updated_at
    ORDER BY s.service_name
", $searchParams);

// Get unique categories for filter
$categories = fetchAll("SELECT DISTINCT service_category FROM services WHERE service_category IS NOT NULL AND service_category != '' ORDER BY service_category");

// Get service for editing
$editService = null;
if (isset($_GET['edit'])) {
    $editService = fetchOne("SELECT * FROM services WHERE service_id = :service_id", ['service_id' => $_GET['edit']]);
}

// Get appointments for a specific service
$serviceAppointments = [];
if (isset($_GET['view_appointments'])) {
    $serviceId = $_GET['view_appointments'];
    $serviceAppointments = fetchAll("
        SELECT a.*, p.pat_first_name, p.pat_last_name, d.doc_first_name, d.doc_last_name,
               st.status_name, st.status_color
        FROM appointments a
        JOIN patients p ON a.pat_id = p.pat_id
        JOIN doctors d ON a.doc_id = d.doc_id
        JOIN appointment_statuses st ON a.status_id = st.status_id
        WHERE a.service_id = :service_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT 20
    ", ['service_id' => $serviceId]);
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Service Management</h1>
            <p class="text-gray-600">Manage medical services and procedures</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Add Service
        </button>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" placeholder="Search services..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['service_category']); ?>" <?php echo $categoryFilter == $category['service_category'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['service_category']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex space-x-2">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>
                    Search
                </button>
                <?php if ($search || $categoryFilter): ?>
                    <a href="services.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Add/Edit Service Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editService ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editService ? 'Edit Service' : 'Add New Service'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editService): ?>
                <input type="hidden" name="service_id" value="<?php echo $editService['service_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Service Name *</label>
                    <input type="text" id="name" name="name" required
                        value="<?php echo htmlspecialchars($editService['service_name'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
                    <input type="text" id="category" name="category" placeholder="e.g., Consultation, Laboratory, Imaging"
                        value="<?php echo htmlspecialchars($editService['service_category'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="3"
                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($editService['service_description'] ?? ''); ?></textarea>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700">Price ($) *</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required
                        value="<?php echo $editService['service_price'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="duration" class="block text-sm font-medium text-gray-700">Duration (minutes) *</label>
                    <input type="number" id="duration" name="duration" min="1" required
                        value="<?php echo $editService['service_duration_minutes'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editService ? 'update_service' : 'add_service'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editService ? 'Update Service' : 'Add Service'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Services Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Services (<?php echo count($services); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Service</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointments</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                                            <i class="fas fa-concierge-bell text-green-600"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($service['service_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($service['service_description'] ?? ''); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($service['service_category'] ?? '-'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                $<?php echo number_format($service['service_price'], 2); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $service['service_duration_minutes']; ?> min
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <?php echo $service['appointment_count']; ?> appointment(s)
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?view_appointments=<?php echo $service['service_id']; ?>" class="text-green-600 hover:text-green-900" title="View Appointments">
                                    <i class="fas fa-calendar-check"></i>
                                </a>
                                <a href="?edit=<?php echo $service['service_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this service?')">
                                    <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                    <button type="submit" name="delete_service" class="text-red-600 hover:text-red-900" title="Delete">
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

    <!-- Service Appointments Modal -->
    <?php if (!empty($serviceAppointments)): ?>
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-medium text-gray-900">Service Appointments</h3>
                    <a href="services.php" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointment ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Doctor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($serviceAppointments as $appointment): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($appointment['appointment_id']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    Dr. <?php echo htmlspecialchars($appointment['doc_first_name'] . ' ' . $appointment['doc_last_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?>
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
        window.location.href = 'services.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

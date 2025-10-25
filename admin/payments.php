<?php
$pageTitle = 'Payment Management - MediCare Clinic';
require_once '../includes/header.php';

// Check permissions
requireRole(['superadmin', 'staff']);

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_payment'])) {
        $appointmentId = $_POST['appointment_id'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $methodId = $_POST['method_id'] ?? '';
        $statusId = $_POST['status_id'] ?? '';
        $reference = sanitizeInput($_POST['reference'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($appointmentId) || empty($amount) || empty($methodId) || empty($statusId)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = 'Please enter a valid payment amount.';
        } else {
            try {
                $sql = "INSERT INTO payments (appointment_id, payment_amount, payment_method_id, 
                        payment_status_id, payment_reference, payment_notes) 
                        VALUES (:appointment_id, :amount, :method_id, :status_id, :reference, :notes)";
                
                executeQuery($sql, [
                    'appointment_id' => $appointmentId,
                    'amount' => $amount,
                    'method_id' => $methodId,
                    'status_id' => $statusId,
                    'reference' => $reference,
                    'notes' => $notes
                ]);
                
                $success = 'Payment recorded successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to record payment. Please try again.';
            }
        }
    }
    
    if (isset($_POST['update_payment'])) {
        $paymentId = $_POST['payment_id'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $methodId = $_POST['method_id'] ?? '';
        $statusId = $_POST['status_id'] ?? '';
        $reference = sanitizeInput($_POST['reference'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        
        if (empty($amount) || empty($methodId) || empty($statusId)) {
            $error = 'Please fill in all required fields.';
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = 'Please enter a valid payment amount.';
        } else {
            try {
                $sql = "UPDATE payments SET payment_amount = :amount, payment_method_id = :method_id, 
                        payment_status_id = :status_id, payment_reference = :reference, payment_notes = :notes 
                        WHERE payment_id = :payment_id";
                
                executeQuery($sql, [
                    'payment_id' => $paymentId,
                    'amount' => $amount,
                    'method_id' => $methodId,
                    'status_id' => $statusId,
                    'reference' => $reference,
                    'notes' => $notes
                ]);
                
                $success = 'Payment updated successfully!';
                
            } catch (Exception $e) {
                $error = 'Failed to update payment. Please try again.';
            }
        }
    }
    
    if (isset($_POST['delete_payment'])) {
        $paymentId = $_POST['payment_id'] ?? '';
        if ($paymentId) {
            try {
                executeQuery("DELETE FROM payments WHERE payment_id = :payment_id", ['payment_id' => $paymentId]);
                $success = 'Payment deleted successfully!';
            } catch (Exception $e) {
                $error = 'Failed to delete payment. Please try again.';
            }
        }
    }
}

// Get search parameters
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$dateFilter = $_GET['date'] ?? '';

$searchQuery = "WHERE 1=1";
$searchParams = [];

if ($search) {
    $searchQuery .= " AND (p.payment_reference ILIKE :search OR a.appointment_id ILIKE :search OR pat.pat_first_name ILIKE :search OR pat.pat_last_name ILIKE :search)";
    $searchParams['search'] = "%{$search}%";
}

if ($statusFilter) {
    $searchQuery .= " AND p.payment_status_id = :status";
    $searchParams['status'] = $statusFilter;
}

if ($methodFilter) {
    $searchQuery .= " AND p.payment_method_id = :method";
    $searchParams['method'] = $methodFilter;
}

if ($dateFilter) {
    $searchQuery .= " AND DATE(p.payment_date) = :date";
    $searchParams['date'] = $dateFilter;
}

// Get all payments with related data
$payments = fetchAll("
    SELECT p.*, a.appointment_id, a.appointment_date, a.appointment_time,
           pat.pat_first_name, pat.pat_last_name, pat.pat_email,
           d.doc_first_name, d.doc_last_name,
           s.service_name, s.service_price,
           pm.method_name, pm.method_description,
           ps.status_name, ps.status_color
    FROM payments p
    JOIN appointments a ON p.appointment_id = a.appointment_id
    JOIN patients pat ON a.pat_id = pat.pat_id
    JOIN doctors d ON a.doc_id = d.doc_id
    JOIN services s ON a.service_id = s.service_id
    JOIN payment_methods pm ON p.payment_method_id = pm.method_id
    JOIN payment_statuses ps ON p.payment_status_id = ps.payment_status_id
    {$searchQuery}
    ORDER BY p.payment_date DESC
", $searchParams);

// Get dropdown data
$appointments = fetchAll("
    SELECT a.appointment_id, a.appointment_date, a.appointment_time,
           pat.pat_first_name, pat.pat_last_name, s.service_name, s.service_price
    FROM appointments a
    JOIN patients pat ON a.pat_id = pat.pat_id
    JOIN services s ON a.service_id = s.service_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 50
");

$paymentMethods = fetchAll("SELECT method_id, method_name FROM payment_methods WHERE is_active = true ORDER BY method_name");
$paymentStatuses = fetchAll("SELECT payment_status_id, status_name FROM payment_statuses ORDER BY status_name");

// Get payment for editing
$editPayment = null;
if (isset($_GET['edit'])) {
    $editPayment = fetchOne("
        SELECT p.*, a.appointment_id, pat.pat_first_name, pat.pat_last_name, s.service_name
        FROM payments p
        JOIN appointments a ON p.appointment_id = a.appointment_id
        JOIN patients pat ON a.pat_id = pat.pat_id
        JOIN services s ON a.service_id = s.service_id
        WHERE p.payment_id = :payment_id
    ", ['payment_id' => $_GET['edit']]);
}

// Get payment statistics
$stats = [
    'total_payments' => count($payments),
    'total_amount' => 0,
    'paid_amount' => 0,
    'pending_amount' => 0
];

foreach ($payments as $payment) {
    $stats['total_amount'] += $payment['payment_amount'];
    if ($payment['status_name'] === 'Paid') {
        $stats['paid_amount'] += $payment['payment_amount'];
    } elseif ($payment['status_name'] === 'Pending') {
        $stats['pending_amount'] += $payment['payment_amount'];
    }
}
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Payment Management</h1>
            <p class="text-gray-600">Manage patient payments and billing</p>
        </div>
        <button onclick="toggleCreateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>
            Record Payment
        </button>
    </div>

    <!-- Payment Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-credit-card text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Payments</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_payments']; ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-dollar-sign text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Amount</p>
                    <p class="text-2xl font-semibold text-gray-900">$<?php echo number_format($stats['total_amount'], 2); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Paid Amount</p>
                    <p class="text-2xl font-semibold text-gray-900">$<?php echo number_format($stats['paid_amount'], 2); ?></p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-clock text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Pending Amount</p>
                    <p class="text-2xl font-semibold text-gray-900">$<?php echo number_format($stats['pending_amount'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" placeholder="Search by reference, appointment ID, or patient..." 
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Statuses</option>
                    <?php foreach ($paymentStatuses as $status): ?>
                        <option value="<?php echo $status['payment_status_id']; ?>" <?php echo $statusFilter == $status['payment_status_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status['status_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <select name="method" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option value="">All Methods</option>
                    <?php foreach ($paymentMethods as $method): ?>
                        <option value="<?php echo $method['method_id']; ?>" <?php echo $methodFilter == $method['method_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($method['method_name']); ?>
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
                    Search
                </button>
                <?php if ($search || $statusFilter || $methodFilter || $dateFilter): ?>
                    <a href="payments.php" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Add/Edit Payment Form -->
    <div id="createForm" class="bg-white rounded-lg shadow p-6 <?php echo $editPayment ? '' : 'hidden'; ?>">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <?php echo $editPayment ? 'Edit Payment' : 'Record New Payment'; ?>
        </h3>
        <form method="POST" class="space-y-4">
            <?php if ($editPayment): ?>
                <input type="hidden" name="payment_id" value="<?php echo $editPayment['payment_id']; ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="appointment_id" class="block text-sm font-medium text-gray-700">Appointment *</label>
                    <select id="appointment_id" name="appointment_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Appointment</option>
                        <?php foreach ($appointments as $appointment): ?>
                            <option value="<?php echo $appointment['appointment_id']; ?>" <?php echo ($editPayment['appointment_id'] ?? '') == $appointment['appointment_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($appointment['appointment_id']); ?> - 
                                <?php echo htmlspecialchars($appointment['pat_first_name'] . ' ' . $appointment['pat_last_name']); ?> - 
                                <?php echo htmlspecialchars($appointment['service_name']); ?> - 
                                $<?php echo number_format($appointment['service_price'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">Amount ($) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0" required
                        value="<?php echo $editPayment['payment_amount'] ?? ''; ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="method_id" class="block text-sm font-medium text-gray-700">Payment Method *</label>
                    <select id="method_id" name="method_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Method</option>
                        <?php foreach ($paymentMethods as $method): ?>
                            <option value="<?php echo $method['method_id']; ?>" <?php echo ($editPayment['payment_method_id'] ?? '') == $method['method_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($method['method_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="status_id" class="block text-sm font-medium text-gray-700">Payment Status *</label>
                    <select id="status_id" name="status_id" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Select Status</option>
                        <?php foreach ($paymentStatuses as $status): ?>
                            <option value="<?php echo $status['payment_status_id']; ?>" <?php echo ($editPayment['payment_status_id'] ?? '') == $status['payment_status_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($status['status_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="reference" class="block text-sm font-medium text-gray-700">Payment Reference</label>
                    <input type="text" id="reference" name="reference" placeholder="Transaction ID, check number, etc."
                        value="<?php echo htmlspecialchars($editPayment['payment_reference'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">Notes</label>
                    <input type="text" id="notes" name="notes" placeholder="Additional payment notes"
                        value="<?php echo htmlspecialchars($editPayment['payment_notes'] ?? ''); ?>"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="toggleCreateForm()" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" name="<?php echo $editPayment ? 'update_payment' : 'add_payment'; ?>" 
                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                    <?php echo $editPayment ? 'Update Payment' : 'Record Payment'; ?>
                </button>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Payment Records (<?php echo count($payments); ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Appointment</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    #<?php echo $payment['payment_id']; ?>
                                </div>
                                <?php if ($payment['payment_reference']): ?>
                                    <div class="text-sm text-gray-500">
                                        Ref: <?php echo htmlspecialchars($payment['payment_reference']); ?>
                                    </div>
                                <?php endif; ?>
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
                                            <?php echo htmlspecialchars($payment['pat_first_name'] . ' ' . $payment['pat_last_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($payment['pat_email']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo htmlspecialchars($payment['appointment_id']); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($payment['service_name']); ?>
                                </div>
                                <div class="text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($payment['appointment_date'])); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    $<?php echo number_format($payment['payment_amount'], 2); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($payment['method_name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full" style="background-color: <?php echo $payment['status_color']; ?>20; color: <?php echo $payment['status_color']; ?>;">
                                    <?php echo htmlspecialchars($payment['status_name']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="?edit=<?php echo $payment['payment_id']; ?>" class="text-blue-600 hover:text-blue-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirmDelete('Are you sure you want to delete this payment record?')">
                                    <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                    <button type="submit" name="delete_payment" class="text-red-600 hover:text-red-900" title="Delete">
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
        window.location.href = 'payments.php';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>

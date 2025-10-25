<?php
// Authentication and authorization functions

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $sql = "SELECT u.*, 
                   CASE 
                       WHEN u.pat_id IS NOT NULL THEN 'patient'
                       WHEN u.staff_id IS NOT NULL THEN 'staff'
                       WHEN u.doc_id IS NOT NULL THEN 'doctor'
                       ELSE 'superadmin'
                   END as role
            FROM users u 
            WHERE u.user_id = :user_id";
    
    return fetchOne($sql, ['user_id' => $_SESSION['user_id']]);
}

function login($email, $password) {
    $sql = "SELECT user_id, user_password, user_is_superadmin, 
                   pat_id, staff_id, doc_id
            FROM users 
            WHERE user_email = :email";
    
    $user = fetchOne($sql, ['email' => $email]);
    
    if ($user && password_verify($password, $user['user_password'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_email'] = $email;
        $_SESSION['is_superadmin'] = $user['user_is_superadmin'];
        $_SESSION['pat_id'] = $user['pat_id'];
        $_SESSION['staff_id'] = $user['staff_id'];
        $_SESSION['doc_id'] = $user['doc_id'];
        return true;
    }
    
    return false;
}

function logout() {
    session_destroy();
    header('Location: index.php');
    exit();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    
    $user = getCurrentUser();
    if (!$user) {
        header('Location: index.php');
        exit();
    }
    
    if (!in_array($user['role'], $allowedRoles)) {
        header('Location: unauthorized.php');
        exit();
    }
}

function requireSuperAdmin() {
    requireLogin();
    
    if (!$_SESSION['is_superadmin']) {
        header('Location: unauthorized.php');
        exit();
    }
}

function redirectToRoleDashboard($user) {
    switch ($user['role']) {
        case 'superadmin':
        case 'staff':
            header('Location: dashboard.php');
            break;
        case 'doctor':
            header('Location: doctor/dashboard.php');
            break;
        case 'patient':
            header('Location: patient/dashboard.php');
            break;
        default:
            header('Location: dashboard.php');
    }
    exit();
}

function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    switch ($user['role']) {
        case 'superadmin':
            return true; // Super admin has all permissions
        case 'staff':
            return in_array($permission, [
                'manage_staff', 'manage_patients', 'manage_appointments', 
                'manage_services', 'manage_payments', 'view_medical_records'
            ]);
        case 'doctor':
            return in_array($permission, [
                'view_own_appointments', 'update_own_appointments', 
                'view_own_medical_records', 'update_own_medical_records'
            ]);
        case 'patient':
            return in_array($permission, [
                'view_own_profile', 'book_appointments', 'view_own_appointments'
            ]);
        default:
            return false;
    }
}

function generateAppointmentId() {
    $date = date('Y-m');
    $sql = "SELECT COUNT(*) as count FROM appointments 
            WHERE appointment_id LIKE :pattern";
    $result = fetchOne($sql, ['pattern' => $date . '-%']);
    
    $nextNumber = str_pad($result['count'] + 1, 7, '0', STR_PAD_LEFT);
    return $date . '-' . $nextNumber;
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>

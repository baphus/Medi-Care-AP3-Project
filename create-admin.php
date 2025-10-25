<?php
// Create super admin user
require_once 'config/database.php';

echo "<h2>🩺 MediCare Clinic - Create Super Admin</h2>";

try {
    $db = getDB();
    
    if ($db) {
        echo "<div style='color: green; padding: 10px; border: 1px solid green; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ <strong>Database Connected!</strong><br>";
        echo "Ready to create super admin user.";
        echo "</div>";
        
        // Check if users table exists
        $tableExists = fetchOne("
            SELECT table_name 
            FROM information_schema.tables 
            WHERE table_schema = 'public' 
            AND table_name = 'users'
        ");
        
        if (!$tableExists) {
            echo "<div style='color: red; padding: 10px; border: 1px solid red; border-radius: 5px; margin: 10px 0;'>";
            echo "❌ <strong>Users table not found!</strong><br>";
            echo "Please run the database schema from config/schema.sql first.";
            echo "</div>";
        } else {
            echo "<div style='color: blue; padding: 10px; border: 1px solid blue; border-radius: 5px; margin: 10px 0;'>";
            echo "✅ <strong>Users table found!</strong><br>";
            echo "Proceeding to create super admin user.";
            echo "</div>";
            
            // Check if admin user already exists
            $existingUser = fetchOne("SELECT user_id FROM users WHERE user_email = 'admin@medicare-clinic.com'");
            
            if ($existingUser) {
                echo "<div style='color: orange; padding: 10px; border: 1px solid orange; border-radius: 5px; margin: 10px 0;'>";
                echo "ℹ️ <strong>Super admin user already exists!</strong><br>";
                echo "You can login with these credentials:<br>";
                echo "📧 <strong>Email:</strong> admin@medicare-clinic.com<br>";
                echo "🔑 <strong>Password:</strong> password<br>";
                echo "</div>";
            } else {
                // Create super admin user
                $hashedPassword = password_hash('password', PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (user_email, user_password, user_is_superadmin, created_at) 
                        VALUES ('admin@medicare-clinic.com', :password, true, NOW())";
                
                executeQuery($sql, ['password' => $hashedPassword]);
                
                echo "<div style='color: green; padding: 10px; border: 1px solid green; border-radius: 5px; margin: 10px 0;'>";
                echo "✅ <strong>Super admin user created successfully!</strong><br>";
                echo "You can now login with these credentials:<br>";
                echo "📧 <strong>Email:</strong> admin@medicare-clinic.com<br>";
                echo "🔑 <strong>Password:</strong> password<br>";
                echo "</div>";
            }
        }
        
    } else {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ <strong>Database Connection Failed!</strong><br>";
        echo "Please check your database configuration.";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; border: 1px solid red; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ <strong>Error:</strong><br>";
    echo htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<hr>";
echo "<h3>🎯 How to Login as Super Admin</h3>";
echo "<ol>";
echo "<li><strong>Go to the login page:</strong> <a href='index.php'>index.php</a></li>";
echo "<li><strong>Enter the credentials:</strong>";
echo "<ul>";
echo "<li>📧 Email: <code>admin@medicare-clinic.com</code></li>";
echo "<li>🔑 Password: <code>password</code></li>";
echo "</ul>";
echo "</li>";
echo "<li><strong>Click Login</strong> to access the super admin dashboard</li>";
echo "</ol>";

echo "<hr>";
echo "<h3>🔧 Super Admin Features</h3>";
echo "<p>As a super admin, you can:</p>";
echo "<ul>";
echo "<li>✅ Manage all users (patients, staff, doctors)</li>";
echo "<li>✅ Manage specializations and services</li>";
echo "<li>✅ View and manage all appointments</li>";
echo "<li>✅ Access payment management</li>";
echo "<li>✅ Manage medical records</li>";
echo "<li>✅ Configure system settings</li>";
echo "</ul>";

echo "<hr>";
echo "<h3>📝 Next Steps</h3>";
echo "<ol>";
echo "<li>Make sure you've run the database schema from <code>config/schema.sql</code></li>";
echo "<li>Create the super admin user using this page</li>";
echo "<li>Login at <a href='index.php'>index.php</a></li>";
echo "<li>Start managing your medical clinic!</li>";
echo "</ol>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
code { background: #f4f4f4; padding: 2px 4px; border-radius: 3px; }
</style>

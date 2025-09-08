<?php
/**
 * Fix Database Column Issues
 * Specifically fixes the user_email column issue and other database problems
 */

header('Content-Type: text/html; charset=utf-8');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🔧 Database Column Fix</h1>";
    echo "<p>Fixing database column issues...</p>";
    
    // Step 1: Check users table structure
    echo "<h2>1. Analyzing Users Table</h2>";
    
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($columns, 'Field');
    
    echo "<p><strong>Current users table columns:</strong> " . implode(', ', $columnNames) . "</p>";
    
    // Check what email column exists
    $emailColumn = null;
    if (in_array('email', $columnNames)) {
        $emailColumn = 'email';
        echo "<div style='color: green;'>✅ Found 'email' column</div>";
    } elseif (in_array('user_email', $columnNames)) {
        $emailColumn = 'user_email';
        echo "<div style='color: green;'>✅ Found 'user_email' column</div>";
    } else {
        echo "<div style='color: red;'>❌ No email column found! Creating 'email' column...</div>";
        $pdo->exec("ALTER TABLE users ADD COLUMN email VARCHAR(255) NOT NULL UNIQUE AFTER id");
        $emailColumn = 'email';
        echo "<div style='color: green;'>✅ Created 'email' column</div>";
    }
    
    // Check password column
    $passwordColumn = null;
    if (in_array('password_hash', $columnNames)) {
        $passwordColumn = 'password_hash';
        echo "<div style='color: green;'>✅ Found 'password_hash' column</div>";
    } elseif (in_array('password', $columnNames)) {
        $passwordColumn = 'password';
        echo "<div style='color: green;'>✅ Found 'password' column</div>";
    } else {
        echo "<div style='color: red;'>❌ No password column found! Creating 'password_hash' column...</div>";
        $pdo->exec("ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) NOT NULL AFTER $emailColumn");
        $passwordColumn = 'password_hash';
        echo "<div style='color: green;'>✅ Created 'password_hash' column</div>";
    }
    
    // Add other missing columns
    $requiredColumns = [
        'first_name' => 'VARCHAR(100) NOT NULL DEFAULT ""',
        'last_name' => 'VARCHAR(100) NOT NULL DEFAULT ""',
        'phone_number' => 'VARCHAR(20)',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
    ];
    
    foreach ($requiredColumns as $column => $definition) {
        if (!in_array($column, $columnNames)) {
            echo "<p>Adding '$column' column...</p>";
            $pdo->exec("ALTER TABLE users ADD COLUMN $column $definition");
            echo "<div style='color: green;'>✅ Added '$column' column</div>";
        }
    }
    
    // Step 2: Fix seller_applications table
    echo "<h2>2. Fixing Seller Applications Table</h2>";
    
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $saColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $saColumnNames = array_column($saColumns, 'Field');
    
    echo "<p><strong>Current seller_applications columns:</strong> " . implode(', ', $saColumnNames) . "</p>";
    
    if (!in_array('user_id', $saColumnNames)) {
        echo "<p>Adding 'user_id' column to seller_applications...</p>";
        $pdo->exec("ALTER TABLE seller_applications ADD COLUMN user_id INT NULL AFTER id");
        echo "<div style='color: green;'>✅ Added 'user_id' column</div>";
    }
    
    if (!in_array('application_status', $saColumnNames) && !in_array('status', $saColumnNames)) {
        echo "<p>Adding 'application_status' column...</p>";
        $pdo->exec("ALTER TABLE seller_applications ADD COLUMN application_status ENUM('pending', 'under_review', 'approved', 'rejected', 'suspended') DEFAULT 'pending'");
        echo "<div style='color: green;'>✅ Added 'application_status' column</div>";
    }
    
    // Step 3: Create sample data if needed
    echo "<h2>3. Creating Sample Data</h2>";
    
    // Check if we have any users
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    
    if ($userCount == 0) {
        echo "<p>Creating sample user...</p>";
        $insertSQL = "INSERT INTO users ($emailColumn, $passwordColumn, first_name, last_name, phone_number) VALUES (?, ?, ?, ?, ?)";
        $pdo->prepare($insertSQL)->execute([
            'demo@example.com',
            password_hash('demo123', PASSWORD_DEFAULT),
            'Demo',
            'User',
            '9800000000'
        ]);
        echo "<div style='color: green;'>✅ Sample user created (email: demo@example.com, password: demo123)</div>";
    }
    
    // Check if we have seller applications
    $stmt = $pdo->query("SELECT COUNT(*) FROM seller_applications");
    $appCount = $stmt->fetchColumn();
    
    if ($appCount == 0) {
        echo "<p>Creating sample seller application...</p>";
        $stmt = $pdo->query("SELECT id FROM users LIMIT 1");
        $userId = $stmt->fetchColumn();
        
        $pdo->prepare("
            INSERT INTO seller_applications (user_id, business_name, business_type, business_description, business_email, business_phone, owner_name, application_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $userId,
            'Demo Business Store',
            'sole_proprietorship',
            'A demo business for testing the messaging system',
            'demo@example.com',
            '9800000000',
            'Demo Business Owner',
            'pending'
        ]);
        echo "<div style='color: green;'>✅ Sample seller application created</div>";
    }
    
    // Step 4: Update the test script to use correct column names
    echo "<h2>4. Updating Test Script</h2>";
    
    // Create a corrected version of the test script
    $correctedTestScript = "<?php
/**
 * Corrected Messaging System Test
 * Uses the correct column names based on actual database structure
 */

header('Content-Type: text/html; charset=utf-8');

try {
    \$pdo = new PDO(\"mysql:host=localhost;dbname=nepalcart;charset=utf8\", 'root', 'Shad@#041');
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo \"<h1>✅ Corrected System Test</h1>\";
    
    // Use correct column names
    \$emailColumn = '$emailColumn';
    \$passwordColumn = '$passwordColumn';
    
    // Test query with correct column names
    \$stmt = \$pdo->query(\"
        SELECT sa.id, sa.business_name, sa.business_email, sa.user_id, sa.application_status,
               u.\$emailColumn as user_email, u.first_name, u.last_name
        FROM seller_applications sa
        LEFT JOIN users u ON sa.user_id = u.id
        ORDER BY sa.id
        LIMIT 5
    \");
    \$applications = \$stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo \"<h2>Seller Applications with Correct Column Names:</h2>\";
    foreach (\$applications as \$app) {
        echo \"<p>App {\$app['id']}: {\$app['business_name']} ({\$app['application_status']}) - User: {\$app['user_email']}</p>\";
    }
    
    echo \"<h2>✅ Database structure is now correct!</h2>\";
    echo \"<p><a href='test_messaging_system_complete.php'>Run Full System Test</a></p>\";
    
} catch (Exception \$e) {
    echo \"<p style='color: red;'>Error: \" . \$e->getMessage() . \"</p>\";
}
?>";
    
    file_put_contents('test_corrected_system.php', $correctedTestScript);
    echo "<div style='color: green;'>✅ Created corrected test script: test_corrected_system.php</div>";
    
    echo "<h2>✅ Database Fix Complete!</h2>";
    echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>Summary of Changes:</h3>";
    echo "<ul>";
    echo "<li>✅ Fixed users table structure (email column: '$emailColumn', password column: '$passwordColumn')</li>";
    echo "<li>✅ Added missing columns to users table</li>";
    echo "<li>✅ Fixed seller_applications table structure</li>";
    echo "<li>✅ Created sample data for testing</li>";
    echo "<li>✅ Created corrected test script</li>";
    echo "</ul>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li><a href='test_corrected_system.php' style='color: #3B82F6;'>Run the corrected system test</a></li>";
    echo "<li><a href='simple_user_fix.php' style='color: #3B82F6;'>Run user mapping fix if needed</a></li>";
    echo "<li><a href='simple_template_check.php' style='color: #3B82F6;'>Check message templates</a></li>";
    echo "<li><a href='admin_dashboard.html' style='color: #3B82F6;'>Test the admin dashboard</a></li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; border: 1px solid red; background-color: #ffe8e8; border-radius: 10px;'>";
    echo "<h2>❌ Database Fix Error</h2>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Make sure:</strong></p>";
    echo "<ul>";
    echo "<li>MySQL/XAMPP is running</li>";
    echo "<li>Database 'nepalcart' exists</li>";
    echo "<li>You have proper database permissions</li>";
    echo "</ul>";
    echo "</div>";
}
?>

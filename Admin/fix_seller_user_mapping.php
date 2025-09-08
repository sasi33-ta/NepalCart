<?php
/**
 * Fix seller application user_id mapping
 * This script ensures all seller applications have proper user_id links
 */

require_once '../Login_Signup/config/database.php';

try {
    // Create database connection
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    echo "<h2>Fixing Seller Application User Mapping</h2>";
    
    // First, check if user_id column exists in seller_applications
    $stmt = $db->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('user_id', $columns)) {
        echo "<h3>Adding user_id column to seller_applications table...</h3>";
        $db->exec("ALTER TABLE seller_applications ADD COLUMN user_id INT NULL AFTER id");
        echo "✅ Added user_id column<br>";
    } else {
        echo "✅ user_id column already exists<br>";
    }
    
    // Get all seller applications without user_id
    $stmt = $db->query("SELECT id, business_email FROM seller_applications WHERE user_id IS NULL");
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($applications) . " applications without user_id</h3>";
    
    $fixed = 0;
    $created = 0;
    
    foreach ($applications as $app) {
        echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd;'>";
        echo "<strong>Application ID {$app['id']}</strong> - Email: {$app['business_email']}<br>";
        
        // Try to find existing user with matching email
        $userStmt = $db->prepare("SELECT id FROM users WHERE user_email = ?");
        $userStmt->execute([$app['business_email']]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Link to existing user
            $updateStmt = $db->prepare("UPDATE seller_applications SET user_id = ? WHERE id = ?");
            $updateStmt->execute([$user['id'], $app['id']]);
            echo "✅ Linked to existing user ID {$user['id']}<br>";
            $fixed++;
        } else {
            // Create a new user account for this seller application
            $password = 'temp123'; // Temporary password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $insertUserStmt = $db->prepare("
                INSERT INTO users (user_email, password_hash, first_name, last_name, phone_number, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            // Extract business name for first/last name
            $businessName = $app['business_email']; // Fallback
            $stmt2 = $db->prepare("SELECT business_name, owner_name FROM seller_applications WHERE id = ?");
            $stmt2->execute([$app['id']]);
            $appDetails = $stmt2->fetch(PDO::FETCH_ASSOC);
            
            $firstName = 'Business';
            $lastName = 'Owner';
            
            if ($appDetails && $appDetails['owner_name']) {
                $nameParts = explode(' ', trim($appDetails['owner_name']), 2);
                $firstName = $nameParts[0];
                $lastName = isset($nameParts[1]) ? $nameParts[1] : 'Owner';
            } elseif ($appDetails && $appDetails['business_name']) {
                $firstName = $appDetails['business_name'];
                $lastName = 'Business';
            }
            
            $insertUserStmt->execute([
                $app['business_email'],
                $hashedPassword,
                $firstName,
                $lastName,
                '9800000000' // Default phone
            ]);
            
            $newUserId = $db->lastInsertId();
            
            // Link the application to the new user
            $updateStmt = $db->prepare("UPDATE seller_applications SET user_id = ? WHERE id = ?");
            $updateStmt->execute([$newUserId, $app['id']]);
            
            echo "✅ Created new user ID {$newUserId} and linked<br>";
            echo "📧 Email: {$app['business_email']}<br>";
            echo "🔑 Temporary password: {$password}<br>";
            $created++;
        }
        
        echo "</div>";
    }
    
    echo "<h3>Summary</h3>";
    echo "✅ Fixed {$fixed} applications by linking to existing users<br>";
    echo "✅ Created {$created} new user accounts<br>";
    echo "✅ Total applications processed: " . count($applications) . "<br>";
    
    // Verify the fix
    $stmt = $db->query("SELECT COUNT(*) FROM seller_applications WHERE user_id IS NULL");
    $remaining = $stmt->fetchColumn();
    
    if ($remaining == 0) {
        echo "<div style='color: green; font-weight: bold; margin-top: 20px;'>🎉 All seller applications now have proper user_id mapping!</div>";
    } else {
        echo "<div style='color: orange; margin-top: 20px;'>⚠️ {$remaining} applications still need user_id mapping</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

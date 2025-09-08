<?php
/**
 * Simple user mapping fix - no external dependencies
 */

header('Content-Type: text/html; charset=utf-8');

try {
    // Direct database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Fixing Seller Application User Mapping</h2>";
    
    // Check if user_id column exists in seller_applications
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('user_id', $columns)) {
        echo "<h3>Adding user_id column to seller_applications table...</h3>";
        $pdo->exec("ALTER TABLE seller_applications ADD COLUMN user_id INT NULL AFTER id");
        echo "<div style='color: green;'>✅ Added user_id column</div>";
    } else {
        echo "<div style='color: green;'>✅ user_id column already exists</div>";
    }
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        echo "<h3>Creating users table...</h3>";
        $createUsersTable = "
            CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_email VARCHAR(255) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,
                phone_number VARCHAR(20),
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_email (user_email)
            )
        ";
        $pdo->exec($createUsersTable);
        echo "<div style='color: green;'>✅ Users table created</div>";
    } else {
        echo "<div style='color: green;'>✅ Users table exists</div>";
    }
    
    // Get all seller applications without user_id
    $stmt = $pdo->query("SELECT id, business_email, business_name, owner_name FROM seller_applications WHERE user_id IS NULL");
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($applications) . " applications without user_id</h3>";
    
    if (count($applications) == 0) {
        echo "<div style='color: green; font-weight: bold;'>🎉 All seller applications already have proper user_id mapping!</div>";
    } else {
        $fixed = 0;
        $created = 0;
        
        // Determine correct email column name
        $stmt = $pdo->query("DESCRIBE users");
        $userColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $emailColumn = in_array('user_email', $userColumns) ? 'user_email' : 'email';

        foreach ($applications as $app) {
            echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; background-color: #f9f9f9;'>";
            echo "<strong>Application ID {$app['id']}</strong><br>";
            echo "Business: " . htmlspecialchars($app['business_name']) . "<br>";
            echo "Email: " . htmlspecialchars($app['business_email']) . "<br>";

            // Try to find existing user with matching email using correct column name
            $userStmt = $pdo->prepare("SELECT id FROM users WHERE $emailColumn = ?");
            $userStmt->execute([$app['business_email']]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Link to existing user
                $updateStmt = $pdo->prepare("UPDATE seller_applications SET user_id = ? WHERE id = ?");
                $updateStmt->execute([$user['id'], $app['id']]);
                echo "<div style='color: green;'>✅ Linked to existing user ID {$user['id']}</div>";
                $fixed++;
            } else {
                // Create a new user account for this seller application
                $password = 'temp123'; // Temporary password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Extract business name for first/last name
                $firstName = 'Business';
                $lastName = 'Owner';
                
                if ($app['owner_name']) {
                    $nameParts = explode(' ', trim($app['owner_name']), 2);
                    $firstName = $nameParts[0];
                    $lastName = isset($nameParts[1]) ? $nameParts[1] : 'Owner';
                } elseif ($app['business_name']) {
                    $firstName = $app['business_name'];
                    $lastName = 'Business';
                }
                
                $insertUserStmt = $pdo->prepare("
                    INSERT INTO users ($emailColumn, password_hash, first_name, last_name, phone_number, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                
                $insertUserStmt->execute([
                    $app['business_email'],
                    $hashedPassword,
                    $firstName,
                    $lastName,
                    '9800000000' // Default phone
                ]);
                
                $newUserId = $pdo->lastInsertId();
                
                // Link the application to the new user
                $updateStmt = $pdo->prepare("UPDATE seller_applications SET user_id = ? WHERE id = ?");
                $updateStmt->execute([$newUserId, $app['id']]);
                
                echo "<div style='color: blue;'>✅ Created new user ID {$newUserId} and linked</div>";
                echo "<div style='color: orange;'>📧 Email: {$app['business_email']}</div>";
                echo "<div style='color: orange;'>🔑 Temporary password: {$password}</div>";
                $created++;
            }
            
            echo "</div>";
        }
        
        echo "<h3>Summary</h3>";
        echo "<div style='color: green;'>✅ Fixed {$fixed} applications by linking to existing users</div>";
        echo "<div style='color: blue;'>✅ Created {$created} new user accounts</div>";
        echo "<div style='font-weight: bold;'>✅ Total applications processed: " . count($applications) . "</div>";
    }
    
    // Verify the fix
    $stmt = $pdo->query("SELECT COUNT(*) FROM seller_applications WHERE user_id IS NULL");
    $remaining = $stmt->fetchColumn();
    
    if ($remaining == 0) {
        echo "<div style='color: green; font-weight: bold; margin-top: 20px; padding: 15px; border: 2px solid green; background-color: #e8f5e8;'>🎉 SUCCESS: All seller applications now have proper user_id mapping!</div>";
    } else {
        echo "<div style='color: orange; margin-top: 20px;'>⚠️ {$remaining} applications still need user_id mapping</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; border: 1px solid red; background-color: #ffe8e8;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<p>Make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL/XAMPP is running</li>";
    echo "<li>Database 'nepalcart' exists</li>";
    echo "<li>Database credentials are correct</li>";
    echo "</ul>";
}
?>

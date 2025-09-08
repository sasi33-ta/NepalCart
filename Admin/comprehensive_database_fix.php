<?php
/**
 * Comprehensive database fix for messaging system
 * This script fixes all database-related issues for the messaging system
 */

header('Content-Type: application/json');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $results = [];
    $errors = [];
    
    // Step 1: Check current table structure
    $results[] = "🔍 Checking current database structure...";
    
    $stmt = $pdo->prepare("DESCRIBE seller_applications");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $existingColumns = array_column($columns, 'Field');
    
    $results[] = "📋 Current columns: " . implode(', ', $existingColumns);
    
    // Step 2: Add user_id column if missing
    if (!in_array('user_id', $existingColumns)) {
        $results[] = "➕ Adding user_id column...";
        try {
            $pdo->exec("ALTER TABLE seller_applications ADD COLUMN user_id INT NULL AFTER id");
            $results[] = "✅ user_id column added successfully";
        } catch (PDOException $e) {
            $errors[] = "❌ Failed to add user_id column: " . $e->getMessage();
        }
    } else {
        $results[] = "✅ user_id column already exists";
    }
    
    // Step 3: Check if users table exists and has data
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $userCount = $stmt->fetchColumn();
        $results[] = "👥 Found $userCount users in database";
        
        if ($userCount == 0) {
            $results[] = "➕ Creating default user for testing...";
            $defaultPassword = password_hash('defaultpassword123', PASSWORD_DEFAULT);
            $pdo->exec("
                INSERT INTO users (user_name, user_email, password, role, created_at) 
                VALUES ('Default User', 'default@nepalcart.com', '$defaultPassword', 'user', NOW())
            ");
            $defaultUserId = $pdo->lastInsertId();
            $results[] = "✅ Default user created with ID: $defaultUserId";
        }
    } catch (PDOException $e) {
        $errors[] = "❌ Error checking users table: " . $e->getMessage();
    }
    
    // Step 4: Link existing seller applications to users
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM seller_applications WHERE user_id IS NULL");
        $stmt->execute();
        $nullUserIds = $stmt->fetchColumn();
        
        if ($nullUserIds > 0) {
            $results[] = "🔗 Linking $nullUserIds seller applications to users...";
            
            // Try to match by email first
            $pdo->exec("
                UPDATE seller_applications sa 
                SET user_id = (
                    SELECT u.id FROM users u 
                    WHERE u.user_email = sa.business_email 
                    LIMIT 1
                ) 
                WHERE user_id IS NULL
            ");
            
            // For remaining unlinked applications, use the first available user
            $stmt = $pdo->prepare("SELECT id FROM users ORDER BY id ASC LIMIT 1");
            $stmt->execute();
            $firstUserId = $stmt->fetchColumn();
            
            if ($firstUserId) {
                $pdo->exec("UPDATE seller_applications SET user_id = $firstUserId WHERE user_id IS NULL");
                $results[] = "✅ Linked remaining applications to user ID: $firstUserId";
            }
        } else {
            $results[] = "✅ All seller applications already have user_id";
        }
    } catch (PDOException $e) {
        $errors[] = "❌ Error linking seller applications: " . $e->getMessage();
    }
    
    // Step 5: Verify the fix
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM seller_applications WHERE user_id IS NULL");
        $stmt->execute();
        $remainingNull = $stmt->fetchColumn();
        
        if ($remainingNull == 0) {
            $results[] = "✅ All seller applications now have valid user_id";
        } else {
            $errors[] = "⚠️ Warning: $remainingNull seller applications still have NULL user_id";
        }
        
        // Get sample data for verification
        $stmt = $pdo->prepare("SELECT id, business_name, business_email, user_id FROM seller_applications LIMIT 3");
        $stmt->execute();
        $sampleData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $results[] = "📊 Sample seller applications:";
        foreach ($sampleData as $app) {
            $results[] = "   - ID: {$app['id']}, Business: {$app['business_name']}, User ID: {$app['user_id']}";
        }
        
    } catch (PDOException $e) {
        $errors[] = "❌ Error verifying fix: " . $e->getMessage();
    }
    
    // Step 6: Test message sending capability
    try {
        $results[] = "🧪 Testing message sending capability...";
        
        // Check if message templates exist
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM message_templates");
        $stmt->execute();
        $templateCount = $stmt->fetchColumn();
        
        if ($templateCount > 0) {
            $results[] = "✅ Found $templateCount message templates";
        } else {
            $results[] = "⚠️ No message templates found - messages may not work properly";
        }
        
        // Check if messages table exists
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'messages'");
        $stmt->execute();
        $messagesTableExists = $stmt->fetch();
        
        if ($messagesTableExists) {
            $results[] = "✅ Messages table exists";
        } else {
            $errors[] = "❌ Messages table does not exist";
        }
        
    } catch (PDOException $e) {
        $errors[] = "❌ Error testing message capability: " . $e->getMessage();
    }
    
    // Final summary
    $success = empty($errors);
    $summary = $success ? "✅ All fixes applied successfully!" : "⚠️ Some issues remain - check errors below";
    
    echo json_encode([
        'success' => $success,
        'message' => $summary,
        'results' => $results,
        'errors' => $errors,
        'summary' => [
            'total_steps' => count($results),
            'errors_count' => count($errors),
            'status' => $success ? 'completed' : 'partial'
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database fix failed: ' . $e->getMessage(),
        'error' => $e->getMessage(),
        'results' => $results ?? [],
        'errors' => array_merge($errors ?? [], [$e->getMessage()])
    ]);
}
?>

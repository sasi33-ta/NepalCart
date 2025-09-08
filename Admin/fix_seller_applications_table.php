<?php
/**
 * Fix seller_applications table to add missing user_id column
 * This script adds the user_id column and creates a mapping for existing records
 */

header('Content-Type: application/json');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $results = [];
    
    // Check if user_id column exists
    $stmt = $pdo->prepare("SHOW COLUMNS FROM seller_applications LIKE 'user_id'");
    $stmt->execute();
    $columnExists = $stmt->fetch();
    
    if (!$columnExists) {
        $results[] = "Adding user_id column to seller_applications table...";
        
        // Add user_id column
        try {
            $pdo->exec("ALTER TABLE seller_applications ADD COLUMN user_id INT NULL AFTER id");
            $results[] = "✅ user_id column added successfully";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                $results[] = "ℹ️ user_id column already exists";
            } else {
                throw $e;
            }
        }
        
        // Create a default user if none exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
        $stmt->execute();
        $userCount = $stmt->fetchColumn();
        
        if ($userCount == 0) {
            $results[] = "Creating default user for existing seller applications...";
            
            // Create a default user
            $defaultPassword = password_hash('defaultpassword123', PASSWORD_DEFAULT);
            $pdo->exec("
                INSERT INTO users (user_name, user_email, password, role, created_at) 
                VALUES ('Default User', 'default@nepalcart.com', '$defaultPassword', 'user', NOW())
            ");
            $defaultUserId = $pdo->lastInsertId();
            $results[] = "✅ Default user created with ID: $defaultUserId";
        } else {
            // Get the first user ID
            $stmt = $pdo->prepare("SELECT id FROM users ORDER BY id ASC LIMIT 1");
            $stmt->execute();
            $defaultUserId = $stmt->fetchColumn();
            $results[] = "Using existing user ID: $defaultUserId";
        }
        
        // Update existing seller applications to have the default user_id
        $stmt = $pdo->prepare("UPDATE seller_applications SET user_id = ? WHERE user_id IS NULL");
        $stmt->execute([$defaultUserId]);
        $updatedRows = $stmt->rowCount();
        $results[] = "✅ Updated $updatedRows seller applications with user_id";
        
        // Make user_id NOT NULL after updating existing records
        $pdo->exec("ALTER TABLE seller_applications MODIFY COLUMN user_id INT NOT NULL");
        $results[] = "✅ Made user_id column NOT NULL";
        
        // Add foreign key constraint if users table exists
        try {
            $pdo->exec("ALTER TABLE seller_applications ADD CONSTRAINT fk_seller_app_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
            $results[] = "✅ Added foreign key constraint for user_id";
        } catch (PDOException $e) {
            $results[] = "⚠️ Could not add foreign key constraint: " . $e->getMessage();
        }
        
    } else {
        $results[] = "✅ user_id column already exists";
    }
    
    // Verify the table structure
    $stmt = $pdo->prepare("DESCRIBE seller_applications");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasUserId = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'user_id') {
            $hasUserId = true;
            break;
        }
    }
    
    if ($hasUserId) {
        $results[] = "✅ Verification: user_id column is present in seller_applications table";
        
        // Check if there are any records without user_id
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM seller_applications WHERE user_id IS NULL");
        $stmt->execute();
        $nullUserIds = $stmt->fetchColumn();
        
        if ($nullUserIds > 0) {
            $results[] = "⚠️ Warning: $nullUserIds seller applications have NULL user_id";
        } else {
            $results[] = "✅ All seller applications have valid user_id";
        }
    } else {
        $results[] = "❌ Error: user_id column is still missing";
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Database migration completed',
        'results' => $results
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database migration failed: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}
?>

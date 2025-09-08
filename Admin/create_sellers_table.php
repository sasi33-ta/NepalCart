<?php
/**
 * Create Sellers Table and Setup Seller Account System
 * This creates the sellers table and sets up the approval-to-dashboard flow
 */

header('Content-Type: text/html; charset=utf-8');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🏪 Setting Up Seller Account System</h1>";
    echo "<p>Creating sellers table and approval-to-dashboard flow...</p>";
    
    // Step 1: Create sellers table
    echo "<h2>1. Creating Sellers Table</h2>";
    
    $createSellersTable = "
        CREATE TABLE IF NOT EXISTS sellers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            application_id INT NOT NULL,
            business_name VARCHAR(255) NOT NULL,
            business_type VARCHAR(100) NOT NULL,
            business_description TEXT,
            business_email VARCHAR(255) NOT NULL,
            business_phone VARCHAR(20) NOT NULL,
            owner_name VARCHAR(255) NOT NULL,
            business_address TEXT,
            business_logo VARCHAR(255),
            seller_status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
            commission_rate DECIMAL(5,2) DEFAULT 5.00,
            total_sales DECIMAL(15,2) DEFAULT 0.00,
            total_orders INT DEFAULT 0,
            average_rating DECIMAL(3,2) DEFAULT 0.00,
            total_reviews INT DEFAULT 0,
            approved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_application_id (application_id),
            INDEX idx_business_email (business_email),
            INDEX idx_seller_status (seller_status),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (application_id) REFERENCES seller_applications(id) ON DELETE CASCADE
        )
    ";
    
    $pdo->exec($createSellersTable);
    echo "<div style='color: green;'>✅ Sellers table created successfully</div>";
    
    // Step 2: Create seller_sessions table for login management
    echo "<h2>2. Creating Seller Sessions Table</h2>";
    
    $createSessionsTable = "
        CREATE TABLE IF NOT EXISTS seller_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            seller_id INT NOT NULL,
            session_token VARCHAR(255) NOT NULL UNIQUE,
            expires_at TIMESTAMP NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            user_agent TEXT,
            is_active TINYINT(1) DEFAULT 1,
            INDEX idx_seller_id (seller_id),
            INDEX idx_session_token (session_token),
            INDEX idx_expires_at (expires_at),
            FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE CASCADE
        )
    ";
    
    $pdo->exec($createSessionsTable);
    echo "<div style='color: green;'>✅ Seller sessions table created successfully</div>";
    
    // Step 3: Check existing approved applications and create seller accounts
    echo "<h2>3. Creating Seller Accounts for Approved Applications</h2>";
    
    $stmt = $pdo->query("
        SELECT sa.*, u.email as user_email 
        FROM seller_applications sa 
        LEFT JOIN users u ON sa.user_id = u.id 
        WHERE COALESCE(sa.application_status, sa.status, 'pending') = 'approved'
        AND sa.id NOT IN (SELECT application_id FROM sellers)
    ");
    $approvedApps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($approvedApps) . " approved applications without seller accounts</p>";
    
    $insertSellerStmt = $pdo->prepare("
        INSERT INTO sellers (
            user_id, application_id, business_name, business_type, business_description,
            business_email, business_phone, owner_name, seller_status, approved_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
    ");
    
    $created = 0;
    foreach ($approvedApps as $app) {
        if ($app['user_id']) {
            $insertSellerStmt->execute([
                $app['user_id'],
                $app['id'],
                $app['business_name'],
                $app['business_type'] ?? 'sole_proprietorship',
                $app['business_description'] ?? '',
                $app['business_email'],
                $app['business_phone'],
                $app['owner_name'],
            ]);
            
            $sellerId = $pdo->lastInsertId();
            echo "<div style='color: blue;'>✅ Created seller account ID $sellerId for: {$app['business_name']}</div>";
            $created++;
        }
    }
    
    echo "<p><strong>Created $created seller accounts</strong></p>";
    
    // Step 4: Create sample seller account if none exist
    if ($created == 0) {
        echo "<h2>4. Creating Sample Seller Account</h2>";
        
        // Get or create a sample user
        $stmt = $pdo->query("SELECT id FROM users LIMIT 1");
        $userId = $stmt->fetchColumn();
        
        if (!$userId) {
            // Create sample user
            $stmt = $pdo->query("DESCRIBE users");
            $userColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
            $emailColumn = in_array('user_email', $userColumns) ? 'user_email' : 'email';
            
            $pdo->prepare("
                INSERT INTO users ($emailColumn, password_hash, first_name, last_name, phone_number) 
                VALUES (?, ?, ?, ?, ?)
            ")->execute([
                'seller@demo.com',
                password_hash('seller123', PASSWORD_DEFAULT),
                'Demo',
                'Seller',
                '9800000001'
            ]);
            $userId = $pdo->lastInsertId();
            echo "<div style='color: blue;'>✅ Created sample user for seller</div>";
        }
        
        // Create sample seller application
        $pdo->prepare("
            INSERT INTO seller_applications (
                user_id, business_name, business_type, business_description,
                business_email, business_phone, owner_name, application_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')
        ")->execute([
            $userId,
            'Demo Store',
            'sole_proprietorship',
            'A demo store for testing the seller dashboard',
            'seller@demo.com',
            '9800000001',
            'Demo Store Owner'
        ]);
        $appId = $pdo->lastInsertId();
        
        // Create seller account
        $insertSellerStmt->execute([
            $userId,
            $appId,
            'Demo Store',
            'sole_proprietorship',
            'A demo store for testing the seller dashboard',
            'seller@demo.com',
            '9800000001',
            'Demo Store Owner'
        ]);
        $sellerId = $pdo->lastInsertId();
        
        echo "<div style='color: green;'>✅ Created sample seller account:</div>";
        echo "<div style='margin-left: 20px;'>";
        echo "<p><strong>Email:</strong> seller@demo.com</p>";
        echo "<p><strong>Password:</strong> seller123</p>";
        echo "<p><strong>Business:</strong> Demo Store</p>";
        echo "<p><strong>Seller ID:</strong> $sellerId</p>";
        echo "</div>";
    }
    
    // Step 5: Show current seller accounts
    echo "<h2>5. Current Seller Accounts</h2>";
    
    $stmt = $pdo->query("
        SELECT s.*, sa.application_status, u.email as user_email
        FROM sellers s
        LEFT JOIN seller_applications sa ON s.application_id = sa.id
        LEFT JOIN users u ON s.user_id = u.id
        ORDER BY s.created_at DESC
    ");
    $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($sellers) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th style='padding: 8px;'>ID</th>";
        echo "<th style='padding: 8px;'>Business Name</th>";
        echo "<th style='padding: 8px;'>Email</th>";
        echo "<th style='padding: 8px;'>Status</th>";
        echo "<th style='padding: 8px;'>User ID</th>";
        echo "<th style='padding: 8px;'>App ID</th>";
        echo "</tr>";
        
        foreach ($sellers as $seller) {
            echo "<tr>";
            echo "<td style='padding: 8px;'>{$seller['id']}</td>";
            echo "<td style='padding: 8px;'>{$seller['business_name']}</td>";
            echo "<td style='padding: 8px;'>{$seller['business_email']}</td>";
            echo "<td style='padding: 8px;'>{$seller['seller_status']}</td>";
            echo "<td style='padding: 8px;'>{$seller['user_id']}</td>";
            echo "<td style='padding: 8px;'>{$seller['application_id']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No seller accounts found</p>";
    }
    
    echo "<h2>✅ Seller Account System Setup Complete!</h2>";
    echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h3>What's Been Set Up:</h3>";
    echo "<ul>";
    echo "<li>✅ Sellers table created with all necessary fields</li>";
    echo "<li>✅ Seller sessions table for login management</li>";
    echo "<li>✅ Existing approved applications converted to seller accounts</li>";
    echo "<li>✅ Sample seller account created for testing</li>";
    echo "</ul>";
    
    echo "<h3>Next Steps:</h3>";
    echo "<ol>";
    echo "<li>Create seller login system</li>";
    echo "<li>Build seller dashboard</li>";
    echo "<li>Update approval process to auto-create seller accounts</li>";
    echo "<li>Test the complete flow</li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; border: 1px solid red; background-color: #ffe8e8; border-radius: 10px;'>";
    echo "<h2>❌ Setup Error</h2>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

<?php
// Fix database structure for complete seller system
header('Content-Type: application/json');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $results = [];
    
    // 1. Check and fix seller_applications table
    $results['seller_applications'] = checkAndFixSellerApplications($pdo);
    
    // 2. Check and fix sellers table
    $results['sellers'] = checkAndFixSellers($pdo);
    
    // 3. Check and fix messages table
    $results['messages'] = checkAndFixMessages($pdo);
    
    // 4. Check and create message_templates table
    $results['message_templates'] = checkAndFixMessageTemplates($pdo);
    
    echo json_encode([
        'success' => true,
        'message' => 'Database structure check completed',
        'results' => $results
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function checkAndFixSellerApplications($pdo) {
    $fixes = [];
    
    // Check if table exists
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'seller_applications'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $fixes[] = 'Table does not exist - needs creation';
        return $fixes;
    }
    
    // Check required columns
    $requiredColumns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'user_id' => 'INT',
        'business_name' => 'VARCHAR(255)',
        'business_email' => 'VARCHAR(255)',
        'application_status' => 'ENUM("pending", "approved", "rejected", "suspended") DEFAULT "pending"',
        'admin_notes' => 'TEXT',
        'reviewed_by' => 'VARCHAR(255)',
        'reviewed_at' => 'TIMESTAMP NULL',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    $stmt = $pdo->prepare("DESCRIBE seller_applications");
    $stmt->execute();
    $existingColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    foreach ($requiredColumns as $column => $definition) {
        if (!in_array($column, $existingColumns)) {
            try {
                $pdo->exec("ALTER TABLE seller_applications ADD COLUMN $column $definition");
                $fixes[] = "Added column: $column";
            } catch (Exception $e) {
                $fixes[] = "Failed to add column $column: " . $e->getMessage();
            }
        }
    }
    
    return $fixes ?: ['Table structure is correct'];
}

function checkAndFixSellers($pdo) {
    $fixes = [];
    
    // Check if table exists
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'sellers'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $fixes[] = 'Table does not exist - needs creation';
        return $fixes;
    }
    
    // Check required columns
    $requiredColumns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'user_id' => 'INT',
        'application_id' => 'INT',
        'business_name' => 'VARCHAR(255)',
        'business_email' => 'VARCHAR(255)',
        'password_hash' => 'VARCHAR(255)',
        'status' => 'ENUM("active", "inactive", "suspended") DEFAULT "active"',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    $stmt = $pdo->prepare("DESCRIBE sellers");
    $stmt->execute();
    $existingColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    
    foreach ($requiredColumns as $column => $definition) {
        if (!in_array($column, $existingColumns)) {
            try {
                $pdo->exec("ALTER TABLE sellers ADD COLUMN $column $definition");
                $fixes[] = "Added column: $column";
            } catch (Exception $e) {
                $fixes[] = "Failed to add column $column: " . $e->getMessage();
            }
        }
    }
    
    return $fixes ?: ['Table structure is correct'];
}

function checkAndFixMessages($pdo) {
    $fixes = [];
    
    // Check if table exists
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'messages'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        // Create messages table
        $createTable = "
            CREATE TABLE messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                sender_id INT NOT NULL,
                sender_type ENUM('admin', 'user', 'seller') NOT NULL,
                recipient_id INT NOT NULL,
                recipient_type ENUM('user', 'seller', 'admin') NOT NULL,
                subject VARCHAR(255),
                message TEXT,
                message_type VARCHAR(50) DEFAULT 'notification',
                priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_recipient (recipient_id, recipient_type),
                INDEX idx_sender (sender_id, sender_type),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        try {
            $pdo->exec($createTable);
            $fixes[] = 'Created messages table';
        } catch (Exception $e) {
            $fixes[] = 'Failed to create messages table: ' . $e->getMessage();
        }
        
        return $fixes;
    }
    
    return ['Table exists'];
}

function checkAndFixMessageTemplates($pdo) {
    $fixes = [];
    
    // Check if table exists
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'message_templates'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        // Create message_templates table
        $createTable = "
            CREATE TABLE message_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                message_type VARCHAR(50) NOT NULL,
                subject_template TEXT,
                message_template TEXT,
                variables JSON,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_name_type (name, message_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        try {
            $pdo->exec($createTable);
            $fixes[] = 'Created message_templates table';
            
            // Insert default templates
            $templates = [
                [
                    'name' => 'seller_approval',
                    'message_type' => 'approval',
                    'subject_template' => 'Congratulations! Your Seller Application Has Been Approved',
                    'message_template' => "Dear {business_name} Team,\n\nGreat news! Your seller application has been approved and your account is now active.\n\nYour Login Credentials:\nEmail: {seller_email}\nPassword: {seller_password}\n\nAdmin Message: {admin_message}\n\nYou can now access your seller dashboard to:\n• Complete your business profile\n• Add your products\n• Start selling on NepalCart\n\nDashboard: {dashboard_url}\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team"
                ],
                [
                    'name' => 'seller_rejection',
                    'message_type' => 'rejection',
                    'subject_template' => 'Update on Your Seller Application',
                    'message_template' => "Dear {business_name} Team,\n\nThank you for your interest in selling on NepalCart. After careful review, we regret to inform you that your seller application has been rejected.\n\nReason: {admin_message}\n\nWhat you can do next:\n• Review our seller guidelines\n• Address the mentioned concerns\n• Reapply when ready\n\nIf you have questions about this decision, please contact our support team.\n\nBest regards,\nNepalCart Admin Team"
                ],
                [
                    'name' => 'seller_suspension',
                    'message_type' => 'suspension',
                    'subject_template' => 'Important: Your Seller Application Status',
                    'message_template' => "Dear {business_name} Team,\n\nYour seller application has been suspended pending further review.\n\nReason: {admin_message}\n\nNext steps:\n• Review the suspension reason\n• Provide any requested documentation\n• Contact support for clarification\n\nYour application will remain suspended until the issues are resolved.\n\nBest regards,\nNepalCart Admin Team"
                ]
            ];
            
            foreach ($templates as $template) {
                $stmt = $pdo->prepare("
                    INSERT INTO message_templates (name, message_type, subject_template, message_template, variables) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $template['name'],
                    $template['message_type'],
                    $template['subject_template'],
                    $template['message_template'],
                    json_encode(['business_name', 'seller_email', 'seller_password', 'admin_message', 'dashboard_url'])
                ]);
            }
            
            $fixes[] = 'Inserted default message templates';
            
        } catch (Exception $e) {
            $fixes[] = 'Failed to create message_templates table: ' . $e->getMessage();
        }
        
        return $fixes;
    }
    
    return ['Table exists'];
}
?>

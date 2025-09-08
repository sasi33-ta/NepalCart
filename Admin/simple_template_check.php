<?php
/**
 * Simple template checker - no external dependencies
 */

header('Content-Type: text/html; charset=utf-8');

try {
    // Direct database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Message Templates Check</h2>";
    
    // Check if message_templates table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'message_templates'");
    if ($stmt->rowCount() == 0) {
        echo "<div style='color: red;'>❌ message_templates table does not exist!</div>";
        echo "<p>Creating message_templates table...</p>";
        
        // Create the table
        $createTableSql = "CREATE TABLE IF NOT EXISTS message_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            message_type ENUM('approval', 'rejection', 'suspension', 'notification', 'general') DEFAULT 'general',
            variables TEXT COMMENT 'JSON array of available variables',
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $pdo->exec($createTableSql);
        echo "<div style='color: green;'>✅ message_templates table created!</div>";
    } else {
        echo "<div style='color: green;'>✅ message_templates table exists</div>";
    }
    
    // Get all templates
    $stmt = $pdo->query("SELECT * FROM message_templates WHERE is_active = 1 ORDER BY name");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($templates) . " active templates:</h3>";
    
    if (count($templates) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th style='padding: 8px;'>ID</th>";
        echo "<th style='padding: 8px;'>Name</th>";
        echo "<th style='padding: 8px;'>Type</th>";
        echo "<th style='padding: 8px;'>Subject</th>";
        echo "</tr>";
        
        foreach ($templates as $template) {
            echo "<tr>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($template['id']) . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($template['name']) . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($template['message_type']) . "</td>";
            echo "<td style='padding: 8px;'>" . htmlspecialchars($template['subject']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<div style='color: orange;'>⚠️ No templates found. Creating default templates...</div>";
        
        // Create default templates
        $templates = [
            [
                'name' => 'Seller Application Approved',
                'subject' => 'Congratulations! Your NepalCart Seller Application has been Approved',
                'message' => "Dear {{business_name}} Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: {{business_email}}\nPassword: {{password}}\n\nAdmin Message: {{admin_message}}\n\nNext steps:\n1. Access your seller dashboard\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team",
                'message_type' => 'approval',
                'variables' => '["business_name", "business_email", "password", "admin_message"]'
            ],
            [
                'name' => 'Seller Application Rejected',
                'subject' => 'Your NepalCart Seller Application Status',
                'message' => "Dear {{business_name}} Team,\n\nWe regret to inform you that your seller application has been rejected.\n\nReason: {{rejection_reason}}\n\nYou may reapply after addressing the mentioned concerns. Please review our seller guidelines and ensure all requirements are met.\n\nIf you have questions, please contact our support team.\n\nBest regards,\nNepalCart Admin Team",
                'message_type' => 'rejection',
                'variables' => '["business_name", "rejection_reason"]'
            ],
            [
                'name' => 'Seller Account Suspended',
                'subject' => 'Important: Your NepalCart Seller Account Status',
                'message' => "Dear {{business_name}} Team,\n\nYour seller account has been suspended.\n\nReason: {{suspension_reason}}\n\nTo reactivate your account, please:\n1. Review the reason for suspension\n2. Take necessary corrective actions\n3. Contact our support team\n\nYour account access has been temporarily restricted until this matter is resolved.\n\nBest regards,\nNepalCart Admin Team",
                'message_type' => 'suspension',
                'variables' => '["business_name", "suspension_reason"]'
            ]
        ];
        
        $insertStmt = $pdo->prepare("
            INSERT INTO message_templates (name, subject, message, message_type, variables, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        
        foreach ($templates as $template) {
            // Check if template already exists
            $checkStmt = $pdo->prepare("SELECT id FROM message_templates WHERE name = ?");
            $checkStmt->execute([$template['name']]);
            
            if (!$checkStmt->fetch()) {
                $insertStmt->execute([
                    $template['name'],
                    $template['subject'],
                    $template['message'],
                    $template['message_type'],
                    $template['variables']
                ]);
                echo "<div style='color: blue;'>✅ Created template: " . htmlspecialchars($template['name']) . "</div>";
            } else {
                echo "<div style='color: gray;'>ℹ️ Template exists: " . htmlspecialchars($template['name']) . "</div>";
            }
        }
        
        echo "<p><strong>Templates created! Refresh this page to see them.</strong></p>";
    }
    
    // Check for required templates
    $requiredTemplates = [
        'Seller Application Approved',
        'Seller Application Rejected', 
        'Seller Account Suspended'
    ];
    
    echo "<h3>Required Templates Check:</h3>";
    foreach ($requiredTemplates as $templateName) {
        $found = false;
        foreach ($templates as $template) {
            if ($template['name'] === $templateName) {
                echo "<div style='color: green;'>✅ Found: " . htmlspecialchars($templateName) . " (ID: " . $template['id'] . ")</div>";
                $found = true;
                break;
            }
        }
        if (!$found) {
            echo "<div style='color: red;'>❌ Missing: " . htmlspecialchars($templateName) . "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<p>Make sure:</p>";
    echo "<ul>";
    echo "<li>MySQL/XAMPP is running</li>";
    echo "<li>Database 'nepalcart' exists</li>";
    echo "<li>Database credentials are correct</li>";
    echo "</ul>";
}
?>

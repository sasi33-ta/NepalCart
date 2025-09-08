<?php
/**
 * Quick script to check if message templates exist in the database
 */

require_once '../Login_Signup/config/database.php';
require_once 'MessageManager.php';

try {
    // Create database connection
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    echo "<h2>Checking Message Templates</h2>";
    
    // Initialize MessageManager
    $messageManager = new MessageManager($db, 1);
    
    // Get all templates
    $result = $messageManager->getMessageTemplates();
    
    if ($result['success']) {
        echo "<h3>Found " . count($result['templates']) . " templates:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Type</th><th>Active</th></tr>";
        
        foreach ($result['templates'] as $template) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($template['id']) . "</td>";
            echo "<td>" . htmlspecialchars($template['name']) . "</td>";
            echo "<td>" . htmlspecialchars($template['message_type']) . "</td>";
            echo "<td>" . ($template['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check for specific templates needed by sendStatusMessage
        $requiredTemplates = [
            'Seller Application Approved',
            'Seller Application Rejected', 
            'Seller Account Suspended'
        ];
        
        echo "<h3>Required Templates Check:</h3>";
        foreach ($requiredTemplates as $templateName) {
            $found = false;
            foreach ($result['templates'] as $template) {
                if ($template['name'] === $templateName) {
                    echo "✅ Found: " . htmlspecialchars($templateName) . " (ID: " . $template['id'] . ")<br>";
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                echo "❌ Missing: " . htmlspecialchars($templateName) . "<br>";
            }
        }
        
    } else {
        echo "❌ Error getting templates: " . htmlspecialchars($result['message']);
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage());
}
?>

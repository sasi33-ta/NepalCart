<?php
/**
 * Cleanup script for message templates
 * This will remove duplicates and ensure we have the correct templates
 */

require_once '../Login_Signup/config/database.php';

echo "<h1>Message Templates Cleanup</h1>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit;
    }
    
    echo "✅ Database connection successful<br>";
    
    // First, let's see what templates we currently have
    echo "<h2>Current Templates</h2>";
    $stmt = $db->query("SELECT id, name, message_type FROM message_templates ORDER BY id");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($templates) . " templates:<br>";
    foreach ($templates as $template) {
        echo "- ID {$template['id']}: {$template['name']} ({$template['message_type']})<br>";
    }
    
    // Remove all existing templates
    echo "<h2>Cleaning Up Templates</h2>";
    $db->exec("DELETE FROM message_templates");
    echo "✅ Removed all existing templates<br>";
    
    // Reset auto-increment counter
    $db->exec("ALTER TABLE message_templates AUTO_INCREMENT = 1");
    echo "✅ Reset auto-increment counter<br>";
    
    // Insert the correct templates
    echo "<h2>Inserting Correct Templates</h2>";
    
    $correctTemplates = [
        [
            'name' => 'Seller Approval',
            'subject' => 'Congratulations! Your Seller Application Has Been Approved',
            'message' => "Dear {{business_name}},\n\nWe are pleased to inform you that your seller application has been approved!\n\n**Application Details:**\n- Business Name: {{business_name}}\n- Approval Date: {{approval_date}}\n\n**Next Steps:**\n{{next_steps}}\n\nYou can now access your seller dashboard and start listing your products on NepalCart.\n\nIf you have any questions, please don't hesitate to contact our support team.\n\nBest regards,\nNepalCart Team",
            'message_type' => 'approval',
            'variables' => '["business_name", "approval_date", "next_steps"]'
        ],
        [
            'name' => 'Seller Rejection',
            'subject' => 'Update on Your Seller Application',
            'message' => "Dear {{business_name}},\n\nWe regret to inform you that your seller application has not been approved at this time.\n\n**Rejection Reason:**\n{{rejection_reason}}\n\n**Improvement Suggestions:**\n{{improvement_suggestions}}\n\n**Reapplication:**\nYou may reapply after {{reapply_days}} days. Please ensure all required documents are properly uploaded and business information is accurate.\n\nIf you have any questions or need clarification, please contact our support team.\n\nBest regards,\nNepalCart Team",
            'message_type' => 'rejection',
            'variables' => '["business_name", "rejection_reason", "improvement_suggestions", "reapply_days"]'
        ],
        [
            'name' => 'Account Suspension',
            'subject' => 'Important: Your Seller Account Has Been Suspended',
            'message' => "Dear {{business_name}},\n\nThis is to notify you that your seller account has been suspended.\n\n**Suspension Details:**\n- Reason: {{suspension_reason}}\n- Duration: {{suspension_duration}}\n- Suspension Date: {{suspension_date}}\n- Review Date: {{review_date}}\n\n**Restoration Requirements:**\n{{restoration_requirements}}\n\nPlease contact our support team for further assistance and to discuss account restoration.\n\nBest regards,\nNepalCart Team",
            'message_type' => 'suspension',
            'variables' => '["business_name", "suspension_reason", "suspension_duration", "suspension_date", "review_date", "restoration_requirements"]'
        ],
        [
            'name' => 'General Notification',
            'subject' => 'Important Information from NepalCart',
            'message' => "Dear User,\n\n{{message}}\n\nBest regards,\nNepalCart Team",
            'message_type' => 'notification',
            'variables' => '["message"]'
        ]
    ];
    
    $stmt = $db->prepare("
        INSERT INTO message_templates (name, subject, message, message_type, variables, is_active) 
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    
    foreach ($correctTemplates as $template) {
        $stmt->execute([
            $template['name'],
            $template['subject'],
            $template['message'],
            $template['message_type'],
            $template['variables']
        ]);
        echo "✅ Inserted template: {$template['name']}<br>";
    }
    
    // Verify the templates
    echo "<h2>Verification</h2>";
    $stmt = $db->query("SELECT id, name, message_type FROM message_templates ORDER BY id");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Now have " . count($templates) . " templates:<br>";
    foreach ($templates as $template) {
        echo "- ID {$template['id']}: {$template['name']} ({$template['message_type']})<br>";
    }
    
    echo "<h2>Cleanup Complete!</h2>";
    echo "✅ Message templates have been cleaned up and reset to the correct set.<br>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
}
?>

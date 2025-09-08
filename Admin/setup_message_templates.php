<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Message Templates - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-envelope-open-text mr-3 text-blue-600"></i>
                Setup Message Templates
            </h1>
            
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_templates'])) {
                try {
                    // Database connection
                    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    // Set charset to utf8 to avoid emoji issues
                    $pdo->exec("SET NAMES utf8");
                    
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-green-600 mb-4">Setting up message templates...</h2>';
                    
                    // Create message_templates table if it doesn't exist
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
                    
                    echo '<div class="flex items-center text-green-600 mb-2">';
                    echo '<i class="fas fa-check-circle mr-2"></i>';
                    echo "Message templates table created/verified";
                    echo '</div>';
                    
                    // Define templates (without emojis to avoid charset issues)
                    $templates = [
                        [
                            'name' => 'Seller Application Approved',
                            'subject' => 'Congratulations! Your NepalCart Seller Application has been Approved',
                            'message' => "Dear {{business_name}} Team,\n\nWe are pleased to inform you that your seller application has been approved!\n\nYour Login Credentials:\nEmail: {{business_email}}\nPassword: {{password}}\n\nAdmin Message: {{admin_message}}\n\nNext steps:\n1. Access your seller dashboard at: http://localhost/NepalCart/Components/Seller/seller_login.php\n2. Complete your store setup\n3. Start adding your products\n\nWelcome to the NepalCart family!\n\nBest regards,\nNepalCart Admin Team",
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
                        ],
                        [
                            'name' => 'General Notification',
                            'subject' => 'Important Notification from NepalCart',
                            'message' => "Dear {{recipient_name}},\n\n{{notification_message}}\n\nIf you have any questions, please don't hesitate to contact our support team.\n\nBest regards,\nNepalCart Team",
                            'message_type' => 'notification',
                            'variables' => '["recipient_name", "notification_message"]'
                        ],
                        [
                            'name' => 'Welcome Message',
                            'subject' => 'Welcome to NepalCart!',
                            'message' => "Dear {{user_name}},\n\nWelcome to NepalCart! We're excited to have you as part of our community.\n\n{{welcome_message}}\n\nGet started by:\n1. Exploring our products\n2. Setting up your profile\n3. Making your first purchase\n\nHappy shopping!\n\nBest regards,\nNepalCart Team",
                            'message_type' => 'general',
                            'variables' => '["user_name", "welcome_message"]'
                        ]
                    ];
                    
                    // Insert templates
                    $insertedCount = 0;
                    foreach ($templates as $template) {
                        // Check if template already exists
                        $checkStmt = $pdo->prepare("SELECT id FROM message_templates WHERE name = ?");
                        $checkStmt->execute([$template['name']]);
                        
                        if (!$checkStmt->fetch()) {
                            $insertStmt = $pdo->prepare("
                                INSERT INTO message_templates (name, subject, message, message_type, variables, is_active)
                                VALUES (?, ?, ?, ?, ?, 1)
                            ");
                            $insertStmt->execute([
                                $template['name'],
                                $template['subject'],
                                $template['message'],
                                $template['message_type'],
                                $template['variables']
                            ]);
                            $insertedCount++;
                            
                            echo '<div class="flex items-center text-blue-600 mb-1">';
                            echo '<i class="fas fa-plus-circle mr-2"></i>';
                            echo "Created template: " . htmlspecialchars($template['name']);
                            echo '</div>';
                        } else {
                            echo '<div class="flex items-center text-gray-600 mb-1">';
                            echo '<i class="fas fa-check mr-2"></i>';
                            echo "Template exists: " . htmlspecialchars($template['name']);
                            echo '</div>';
                        }
                    }
                    
                    echo '</div>';
                    
                    // Show results
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">';
                    echo '<h3 class="font-semibold text-green-800 mb-3">✅ Setup Complete!</h3>';
                    echo '<ul class="text-green-700 space-y-1">';
                    echo "<li>• {$insertedCount} new templates created</li>";
                    echo '<li>• All templates are now active and ready to use</li>';
                    echo '<li>• Admin dashboard messaging should work properly</li>';
                    echo '</ul>';
                    echo '</div>';
                    
                    // Show template list
                    $stmt = $pdo->prepare("SELECT * FROM message_templates ORDER BY id");
                    $stmt->execute();
                    $allTemplates = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                    echo '<h3 class="font-semibold text-blue-800 mb-3">📋 Available Templates</h3>';
                    echo '<div class="space-y-2">';
                    foreach ($allTemplates as $template) {
                        echo '<div class="bg-white p-3 rounded border">';
                        echo '<div class="flex items-center justify-between">';
                        echo '<div>';
                        echo '<h4 class="font-medium text-gray-800">' . htmlspecialchars($template['name']) . '</h4>';
                        echo '<p class="text-sm text-gray-600">ID: ' . $template['id'] . ' | Type: ' . $template['message_type'] . '</p>';
                        echo '</div>';
                        echo '<span class="text-xs px-2 py-1 rounded ' . ($template['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') . '">';
                        echo $template['is_active'] ? 'Active' : 'Inactive';
                        echo '</span>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="mt-6 text-center">';
                    echo '<a href="admin_dashboard.html" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">';
                    echo '<i class="fas fa-arrow-left mr-2"></i>Back to Admin Dashboard';
                    echo '</a>';
                    echo '</div>';
                    
                } catch (Exception $e) {
                    echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                    echo '<div class="flex items-center text-red-800">';
                    echo '<i class="fas fa-exclamation-circle mr-3"></i>';
                    echo '<div>';
                    echo '<h3 class="font-semibold">Setup failed!</h3>';
                    echo '<p class="text-sm mt-1">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                // Show setup form
                ?>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-6">
                    <h2 class="text-lg font-semibold text-yellow-800 mb-3">⚠️ Missing Message Templates</h2>
                    <p class="text-yellow-700 mb-4">
                        The admin dashboard requires message templates to send notifications to sellers and users. 
                        This setup will create the following templates:
                    </p>
                    <ul class="text-yellow-700 space-y-1 mb-4">
                        <li class="flex items-center"><i class="fas fa-check mr-2"></i>Seller Application Approved</li>
                        <li class="flex items-center"><i class="fas fa-check mr-2"></i>Seller Application Rejected</li>
                        <li class="flex items-center"><i class="fas fa-check mr-2"></i>Seller Account Suspended</li>
                        <li class="flex items-center"><i class="fas fa-check mr-2"></i>General Notification</li>
                        <li class="flex items-center"><i class="fas fa-check mr-2"></i>Welcome Message</li>
                    </ul>
                </div>
                
                <form method="POST" class="text-center">
                    <button 
                        type="submit" 
                        name="setup_templates" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200"
                    >
                        <i class="fas fa-magic mr-2"></i>
                        Create Message Templates
                    </button>
                </form>
                
                <div class="mt-6 text-center text-gray-600">
                    <p class="text-sm">
                        <i class="fas fa-info-circle mr-1"></i>
                        This will create the templates needed for the admin messaging system.
                    </p>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</body>
</html>

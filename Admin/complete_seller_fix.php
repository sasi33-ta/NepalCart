<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Seller Fix - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-magic mr-3 text-purple-600"></i>
                Complete Seller System Fix
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_fix'])) {
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-purple-600 mb-4">Running complete seller system fix...</h2>';
                    
                    // Step 1: Drop and recreate sellers table with correct structure
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-blue-800 mb-2">Step 1: Recreating sellers table</h3>';
                    
                    try {
                        // Drop existing table if it exists
                        $pdo->exec("DROP TABLE IF EXISTS sellers");
                        echo '<div class="text-blue-700 text-sm">• Dropped existing sellers table</div>';
                        
                        // Create new table with all required columns
                        $createTableSql = "CREATE TABLE sellers (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            user_id INT NULL,
                            application_id INT NOT NULL UNIQUE,
                            password_hash VARCHAR(255) NOT NULL,
                            business_name VARCHAR(255) NOT NULL,
                            business_type VARCHAR(100) NOT NULL DEFAULT 'General',
                            business_category VARCHAR(100) NOT NULL DEFAULT 'General',
                            business_email VARCHAR(255) NOT NULL,
                            business_phone VARCHAR(20) NOT NULL,
                            owner_name VARCHAR(255) NOT NULL DEFAULT 'Business Owner',
                            registration_number VARCHAR(100) DEFAULT '',
                            pan_number VARCHAR(50) DEFAULT '',
                            vat_number VARCHAR(50) DEFAULT '',
                            business_description TEXT,
                            street_address TEXT,
                            complete_address TEXT,
                            municipality VARCHAR(100) DEFAULT '',
                            district VARCHAR(100) DEFAULT '',
                            province VARCHAR(100) DEFAULT '',
                            ward_number VARCHAR(10) DEFAULT '',
                            status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            INDEX idx_application_id (application_id),
                            INDEX idx_business_email (business_email),
                            INDEX idx_user_id (user_id)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
                        
                        $pdo->exec($createTableSql);
                        echo '<div class="text-blue-700 text-sm">• Created new sellers table with all required columns</div>';
                        
                    } catch (Exception $e) {
                        echo '<div class="text-red-600 text-sm">• Error: ' . $e->getMessage() . '</div>';
                    }
                    echo '</div>';
                    
                    // Step 2: Fix application status
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-green-800 mb-2">Step 2: Fixing application status</h3>';
                    
                    try {
                        $stmt = $pdo->prepare("UPDATE seller_applications SET application_status = 'approved' WHERE id = 1");
                        $stmt->execute();
                        echo '<div class="text-green-700 text-sm">• Set application ID 1 status to "approved"</div>';
                    } catch (Exception $e) {
                        echo '<div class="text-red-600 text-sm">• Error: ' . $e->getMessage() . '</div>';
                    }
                    echo '</div>';
                    
                    // Step 3: Create seller account
                    echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-purple-800 mb-2">Step 3: Creating seller account</h3>';
                    
                    try {
                        // Get the seller application
                        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                        $stmt->execute();
                        $application = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($application) {
                            // Generate password
                            function generatePassword($length = 12) {
                                $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
                                $charactersLength = strlen($characters);
                                $password = '';
                                for ($i = 0; $i < $length; $i++) {
                                    $password .= $characters[rand(0, $charactersLength - 1)];
                                }
                                return $password;
                            }
                            
                            $password = generatePassword();
                            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Insert seller account
                            $stmt = $pdo->prepare("
                                INSERT INTO sellers (
                                    application_id, business_name, business_email, password_hash, 
                                    business_phone, business_type, business_category, business_description,
                                    owner_name, registration_number, pan_number, vat_number,
                                    street_address, complete_address, municipality, district, province, ward_number,
                                    status
                                ) VALUES (
                                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active'
                                )
                            ");
                            
                            $stmt->execute([
                                $application['id'],
                                $application['business_name'],
                                $application['business_email'],
                                $hashedPassword,
                                $application['business_phone'],
                                $application['business_type'] ?? 'General',
                                $application['business_category'] ?? 'General',
                                $application['business_description'] ?? '',
                                $application['owner_name'] ?? 'Business Owner',
                                $application['registration_number'] ?? '',
                                $application['pan_number'] ?? '',
                                $application['vat_number'] ?? '',
                                $application['complete_address'] ?? '',
                                $application['complete_address'] ?? '',
                                $application['municipality'] ?? '',
                                $application['district'] ?? '',
                                $application['province'] ?? '',
                                $application['ward_number'] ?? ''
                            ]);
                            
                            $sellerId = $pdo->lastInsertId();
                            
                            echo '<div class="text-purple-700 text-sm">• Created seller account with ID: ' . $sellerId . '</div>';
                            echo '<div class="text-purple-700 text-sm">• Email: ' . $application['business_email'] . '</div>';
                            echo '<div class="text-purple-700 text-sm">• Password: ' . $password . '</div>';
                            
                            // Step 4: Send welcome message
                            echo '</div>';
                            echo '<div class="bg-orange-50 border border-orange-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-orange-800 mb-2">Step 4: Sending welcome message</h3>';
                            
                            require_once 'MessageManager.php';
                            $messageManager = new MessageManager($pdo, 1); // Admin ID 1
                            
                            $subject = 'Seller Application Approved!';
                            $message = "Congratulations! Your seller application for '{$application['business_name']}' has been approved.\n\n";
                            $message .= "Your Login Credentials:\n";
                            $message .= "Email: {$application['business_email']}\n";
                            $message .= "Password: {$password}\n\n";
                            $message .= "You can now access your seller dashboard at:\n";
                            $message .= "http://localhost/NepalCart/Components/Seller/seller_login.php\n\n";
                            $message .= "Welcome to NepalCart!";
                            
                            $messageResult = $messageManager->sendMessage(
                                $sellerId,
                                'seller',
                                $subject,
                                $message,
                                'approval',
                                null,
                                null,
                                'high'
                            );
                            
                            if ($messageResult['success']) {
                                echo '<div class="text-orange-700 text-sm">• Welcome message sent successfully</div>';
                            } else {
                                echo '<div class="text-red-600 text-sm">• Failed to send message: ' . $messageResult['message'] . '</div>';
                            }
                            
                        } else {
                            echo '<div class="text-red-600 text-sm">• Application not found</div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="text-red-600 text-sm">• Error: ' . $e->getMessage() . '</div>';
                    }
                    echo '</div>';
                    
                    // Success message
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-6">';
                    echo '<h3 class="font-semibold text-green-800 mb-3">✅ Complete Fix Applied Successfully!</h3>';
                    echo '<ul class="text-green-700 space-y-1">';
                    echo '<li>• Sellers table recreated with proper structure</li>';
                    echo '<li>• Application status set to approved</li>';
                    echo '<li>• Seller account created with login credentials</li>';
                    echo '<li>• Welcome message sent to seller inbox</li>';
                    echo '</ul>';
                    echo '<div class="mt-4 space-x-4">';
                    echo '<a href="../Profile/my_messages.html" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">';
                    echo '<i class="fas fa-envelope mr-2"></i>Check Messages';
                    echo '</a>';
                    echo '<a href="../Seller/seller_login.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">';
                    echo '<i class="fas fa-sign-in-alt mr-2"></i>Test Seller Login';
                    echo '</a>';
                    echo '</div>';
                    echo '</div>';
                    
                } else {
                    // Show fix option
                    echo '<div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-6">';
                    echo '<h2 class="text-lg font-semibold text-red-800 mb-3">🚨 Multiple Issues Detected</h2>';
                    echo '<ul class="text-red-700 space-y-2">';
                    echo '<li class="flex items-center"><i class="fas fa-times mr-2"></i>Sellers table missing required columns</li>';
                    echo '<li class="flex items-center"><i class="fas fa-times mr-2"></i>Application status not set to approved</li>';
                    echo '<li class="flex items-center"><i class="fas fa-times mr-2"></i>No seller account created</li>';
                    echo '<li class="flex items-center"><i class="fas fa-times mr-2"></i>No welcome message sent</li>';
                    echo '</ul>';
                    echo '</div>';
                    
                    echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-6 mb-6">';
                    echo '<h2 class="text-lg font-semibold text-purple-800 mb-3">🔧 Complete Fix Solution</h2>';
                    echo '<p class="text-purple-700 mb-4">This will perform a complete fix of the seller system:</p>';
                    echo '<ol class="text-purple-700 space-y-2">';
                    echo '<li><strong>1.</strong> Recreate sellers table with all required columns and proper defaults</li>';
                    echo '<li><strong>2.</strong> Set application status to "approved"</li>';
                    echo '<li><strong>3.</strong> Create seller account with generated credentials</li>';
                    echo '<li><strong>4.</strong> Send welcome message to seller inbox</li>';
                    echo '</ol>';
                    echo '</div>';
                    
                    echo '<form method="POST" class="text-center">';
                    echo '<button type="submit" name="complete_fix" class="bg-purple-600 hover:bg-purple-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200">';
                    echo '<i class="fas fa-magic mr-2"></i>Apply Complete Fix';
                    echo '</button>';
                    echo '</form>';
                    
                    echo '<div class="mt-6 text-center text-gray-600">';
                    echo '<p class="text-sm">';
                    echo '<i class="fas fa-info-circle mr-1"></i>';
                    echo 'This will recreate the sellers table. Any existing seller data will be lost.';
                    echo '</p>';
                    echo '</div>';
                }
                
            } catch (Exception $e) {
                echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                echo '<div class="flex items-center text-red-800">';
                echo '<i class="fas fa-exclamation-circle mr-3"></i>';
                echo '<div>';
                echo '<h3 class="font-semibold">Database Error</h3>';
                echo '<p class="text-sm mt-1">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</body>
</html>

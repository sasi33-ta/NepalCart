<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safe Seller Fix - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-shield-alt mr-3 text-green-600"></i>
                Safe Seller Account Fix
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['safe_fix'])) {
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-green-600 mb-4">Running safe seller account fix...</h2>';
                    
                    // Step 1: Check current table structure
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-blue-800 mb-2">Step 1: Analyzing current structure</h3>';
                    
                    // Check seller_applications columns
                    $stmt = $pdo->prepare("DESCRIBE seller_applications");
                    $stmt->execute();
                    $appColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
                    echo '<div class="text-blue-700 text-sm">• seller_applications columns: ' . implode(', ', $appColumns) . '</div>';
                    
                    // Check sellers table columns
                    $stmt = $pdo->prepare("DESCRIBE sellers");
                    $stmt->execute();
                    $sellerColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
                    echo '<div class="text-blue-700 text-sm">• sellers columns: ' . implode(', ', $sellerColumns) . '</div>';
                    echo '</div>';
                    
                    // Step 2: Add missing columns safely
                    echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-yellow-800 mb-2">Step 2: Adding missing columns</h3>';
                    
                    $requiredColumns = [
                        'password_hash' => 'VARCHAR(255)',
                        'business_category' => 'VARCHAR(100) DEFAULT "General"'
                    ];
                    
                    foreach ($requiredColumns as $column => $definition) {
                        if (!in_array($column, $sellerColumns)) {
                            try {
                                $pdo->exec("ALTER TABLE sellers ADD COLUMN $column $definition");
                                echo '<div class="text-yellow-700 text-sm">• Added column: ' . $column . '</div>';
                            } catch (Exception $e) {
                                echo '<div class="text-red-600 text-sm">• Failed to add ' . $column . ': ' . $e->getMessage() . '</div>';
                            }
                        } else {
                            echo '<div class="text-gray-600 text-sm">• Column exists: ' . $column . '</div>';
                        }
                    }
                    echo '</div>';
                    
                    // Step 3: Create seller account with available data
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-green-800 mb-2">Step 3: Creating seller account</h3>';
                    
                    try {
                        // Get the seller application
                        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                        $stmt->execute();
                        $application = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($application && $application['application_status'] === 'approved') {
                            // Check if seller already exists
                            $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = 1");
                            $stmt->execute();
                            $existingSeller = $stmt->fetch();
                            
                            if (!$existingSeller) {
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
                                
                                // Build insert query based on available columns
                                $insertColumns = ['application_id', 'business_name', 'business_email', 'business_phone'];
                                $insertValues = [$application['id'], $application['business_name'], $application['business_email'], $application['business_phone']];
                                
                                // Add optional columns if they exist in both tables
                                $optionalMappings = [
                                    'business_type' => 'business_type',
                                    'business_category' => 'business_category',
                                    'user_id' => 'user_id'
                                ];
                                
                                foreach ($optionalMappings as $appCol => $sellerCol) {
                                    if (in_array($appCol, $appColumns) && in_array($sellerCol, $sellerColumns)) {
                                        $insertColumns[] = $sellerCol;
                                        $insertValues[] = $application[$appCol] ?? null;
                                    }
                                }
                                
                                // Add password hash
                                if (in_array('password_hash', $sellerColumns)) {
                                    $insertColumns[] = 'password_hash';
                                    $insertValues[] = $hashedPassword;
                                }
                                
                                // Create the insert query
                                $placeholders = str_repeat('?,', count($insertColumns) - 1) . '?';
                                $sql = "INSERT INTO sellers (" . implode(', ', $insertColumns) . ") VALUES ($placeholders)";
                                
                                $stmt = $pdo->prepare($sql);
                                $stmt->execute($insertValues);
                                
                                $sellerId = $pdo->lastInsertId();
                                
                                echo '<div class="text-green-700 text-sm">• Created seller account with ID: ' . $sellerId . '</div>';
                                echo '<div class="text-green-700 text-sm">• Email: ' . $application['business_email'] . '</div>';
                                echo '<div class="text-green-700 text-sm">• Password: ' . $password . '</div>';
                                
                                // Step 4: Send welcome message
                                echo '</div>';
                                echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-4">';
                                echo '<h3 class="font-semibold text-purple-800 mb-2">Step 4: Sending welcome message</h3>';
                                
                                require_once 'MessageManager.php';
                                $messageManager = new MessageManager($pdo, 1);
                                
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
                                    echo '<div class="text-purple-700 text-sm">• Welcome message sent successfully</div>';
                                } else {
                                    echo '<div class="text-red-600 text-sm">• Failed to send message: ' . $messageResult['message'] . '</div>';
                                }
                                
                            } else {
                                echo '<div class="text-yellow-700 text-sm">• Seller account already exists with ID: ' . $existingSeller['id'] . '</div>';
                            }
                        } else {
                            echo '<div class="text-red-600 text-sm">• Application not found or not approved</div>';
                        }
                    } catch (Exception $e) {
                        echo '<div class="text-red-600 text-sm">• Error: ' . $e->getMessage() . '</div>';
                    }
                    echo '</div>';
                    
                    // Success message
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-6">';
                    echo '<h3 class="font-semibold text-green-800 mb-3">✅ Safe Fix Completed!</h3>';
                    echo '<div class="mt-4 space-x-4">';
                    echo '<a href="../Profile/my_messages.html" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">';
                    echo '<i class="fas fa-envelope mr-2"></i>Check Messages';
                    echo '</a>';
                    echo '<a href="../Seller/seller_login.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">';
                    echo '<i class="fas fa-sign-in-alt mr-2"></i>Test Seller Login';
                    echo '</a>';
                    echo '<a href="debug_seller_approval.php" class="bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">';
                    echo '<i class="fas fa-bug mr-2"></i>Debug Status';
                    echo '</a>';
                    echo '</div>';
                    echo '</div>';
                    
                } else {
                    // Show current status and fix option
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">';
                    echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">🔍 Current Status Check</h2>';
                    
                    // Check application status
                    $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                    $stmt->execute();
                    $application = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($application) {
                        echo '<p class="text-blue-700">Application Status: <strong>' . $application['application_status'] . '</strong></p>';
                    }
                    
                    // Check seller account
                    $stmt = $pdo->prepare("SELECT * FROM sellers WHERE application_id = 1");
                    $stmt->execute();
                    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($seller) {
                        echo '<p class="text-blue-700">Seller Account: <strong>Exists (ID: ' . $seller['id'] . ')</strong></p>';
                    } else {
                        echo '<p class="text-blue-700">Seller Account: <strong>Not Created</strong></p>';
                    }
                    echo '</div>';
                    
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-6 mb-6">';
                    echo '<h2 class="text-lg font-semibold text-green-800 mb-3">🛡️ Safe Fix Approach</h2>';
                    echo '<p class="text-green-700 mb-4">This safe fix will:</p>';
                    echo '<ul class="text-green-700 space-y-2">';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Work with existing table structure</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Add only missing required columns</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Create seller account with available data</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Send welcome message</li>';
                    echo '</ul>';
                    echo '</div>';
                    
                    echo '<form method="POST" class="text-center">';
                    echo '<button type="submit" name="safe_fix" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200">';
                    echo '<i class="fas fa-shield-alt mr-2"></i>Apply Safe Fix';
                    echo '</button>';
                    echo '</form>';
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

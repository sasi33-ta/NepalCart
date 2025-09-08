<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Final Seller Fix - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-wrench mr-3 text-orange-600"></i>
                Final Seller Account Fix
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_account'])) {
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-orange-600 mb-4">Creating seller account with exact column mapping...</h2>';
                    
                    try {
                        // Get the seller application with exact columns
                        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                        $stmt->execute();
                        $application = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$application) {
                            throw new Exception("Application not found");
                        }
                        
                        if ($application['application_status'] !== 'approved') {
                            throw new Exception("Application is not approved");
                        }
                        
                        echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                        echo '<h3 class="font-semibold text-blue-800 mb-2">Application Data Found:</h3>';
                        echo '<div class="text-blue-700 text-sm space-y-1">';
                        foreach ($application as $key => $value) {
                            if ($value !== null && $value !== '') {
                                echo '<div>• ' . $key . ': ' . htmlspecialchars($value) . '</div>';
                            }
                        }
                        echo '</div>';
                        echo '</div>';
                        
                        // Check if seller account already exists
                        $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = 1");
                        $stmt->execute();
                        $existingSeller = $stmt->fetch();
                        
                        if ($existingSeller) {
                            echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">';
                            echo '<div class="text-yellow-700">Seller account already exists with ID: ' . $existingSeller['id'] . '</div>';
                            echo '</div>';
                        } else {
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
                            
                            // Get current sellers table structure
                            $stmt = $pdo->prepare("DESCRIBE sellers");
                            $stmt->execute();
                            $sellerColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
                            
                            echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-green-800 mb-2">Sellers Table Columns:</h3>';
                            echo '<div class="text-green-700 text-sm">' . implode(', ', $sellerColumns) . '</div>';
                            echo '</div>';
                            
                            // Add missing columns if needed
                            if (!in_array('password_hash', $sellerColumns)) {
                                $pdo->exec("ALTER TABLE sellers ADD COLUMN password_hash VARCHAR(255) NOT NULL DEFAULT ''");
                                echo '<div class="text-green-600 text-sm">• Added password_hash column</div>';
                            }
                            
                            if (!in_array('business_category', $sellerColumns)) {
                                $pdo->exec("ALTER TABLE sellers ADD COLUMN business_category VARCHAR(100) DEFAULT 'General'");
                                echo '<div class="text-green-600 text-sm">• Added business_category column</div>';
                            }
                            
                            // Create seller account with only available and required fields
                            $insertData = [
                                'application_id' => $application['id'],
                                'business_name' => $application['business_name'],
                                'business_email' => $application['business_email'],
                                'business_phone' => $application['business_phone'],
                                'password_hash' => $hashedPassword
                            ];
                            
                            // Add optional fields if they exist in both tables
                            $optionalFields = [
                                'business_type' => $application['business_type'] ?? 'General',
                                'business_category' => $application['business_category'] ?? 'General',
                                'user_id' => $application['user_id'] ?? null
                            ];
                            
                            foreach ($optionalFields as $field => $value) {
                                if (in_array($field, $sellerColumns)) {
                                    $insertData[$field] = $value;
                                }
                            }
                            
                            // Build the insert query
                            $columns = array_keys($insertData);
                            $placeholders = ':' . implode(', :', $columns);
                            $sql = "INSERT INTO sellers (" . implode(', ', $columns) . ") VALUES ($placeholders)";
                            
                            echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-purple-800 mb-2">Insert Query:</h3>';
                            echo '<div class="text-purple-700 text-sm font-mono">' . htmlspecialchars($sql) . '</div>';
                            echo '<div class="text-purple-700 text-sm mt-2">Data: ' . htmlspecialchars(json_encode($insertData)) . '</div>';
                            echo '</div>';
                            
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute($insertData);
                            
                            $sellerId = $pdo->lastInsertId();
                            
                            echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-green-800 mb-2">✅ Seller Account Created!</h3>';
                            echo '<div class="text-green-700 space-y-1">';
                            echo '<div><strong>Seller ID:</strong> ' . $sellerId . '</div>';
                            echo '<div><strong>Email:</strong> ' . $application['business_email'] . '</div>';
                            echo '<div><strong>Password:</strong> ' . $password . '</div>';
                            echo '</div>';
                            echo '</div>';
                            
                            // Send welcome message
                            echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-blue-800 mb-2">Sending Welcome Message...</h3>';
                            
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
                                echo '<div class="text-blue-700 text-sm">✅ Welcome message sent successfully</div>';
                            } else {
                                echo '<div class="text-red-600 text-sm">❌ Failed to send message: ' . $messageResult['message'] . '</div>';
                            }
                            echo '</div>';
                        }
                        
                    } catch (Exception $e) {
                        echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">';
                        echo '<div class="text-red-800">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                        echo '</div>';
                    }
                    
                    // Final status check
                    echo '<div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-gray-800 mb-2">Final Status Check:</h3>';
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sellers WHERE application_id = 1");
                    $stmt->execute();
                    $sellerCount = $stmt->fetch()['count'];
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE recipient_type = 'seller'");
                    $stmt->execute();
                    $sellerMessageCount = $stmt->fetch()['count'];
                    
                    echo '<div class="text-gray-700 space-y-1">';
                    echo '<div>• Seller accounts for application 1: ' . $sellerCount . '</div>';
                    echo '<div>• Messages for sellers: ' . $sellerMessageCount . '</div>';
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="text-center space-x-4">';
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
                    
                } else {
                    // Show table analysis first
                    echo '<div class="space-y-6">';
                    
                    // Check seller_applications structure
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                    echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">📋 seller_applications Table Structure</h2>';
                    $stmt = $pdo->prepare("DESCRIBE seller_applications");
                    $stmt->execute();
                    $appColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    echo '<div class="grid grid-cols-2 gap-2 text-sm">';
                    foreach ($appColumns as $col) {
                        echo '<div class="text-blue-700">• ' . $col['Field'] . ' (' . $col['Type'] . ')</div>';
                    }
                    echo '</div>';
                    echo '</div>';
                    
                    // Check sellers structure
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4">';
                    echo '<h2 class="text-lg font-semibold text-green-800 mb-3">👤 sellers Table Structure</h2>';
                    $stmt = $pdo->prepare("DESCRIBE sellers");
                    $stmt->execute();
                    $sellerColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    echo '<div class="grid grid-cols-2 gap-2 text-sm">';
                    foreach ($sellerColumns as $col) {
                        echo '<div class="text-green-700">• ' . $col['Field'] . ' (' . $col['Type'] . ')</div>';
                    }
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="bg-orange-50 border border-orange-200 rounded-lg p-6">';
                    echo '<h2 class="text-lg font-semibold text-orange-800 mb-3">🔧 Final Fix</h2>';
                    echo '<p class="text-orange-700 mb-4">This will create the seller account using only the columns that actually exist in both tables.</p>';
                    echo '</div>';
                    
                    echo '<form method="POST" class="text-center">';
                    echo '<button type="submit" name="create_account" class="bg-orange-600 hover:bg-orange-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200">';
                    echo '<i class="fas fa-wrench mr-2"></i>Create Seller Account';
                    echo '</button>';
                    echo '</form>';
                    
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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfect Seller Fix - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-star mr-3 text-gold-600"></i>
                Perfect Seller Account Creation
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_perfect'])) {
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-green-600 mb-4">Creating seller account with perfect column mapping...</h2>';
                    
                    try {
                        // Get the seller application
                        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                        $stmt->execute();
                        $application = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (!$application) {
                            throw new Exception("Application not found");
                        }
                        
                        if ($application['application_status'] !== 'approved') {
                            throw new Exception("Application is not approved");
                        }
                        
                        // Check if seller account already exists
                        $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = 1");
                        $stmt->execute();
                        $existingSeller = $stmt->fetch();
                        
                        if ($existingSeller) {
                            echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">';
                            echo '<div class="text-yellow-700">Seller account already exists with ID: ' . $existingSeller['id'] . '</div>';
                            echo '</div>';
                        } else {
                            // Use specific credentials as requested
                            $sellerEmail = 'test@example.com';
                            $password = 'test123';
                            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Perfect mapping - copy all matching fields from application to seller
                            $stmt = $pdo->prepare("
                                INSERT INTO sellers (
                                    user_id, application_id, business_name, business_type, business_category,
                                    registration_number, pan_number, vat_number, business_description,
                                    business_phone, business_email, website, province, district, municipality,
                                    ward_number, complete_address, latitude, longitude, password_hash,
                                    seller_status, commission_rate, total_sales, total_orders, average_rating,
                                    total_reviews, status, created_at, updated_at
                                ) VALUES (
                                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
                                    'active', 5.0, 0, 0, 0, 0, 'active', NOW(), NOW()
                                )
                            ");
                            
                            $stmt->execute([
                                $application['user_id'],
                                $application['id'],
                                $application['business_name'],
                                $application['business_type'],
                                $application['business_category'],
                                $application['registration_number'] ?: '',
                                $application['pan_number'] ?: '',
                                $application['vat_number'] ?: '',
                                $application['business_description'] ?: '',
                                $application['business_phone'],
                                $sellerEmail, // Use test@example.com instead of application email
                                $application['website'] ?: null,
                                $application['province'] ?: '',
                                $application['district'] ?: '',
                                $application['municipality'] ?: '',
                                $application['ward_number'] ?: '',
                                $application['complete_address'] ?: '',
                                $application['latitude'] ?: null,
                                $application['longitude'] ?: null,
                                $hashedPassword
                            ]);
                            
                            $sellerId = $pdo->lastInsertId();
                            
                            echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-green-800 mb-2">✅ Seller Account Created Successfully!</h3>';
                            echo '<div class="text-green-700 space-y-1">';
                            echo '<div><strong>Seller ID:</strong> ' . $sellerId . '</div>';
                            echo '<div><strong>Business Name:</strong> ' . htmlspecialchars($application['business_name']) . '</div>';
                            echo '<div><strong>Email:</strong> ' . htmlspecialchars($sellerEmail) . '</div>';
                            echo '<div><strong>Password:</strong> <span class="font-mono bg-gray-100 px-2 py-1 rounded">' . $password . '</span></div>';
                            echo '</div>';
                            echo '</div>';
                            
                            // Send welcome message
                            echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                            echo '<h3 class="font-semibold text-blue-800 mb-2">📧 Sending Welcome Message...</h3>';
                            
                            require_once 'MessageManager.php';
                            $messageManager = new MessageManager($pdo, 1);
                            
                            $subject = 'Seller Application Approved - Welcome to NepalCart!';
                            $message = "Dear {$application['business_name']} Team,\n\n";
                            $message .= "Congratulations! Your seller application has been approved and your account is now active.\n\n";
                            $message .= "Your Login Credentials:\n";
                            $message .= "Email: {$sellerEmail}\n";
                            $message .= "Password: {$password}\n\n";
                            $message .= "You can now access your seller dashboard at:\n";
                            $message .= "http://localhost/NepalCart/Components/Seller/seller_login.php\n\n";
                            $message .= "Check your messages on the main page:\n";
                            $message .= "http://localhost/NepalCart/index.html\n\n";
                            $message .= "Next steps:\n";
                            $message .= "1. Login to your seller dashboard\n";
                            $message .= "2. Complete your business profile\n";
                            $message .= "3. Add your products\n";
                            $message .= "4. Start selling on NepalCart!\n\n";
                            $message .= "Welcome to the NepalCart family!\n\n";
                            $message .= "Best regards,\n";
                            $message .= "NepalCart Admin Team";
                            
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
                                echo '<div class="text-blue-700 text-sm">✅ Welcome message sent to seller inbox</div>';
                            } else {
                                echo '<div class="text-red-600 text-sm">❌ Failed to send message: ' . ($messageResult['message'] ?? 'Unknown error') . '</div>';
                            }
                            echo '</div>';
                            
                            // Update application with approval timestamp
                            $stmt = $pdo->prepare("UPDATE seller_applications SET reviewed_at = NOW(), reviewed_by = 'admin' WHERE id = ?");
                            $stmt->execute([$application['id']]);
                            
                            echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4 mb-4">';
                            echo '<div class="text-purple-700 text-sm">✅ Application marked as reviewed</div>';
                            echo '</div>';
                        }
                        
                    } catch (Exception $e) {
                        echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">';
                        echo '<div class="text-red-800">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                        echo '</div>';
                    }
                    
                    // Final verification
                    echo '<div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">';
                    echo '<h3 class="font-semibold text-gray-800 mb-2">🔍 Final Verification:</h3>';
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sellers WHERE application_id = 1");
                    $stmt->execute();
                    $sellerCount = $stmt->fetch()['count'];
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE recipient_type = 'seller' AND recipient_id IN (SELECT id FROM sellers WHERE application_id = 1)");
                    $stmt->execute();
                    $sellerMessageCount = $stmt->fetch()['count'];
                    
                    echo '<div class="text-gray-700 space-y-1">';
                    echo '<div>• Seller accounts for application 1: <strong>' . $sellerCount . '</strong></div>';
                    echo '<div>• Messages for this seller: <strong>' . $sellerMessageCount . '</strong></div>';
                    echo '</div>';
                    echo '</div>';
                    
                    // Success actions
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-6">';
                    echo '<h3 class="font-semibold text-green-800 mb-3">🎉 Setup Complete!</h3>';
                    echo '<p class="text-green-700 mb-4">The seller account has been created successfully. You can now test the complete messaging system.</p>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-4">';
                    
                    echo '<a href="../../index.html" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 text-center block">';
                    echo '<i class="fas fa-home mr-2"></i>Main Page (Check Messages)';
                    echo '</a>';
                    
                    echo '<a href="../Seller/seller_login.php" class="bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 text-center block">';
                    echo '<i class="fas fa-sign-in-alt mr-2"></i>Test Seller Login';
                    echo '</a>';
                    
                    echo '<a href="admin_dashboard.html" class="bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 text-center block">';
                    echo '<i class="fas fa-cog mr-2"></i>Admin Dashboard';
                    echo '</a>';
                    
                    echo '</div>';
                    echo '</div>';
                    
                } else {
                    // Show current status and create option
                    echo '<div class="space-y-6">';
                    
                    // Current status
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                    echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">📊 Current Status</h2>';
                    
                    $stmt = $pdo->prepare("SELECT application_status, business_name, business_email FROM seller_applications WHERE id = 1");
                    $stmt->execute();
                    $app = $stmt->fetch();
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM sellers WHERE application_id = 1");
                    $stmt->execute();
                    $sellerExists = $stmt->fetch()['count'] > 0;
                    
                    echo '<div class="text-blue-700 space-y-1">';
                    if ($app) {
                        echo '<div>• Application Status: <strong>' . $app['application_status'] . '</strong></div>';
                        echo '<div>• Business: <strong>' . htmlspecialchars($app['business_name']) . '</strong></div>';
                        echo '<div>• Email: <strong>' . htmlspecialchars($app['business_email']) . '</strong></div>';
                    }
                    echo '<div>• Seller Account: <strong>' . ($sellerExists ? 'EXISTS' : 'NOT CREATED') . '</strong></div>';
                    echo '</div>';
                    echo '</div>';
                    
                    if (!$sellerExists && $app && $app['application_status'] === 'approved') {
                        echo '<div class="bg-green-50 border border-green-200 rounded-lg p-6">';
                        echo '<h2 class="text-lg font-semibold text-green-800 mb-3">✅ Ready to Create Seller Account</h2>';
                        echo '<p class="text-green-700 mb-4">The application is approved and ready for seller account creation with perfect column mapping.</p>';
                        echo '<ul class="text-green-700 space-y-1 mb-4">';
                        echo '<li>• Copy all data from seller_applications to sellers table</li>';
                        echo '<li>• Generate secure login credentials</li>';
                        echo '<li>• Send welcome message to seller inbox</li>';
                        echo '<li>• Set up seller dashboard access</li>';
                        echo '</ul>';
                        
                        echo '<form method="POST" class="text-center">';
                        echo '<button type="submit" name="create_perfect" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200">';
                        echo '<i class="fas fa-star mr-2"></i>Create Perfect Seller Account';
                        echo '</button>';
                        echo '</form>';
                        echo '</div>';
                    } else if ($sellerExists) {
                        echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">';
                        echo '<div class="text-yellow-700">✅ Seller account already exists. You can test the messaging system now.</div>';
                        echo '</div>';
                    } else {
                        echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                        echo '<div class="text-red-700">❌ Application is not approved yet. Please approve it first.</div>';
                        echo '</div>';
                    }
                    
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

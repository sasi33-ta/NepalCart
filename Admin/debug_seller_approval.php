<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Seller Approval - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-6xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-bug mr-3 text-red-600"></i>
                Debug Seller Approval Issue
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                echo '<div class="space-y-6">';
                
                // Check seller applications
                echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">📋 Seller Applications</h2>';
                $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                $stmt->execute();
                $application = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($application) {
                    echo '<div class="text-sm text-blue-700">';
                    echo '<p><strong>ID:</strong> ' . $application['id'] . '</p>';
                    echo '<p><strong>Business Name:</strong> ' . htmlspecialchars($application['business_name']) . '</p>';
                    echo '<p><strong>Email:</strong> ' . htmlspecialchars($application['business_email']) . '</p>';
                    echo '<p><strong>Status:</strong> <span class="font-semibold">' . $application['application_status'] . '</span></p>';
                    echo '<p><strong>User ID:</strong> ' . ($application['user_id'] ?? 'NULL') . '</p>';
                    echo '</div>';
                } else {
                    echo '<p class="text-red-600">❌ No seller application found with ID 1</p>';
                }
                echo '</div>';
                
                // Check seller accounts
                echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-green-800 mb-3">👤 Seller Accounts</h2>';
                $stmt = $pdo->prepare("SELECT * FROM sellers WHERE application_id = 1");
                $stmt->execute();
                $seller = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($seller) {
                    echo '<div class="text-sm text-green-700">';
                    echo '<p><strong>Seller ID:</strong> ' . $seller['id'] . '</p>';
                    echo '<p><strong>Application ID:</strong> ' . $seller['application_id'] . '</p>';
                    echo '<p><strong>Business Email:</strong> ' . htmlspecialchars($seller['business_email']) . '</p>';
                    echo '<p><strong>Status:</strong> <span class="font-semibold">' . $seller['status'] . '</span></p>';
                    echo '<p><strong>Created:</strong> ' . $seller['created_at'] . '</p>';
                    echo '</div>';
                } else {
                    echo '<p class="text-red-600">❌ No seller account found for application ID 1</p>';
                    echo '<p class="text-yellow-600 text-sm mt-2">💡 This means the seller account creation failed during approval</p>';
                }
                echo '</div>';
                
                // Check messages for user
                echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-purple-800 mb-3">📧 Messages (User)</h2>';
                $stmt = $pdo->prepare("SELECT * FROM messages WHERE recipient_type = 'user' AND recipient_id = 1 ORDER BY created_at DESC LIMIT 5");
                $stmt->execute();
                $userMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if ($userMessages) {
                    echo '<div class="space-y-2">';
                    foreach ($userMessages as $msg) {
                        echo '<div class="bg-white p-3 rounded border">';
                        echo '<p class="text-sm"><strong>Subject:</strong> ' . htmlspecialchars($msg['subject']) . '</p>';
                        echo '<p class="text-xs text-gray-600">Created: ' . $msg['created_at'] . ' | Read: ' . ($msg['is_read'] ? 'Yes' : 'No') . '</p>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<p class="text-red-600">❌ No messages found for user ID 1</p>';
                }
                echo '</div>';
                
                // Check messages for seller
                if ($seller) {
                    echo '<div class="bg-orange-50 border border-orange-200 rounded-lg p-4">';
                    echo '<h2 class="text-lg font-semibold text-orange-800 mb-3">📧 Messages (Seller)</h2>';
                    $stmt = $pdo->prepare("SELECT * FROM messages WHERE recipient_type = 'seller' AND recipient_id = ? ORDER BY created_at DESC LIMIT 5");
                    $stmt->execute([$seller['id']]);
                    $sellerMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if ($sellerMessages) {
                        echo '<div class="space-y-2">';
                        foreach ($sellerMessages as $msg) {
                            echo '<div class="bg-white p-3 rounded border">';
                            echo '<p class="text-sm"><strong>Subject:</strong> ' . htmlspecialchars($msg['subject']) . '</p>';
                            echo '<p class="text-xs text-gray-600">Created: ' . $msg['created_at'] . ' | Read: ' . ($msg['is_read'] ? 'Yes' : 'No') . '</p>';
                            echo '</div>';
                        }
                        echo '</div>';
                    } else {
                        echo '<p class="text-red-600">❌ No messages found for seller ID ' . $seller['id'] . '</p>';
                    }
                    echo '</div>';
                }
                
                // Check if tables exist
                echo '<div class="bg-gray-50 border border-gray-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-gray-800 mb-3">🗄️ Database Tables</h2>';
                
                $tables = ['seller_applications', 'sellers', 'messages', 'message_templates'];
                foreach ($tables as $table) {
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table");
                        $stmt->execute();
                        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                        echo '<p class="text-sm text-green-600">✅ ' . $table . ': ' . $count . ' records</p>';
                    } catch (Exception $e) {
                        echo '<p class="text-sm text-red-600">❌ ' . $table . ': Table missing or error</p>';
                    }
                }
                echo '</div>';
                
                echo '</div>';
                
                // Provide fix suggestions
                echo '<div class="mt-8 bg-yellow-50 border border-yellow-200 rounded-lg p-6">';
                echo '<h2 class="text-lg font-semibold text-yellow-800 mb-3">🔧 Diagnosis & Fix</h2>';
                
                if (!$seller) {
                    echo '<div class="text-yellow-700 space-y-2">';
                    echo '<p><strong>Problem:</strong> Seller account was not created during approval process.</p>';
                    echo '<p><strong>Solution:</strong> The createSellerAccount() function in update_seller_status.php is not working properly.</p>';
                    echo '<div class="mt-4">';
                    echo '<button onclick="createSellerAccount()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">🔧 Create Seller Account Now</button>';
                    echo '</div>';
                    echo '</div>';
                } else {
                    echo '<div class="text-green-700">';
                    echo '<p>✅ Seller account exists. The messaging system should work now.</p>';
                    echo '<div class="mt-4">';
                    echo '<button onclick="sendTestMessage()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">📧 Send Test Message</button>';
                    echo '</div>';
                    echo '</div>';
                }
                echo '</div>';
                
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
    
    <script>
        async function createSellerAccount() {
            try {
                const response = await fetch('create_missing_seller_account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ application_id: 1 })
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('✅ Seller account created successfully!');
                    location.reload();
                } else {
                    alert('❌ Failed to create seller account: ' + data.message);
                }
            } catch (error) {
                alert('❌ Error: ' + error.message);
            }
        }
        
        async function sendTestMessage() {
            try {
                const response = await fetch('message_api.php?action=send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        recipient_id: 1, // seller ID
                        recipient_type: 'seller',
                        subject: '🧪 Test Message',
                        message: 'This is a test message to verify the messaging system is working.',
                        message_type: 'notification'
                    })
                });
                
                const data = await response.json();
                if (data.success) {
                    alert('✅ Test message sent successfully!');
                    location.reload();
                } else {
                    alert('❌ Failed to send message: ' + data.message);
                }
            } catch (error) {
                alert('❌ Error: ' + error.message);
            }
        }
    </script>
</body>
</html>

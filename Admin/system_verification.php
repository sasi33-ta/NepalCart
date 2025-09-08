<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Verification - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-6xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-check-circle mr-3 text-green-600"></i>
                System Verification & Status
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                echo '<div class="space-y-6">';
                
                // 1. Check Database Tables
                echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">🗄️ Database Tables Status</h2>';
                
                $requiredTables = [
                    'seller_applications' => 'Seller applications storage',
                    'sellers' => 'Approved seller accounts',
                    'messages' => 'Messaging system',
                    'message_templates' => 'Message templates for automation'
                ];
                
                foreach ($requiredTables as $table => $description) {
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table");
                        $stmt->execute();
                        $count = $stmt->fetch()['count'];
                        echo '<div class="flex items-center text-green-600 mb-1">';
                        echo '<i class="fas fa-check mr-2"></i>';
                        echo "<span><strong>$table:</strong> $count records - $description</span>";
                        echo '</div>';
                    } catch (Exception $e) {
                        echo '<div class="flex items-center text-red-600 mb-1">';
                        echo '<i class="fas fa-times mr-2"></i>';
                        echo "<span><strong>$table:</strong> Missing or error - $description</span>";
                        echo '</div>';
                    }
                }
                echo '</div>';
                
                // 2. Check Required Files
                echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-green-800 mb-3">📁 Required Files Status</h2>';
                
                $requiredFiles = [
                    'improved_seller_status_update.php' => 'Enhanced seller approval system',
                    'check_seller_application.php' => 'Seller status checker',
                    'setup_message_templates.php' => 'Message templates setup',
                    '../Messages/my_messages.php' => 'Unified messages endpoint',
                    '../Profile/my_messages.html' => 'Messages display page',
                    '../Seller/seller_session_check.php' => 'Seller session validation',
                    'create_missing_seller_account.php' => 'Seller account creation'
                ];
                
                foreach ($requiredFiles as $file => $description) {
                    if (file_exists($file)) {
                        echo '<div class="flex items-center text-green-600 mb-1">';
                        echo '<i class="fas fa-check mr-2"></i>';
                        echo "<span><strong>$file:</strong> Exists - $description</span>";
                        echo '</div>';
                    } else {
                        echo '<div class="flex items-center text-red-600 mb-1">';
                        echo '<i class="fas fa-times mr-2"></i>';
                        echo "<span><strong>$file:</strong> Missing - $description</span>";
                        echo '</div>';
                    }
                }
                echo '</div>';
                
                // 3. Check Current Application Status
                echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-yellow-800 mb-3">📋 Current Application Status</h2>';
                
                $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = 1");
                $stmt->execute();
                $application = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($application) {
                    echo '<div class="grid grid-cols-2 gap-4 text-sm">';
                    echo '<div><strong>Business Name:</strong> ' . htmlspecialchars($application['business_name']) . '</div>';
                    echo '<div><strong>Email:</strong> ' . htmlspecialchars($application['business_email']) . '</div>';
                    echo '<div><strong>Status:</strong> <span class="font-semibold">' . $application['application_status'] . '</span></div>';
                    echo '<div><strong>User ID:</strong> ' . ($application['user_id'] ?? 'NULL') . '</div>';
                    echo '</div>';
                } else {
                    echo '<div class="text-red-600">No test application found (ID: 1)</div>';
                }
                echo '</div>';
                
                // 4. Check Seller Account Status
                echo '<div class="bg-purple-50 border border-purple-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-purple-800 mb-3">👤 Seller Account Status</h2>';
                
                $stmt = $pdo->prepare("SELECT * FROM sellers WHERE application_id = 1");
                $stmt->execute();
                $seller = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($seller) {
                    echo '<div class="grid grid-cols-2 gap-4 text-sm">';
                    echo '<div><strong>Seller ID:</strong> ' . $seller['id'] . '</div>';
                    echo '<div><strong>Business Email:</strong> ' . htmlspecialchars($seller['business_email']) . '</div>';
                    echo '<div><strong>Status:</strong> <span class="font-semibold">' . $seller['status'] . '</span></div>';
                    echo '<div><strong>Created:</strong> ' . $seller['created_at'] . '</div>';
                    echo '</div>';
                } else {
                    echo '<div class="text-red-600">No seller account found for application ID 1</div>';
                }
                echo '</div>';
                
                // 5. Check Messages
                echo '<div class="bg-orange-50 border border-orange-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-orange-800 mb-3">📧 Messages Status</h2>';
                
                $stmt = $pdo->prepare("SELECT recipient_type, COUNT(*) as count, SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread FROM messages GROUP BY recipient_type");
                $stmt->execute();
                $messageStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if ($messageStats) {
                    foreach ($messageStats as $stat) {
                        echo '<div class="text-orange-700">';
                        echo '<strong>' . ucfirst($stat['recipient_type']) . ' Messages:</strong> ';
                        echo $stat['count'] . ' total, ' . $stat['unread'] . ' unread';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="text-orange-600">No messages found</div>';
                }
                echo '</div>';
                
                // 6. Check Message Templates
                echo '<div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-indigo-800 mb-3">📝 Message Templates Status</h2>';
                
                $stmt = $pdo->prepare("SELECT name, message_type, is_active FROM message_templates ORDER BY id");
                $stmt->execute();
                $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if ($templates) {
                    foreach ($templates as $template) {
                        $statusColor = $template['is_active'] ? 'text-green-600' : 'text-red-600';
                        $statusText = $template['is_active'] ? 'Active' : 'Inactive';
                        echo '<div class="' . $statusColor . '">';
                        echo '<strong>' . htmlspecialchars($template['name']) . '</strong> ';
                        echo '(' . $template['message_type'] . ') - ' . $statusText;
                        echo '</div>';
                    }
                } else {
                    echo '<div class="text-red-600">No message templates found</div>';
                    echo '<div class="mt-2">';
                    echo '<a href="setup_message_templates.php" class="bg-indigo-600 text-white px-4 py-2 rounded hover:bg-indigo-700">';
                    echo '<i class="fas fa-plus mr-2"></i>Setup Templates';
                    echo '</a>';
                    echo '</div>';
                }
                echo '</div>';
                
                echo '</div>';
                
                // Action Buttons
                echo '<div class="mt-8 bg-gray-50 border border-gray-200 rounded-lg p-6">';
                echo '<h2 class="text-lg font-semibold text-gray-800 mb-4">🚀 Quick Actions</h2>';
                echo '<div class="grid grid-cols-2 md:grid-cols-4 gap-4">';
                
                echo '<a href="setup_message_templates.php" class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 text-center block">';
                echo '<i class="fas fa-envelope mr-2"></i>Setup Templates';
                echo '</a>';
                
                echo '<a href="perfect_seller_fix.php" class="bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 text-center block">';
                echo '<i class="fas fa-user-plus mr-2"></i>Create Seller';
                echo '</a>';
                
                echo '<a href="admin_dashboard.html" class="bg-purple-600 text-white px-4 py-3 rounded-lg hover:bg-purple-700 text-center block">';
                echo '<i class="fas fa-cog mr-2"></i>Admin Dashboard';
                echo '</a>';
                
                echo '<a href="test_complete_system.php" class="bg-orange-600 text-white px-4 py-3 rounded-lg hover:bg-orange-700 text-center block">';
                echo '<i class="fas fa-test-tube mr-2"></i>Test System';
                echo '</a>';
                
                echo '</div>';
                echo '</div>';
                
            } catch (Exception $e) {
                echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                echo '<div class="flex items-center text-red-800">';
                echo '<i class="fas fa-exclamation-circle mr-3"></i>';
                echo '<div>';
                echo '<h3 class="font-semibold">System Error</h3>';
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

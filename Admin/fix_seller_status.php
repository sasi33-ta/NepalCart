<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Seller Status - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-tools mr-3 text-blue-600"></i>
                Fix Seller Application Status
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_status'])) {
                    $applicationId = $_POST['application_id'];
                    $newStatus = $_POST['new_status'];
                    
                    // Update the application status
                    $stmt = $pdo->prepare("UPDATE seller_applications SET application_status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $applicationId]);
                    
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">';
                    echo '<div class="flex items-center text-green-800">';
                    echo '<i class="fas fa-check-circle mr-3"></i>';
                    echo '<div>';
                    echo '<h3 class="font-semibold">Status Updated Successfully!</h3>';
                    echo '<p class="text-sm mt-1">Application ID ' . $applicationId . ' status changed to: ' . $newStatus . '</p>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
                
                // Show current seller applications
                echo '<div class="space-y-6">';
                
                echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">Current Seller Applications</h2>';
                
                $stmt = $pdo->prepare("SELECT * FROM seller_applications ORDER BY id");
                $stmt->execute();
                $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if ($applications) {
                    echo '<div class="space-y-3">';
                    foreach ($applications as $app) {
                        $statusColor = '';
                        switch ($app['application_status']) {
                            case 'approved': $statusColor = 'bg-green-100 text-green-800'; break;
                            case 'rejected': $statusColor = 'bg-red-100 text-red-800'; break;
                            case 'pending': $statusColor = 'bg-yellow-100 text-yellow-800'; break;
                            default: $statusColor = 'bg-gray-100 text-gray-800';
                        }
                        
                        echo '<div class="bg-white p-4 rounded border">';
                        echo '<div class="flex items-center justify-between">';
                        echo '<div>';
                        echo '<h4 class="font-medium text-gray-800">ID: ' . $app['id'] . ' - ' . htmlspecialchars($app['business_name']) . '</h4>';
                        echo '<p class="text-sm text-gray-600">Email: ' . htmlspecialchars($app['business_email']) . '</p>';
                        echo '<p class="text-sm text-gray-600">Created: ' . $app['created_at'] . '</p>';
                        echo '</div>';
                        echo '<div class="text-right">';
                        echo '<span class="px-3 py-1 rounded text-sm font-medium ' . $statusColor . '">' . $app['application_status'] . '</span>';
                        
                        // Show fix buttons if not approved
                        if ($app['application_status'] !== 'approved') {
                            echo '<form method="POST" class="mt-2">';
                            echo '<input type="hidden" name="application_id" value="' . $app['id'] . '">';
                            echo '<input type="hidden" name="new_status" value="approved">';
                            echo '<button type="submit" name="fix_status" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">';
                            echo '<i class="fas fa-check mr-1"></i>Set to Approved';
                            echo '</button>';
                            echo '</form>';
                        }
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<p class="text-gray-600">No seller applications found.</p>';
                }
                echo '</div>';
                
                // Show seller accounts
                echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4">';
                echo '<h2 class="text-lg font-semibold text-green-800 mb-3">Existing Seller Accounts</h2>';
                
                $stmt = $pdo->prepare("SELECT * FROM sellers ORDER BY id");
                $stmt->execute();
                $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if ($sellers) {
                    echo '<div class="space-y-2">';
                    foreach ($sellers as $seller) {
                        echo '<div class="bg-white p-3 rounded border">';
                        echo '<div class="flex items-center justify-between">';
                        echo '<div>';
                        echo '<h4 class="font-medium text-gray-800">Seller ID: ' . $seller['id'] . ' - ' . htmlspecialchars($seller['business_name']) . '</h4>';
                        echo '<p class="text-sm text-gray-600">Application ID: ' . $seller['application_id'] . ' | Email: ' . htmlspecialchars($seller['business_email']) . '</p>';
                        echo '</div>';
                        echo '<span class="px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800">' . $seller['status'] . '</span>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<p class="text-gray-600">No seller accounts found.</p>';
                }
                echo '</div>';
                
                echo '</div>';
                
                // Instructions
                echo '<div class="mt-8 bg-yellow-50 border border-yellow-200 rounded-lg p-6">';
                echo '<h2 class="text-lg font-semibold text-yellow-800 mb-3">Instructions</h2>';
                echo '<div class="text-yellow-700 space-y-2">';
                echo '<p><strong>Problem:</strong> The seller application status is not "approved" so the seller account creation fails.</p>';
                echo '<p><strong>Solution:</strong> Click "Set to Approved" for the application you want to approve, then try creating the seller account again.</p>';
                echo '<div class="mt-4 space-x-4">';
                echo '<a href="debug_seller_approval.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">';
                echo '<i class="fas fa-bug mr-2"></i>Debug Seller Approval';
                echo '</a>';
                echo '<a href="admin_dashboard.html" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">';
                echo '<i class="fas fa-arrow-left mr-2"></i>Back to Admin Dashboard';
                echo '</a>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                
            } catch (Exception $e) {
                echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                echo '<div class="flex items-center text-red-800">';
                echo '<i class="fas fa-exclamation-circle mr-3"></i>';
                echo '<div>';
                echo '<h3 class="font-semibold">Error</h3>';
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

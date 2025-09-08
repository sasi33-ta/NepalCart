<?php
/**
 * Simple Seller Access Control API
 * Checks user approval status with direct database connection
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Direct database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get user ID from request
    $user_id = $_GET['user_id'] ?? $_POST['user_id'] ?? null;
    
    if (!$user_id) {
        throw new Exception('User ID is required');
    }
    
    // Determine correct email column name
    $stmt = $pdo->query("DESCRIBE users");
    $userColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
    $emailColumn = in_array('user_email', $userColumns) ? 'user_email' : 'email';
    
    // Check if user has a seller application
    $stmt = $pdo->prepare("
        SELECT id, business_name, business_email, 
               COALESCE(application_status, status, 'pending') as application_status, 
               created_at, updated_at
        FROM seller_applications 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$application) {
        echo json_encode([
            'success' => true,
            'access_status' => 'no_application',
            'message' => 'No seller application found',
            'redirect_url' => '../Seller/seller_registration.html',
            'action_required' => 'apply',
            'action_text' => 'Apply for Seller Account',
            'action_description' => 'You need to submit a seller application first.'
        ]);
        exit;
    }
    
    // Check application status
    switch ($application['application_status']) {
        case 'approved':
            // Check if seller account exists (if you have a sellers table)
            $stmt = $pdo->prepare("SHOW TABLES LIKE 'sellers'");
            $stmt->execute();
            $sellersTableExists = $stmt->rowCount() > 0;
            
            if ($sellersTableExists) {
                $stmt = $pdo->prepare("SELECT id, business_email, seller_status FROM sellers WHERE application_id = ?");
                $stmt->execute([$application['id']]);
                $seller = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($seller && $seller['seller_status'] === 'active') {
                    echo json_encode([
                        'success' => true,
                        'access_status' => 'approved',
                        'message' => 'Access granted to seller dashboard',
                        'redirect_url' => '../Seller/seller_dashboard.html',
                        'seller_id' => $seller['id'],
                        'business_name' => $application['business_name'],
                        'login_required' => true,
                        'login_url' => '../Seller/seller_login.php'
                    ]);
                } else {
                    echo json_encode([
                        'success' => true,
                        'access_status' => 'suspended',
                        'message' => 'Your seller account has been suspended',
                        'redirect_url' => '../Seller/seller_login.php',
                        'action_required' => 'contact_support',
                        'action_text' => 'Contact Support',
                        'action_description' => 'Your account is suspended. Please contact support for assistance.',
                        'support_email' => 'support@nepalcart.com',
                        'support_phone' => '+977-1-XXXXXXX'
                    ]);
                }
            } else {
                // No sellers table, just approved application
                echo json_encode([
                    'success' => true,
                    'access_status' => 'approved',
                    'message' => 'Application approved - ready for seller dashboard',
                    'redirect_url' => '../Seller/seller_dashboard.html',
                    'business_name' => $application['business_name'],
                    'login_required' => true,
                    'login_url' => '../Seller/seller_login.php'
                ]);
            }
            break;
            
        case 'rejected':
            echo json_encode([
                'success' => true,
                'access_status' => 'rejected',
                'message' => 'Your seller application has been rejected',
                'redirect_url' => '../Seller/seller_registration.html',
                'action_required' => 'reapply',
                'action_text' => 'Reapply for Seller Account',
                'action_description' => 'Your previous application was rejected. You can submit a new application.',
                'rejection_date' => $application['updated_at'],
                'can_reapply' => true,
                'reapply_after_days' => 30
            ]);
            break;
            
        case 'suspended':
            echo json_encode([
                'success' => true,
                'access_status' => 'suspended',
                'message' => 'Your seller application/account has been suspended',
                'redirect_url' => '../Seller/seller_login.php',
                'action_required' => 'contact_support',
                'action_text' => 'Contact Support',
                'action_description' => 'Your account is suspended. Please contact support for reactivation.',
                'support_email' => 'support@nepalcart.com',
                'support_phone' => '+977-1-XXXXXXX'
            ]);
            break;
            
        case 'pending':
        case 'under_review':
        default:
            echo json_encode([
                'success' => true,
                'access_status' => 'pending',
                'message' => 'Your seller application is under review',
                'redirect_url' => '../Messages/user_messages.html',
                'action_required' => 'wait',
                'action_text' => 'Check Messages',
                'action_description' => 'Your application is being reviewed. Please check your messages for updates.',
                'application_date' => $application['created_at'],
                'status' => $application['application_status']
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log("Seller access control error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error checking seller access: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}
?>

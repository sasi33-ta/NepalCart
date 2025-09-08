<?php
// Improved seller status update with automatic messaging
header('Content-Type: application/json');
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Admin authentication required']);
    exit();
}

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    $applicationId = $input['application_id'] ?? null;
    $newStatus = $input['new_status'] ?? null;
    $adminMessage = $input['admin_message'] ?? '';
    
    if (!$applicationId || !$newStatus) {
        throw new Exception('Application ID and new status are required');
    }
    
    // Get current application data
    $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = ?");
    $stmt->execute([$applicationId]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$application) {
        throw new Exception('Application not found');
    }
    
    $oldStatus = $application['application_status'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Update application status
        $stmt = $pdo->prepare("
            UPDATE seller_applications 
            SET application_status = ?, 
                admin_notes = ?, 
                reviewed_by = ?, 
                reviewed_at = NOW(),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$newStatus, $adminMessage, $_SESSION['admin_email'], $applicationId]);
        
        // Handle status-specific actions
        $sellerAccount = null;
        $messageRecipientId = $application['user_id']; // Default to user_id for applications
        $messageRecipientType = 'user';
        
        if ($newStatus === 'approved') {
            // Create seller account if approved
            $sellerAccount = createSellerAccount($application, $pdo);
            if ($sellerAccount) {
                // For approved sellers, send message to seller account
                $messageRecipientId = $sellerAccount['seller_id'];
                $messageRecipientType = 'seller';
            }
        }
        
        // Send automatic message based on status
        $messageResult = sendStatusMessage($application, $oldStatus, $newStatus, $adminMessage, $sellerAccount, $messageRecipientId, $messageRecipientType, $pdo);
        
        // Commit transaction
        $pdo->commit();
        
        // Prepare response
        $response = [
            'success' => true,
            'message' => "Application status updated from '$oldStatus' to '$newStatus'",
            'data' => [
                'application_id' => $applicationId,
                'business_name' => $application['business_name'],
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'admin_message' => $adminMessage,
                'updated_by' => $_SESSION['admin_email'],
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'message_sent' => $messageResult['success'] ?? false,
            'message_details' => $messageResult
        ];
        
        if ($sellerAccount) {
            $response['seller_account'] = $sellerAccount;
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function createSellerAccount($application, $pdo) {
    try {
        // Check if seller account already exists
        $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = ?");
        $stmt->execute([$application['id']]);
        $existingSeller = $stmt->fetch();
        
        if ($existingSeller) {
            return [
                'seller_id' => $existingSeller['id'],
                'email' => 'test@example.com',
                'password' => 'test123',
                'already_existed' => true
            ];
        }
        
        // Generate credentials
        $sellerEmail = 'test@example.com';
        $password = 'test123';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Create seller account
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
            $sellerEmail,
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
        
        return [
            'seller_id' => $sellerId,
            'email' => $sellerEmail,
            'password' => $password,
            'already_existed' => false
        ];
        
    } catch (Exception $e) {
        error_log("Failed to create seller account: " . $e->getMessage());
        return null;
    }
}

function sendStatusMessage($application, $oldStatus, $newStatus, $adminMessage, $sellerAccount, $recipientId, $recipientType, $pdo) {
    try {
        require_once 'MessageManager.php';
        
        $adminId = $_SESSION['admin_id'] ?? 1;
        $messageManager = new MessageManager($pdo, $adminId);
        
        // Prepare message content based on status
        $messageData = prepareStatusMessage($application, $oldStatus, $newStatus, $adminMessage, $sellerAccount);
        
        // Send the message
        $result = $messageManager->sendMessage(
            $recipientId,
            $recipientType,
            $messageData['subject'],
            $messageData['message'],
            $messageData['type'],
            null,
            null,
            $messageData['priority']
        );
        
        return [
            'success' => $result['success'] ?? false,
            'message' => $result['message'] ?? 'Unknown result',
            'recipient_id' => $recipientId,
            'recipient_type' => $recipientType,
            'subject' => $messageData['subject']
        ];
        
    } catch (Exception $e) {
        error_log("Failed to send status message: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Failed to send notification message: ' . $e->getMessage()
        ];
    }
}

function prepareStatusMessage($application, $oldStatus, $newStatus, $adminMessage, $sellerAccount) {
    $businessName = $application['business_name'];
    
    switch ($newStatus) {
        case 'approved':
            return [
                'subject' => 'Congratulations! Your Seller Application Has Been Approved',
                'message' => "Dear {$businessName} Team,\n\n" .
                           "Great news! Your seller application has been approved and your account is now active.\n\n" .
                           ($sellerAccount ? "Your Login Credentials:\nEmail: {$sellerAccount['email']}\nPassword: {$sellerAccount['password']}\n\n" : "") .
                           "Admin Message: {$adminMessage}\n\n" .
                           "You can now access your seller dashboard to:\n" .
                           "• Complete your business profile\n" .
                           "• Add your products\n" .
                           "• Start selling on NepalCart\n\n" .
                           ($sellerAccount ? "Dashboard: http://localhost/NepalCart/Components/Seller/seller_login.php\n" : "") .
                           "Main Page: http://localhost/NepalCart/index.html\n\n" .
                           "Welcome to the NepalCart family!\n\n" .
                           "Best regards,\nNepalCart Admin Team",
                'type' => 'approval',
                'priority' => 'high'
            ];
            
        case 'rejected':
            return [
                'subject' => 'Update on Your Seller Application',
                'message' => "Dear {$businessName} Team,\n\n" .
                           "Thank you for your interest in selling on NepalCart. After careful review, we regret to inform you that your seller application has been rejected.\n\n" .
                           "Reason: {$adminMessage}\n\n" .
                           "What you can do next:\n" .
                           "• Review our seller guidelines\n" .
                           "• Address the mentioned concerns\n" .
                           "• Reapply when ready\n\n" .
                           "If you have questions about this decision, please contact our support team.\n\n" .
                           "Best regards,\nNepalCart Admin Team",
                'type' => 'rejection',
                'priority' => 'normal'
            ];
            
        case 'suspended':
            return [
                'subject' => 'Important: Your Seller Application Status',
                'message' => "Dear {$businessName} Team,\n\n" .
                           "Your seller application has been suspended pending further review.\n\n" .
                           "Reason: {$adminMessage}\n\n" .
                           "Next steps:\n" .
                           "• Review the suspension reason\n" .
                           "• Provide any requested documentation\n" .
                           "• Contact support for clarification\n\n" .
                           "Your application will remain suspended until the issues are resolved.\n\n" .
                           "Best regards,\nNepalCart Admin Team",
                'type' => 'suspension',
                'priority' => 'high'
            ];
            
        default:
            return [
                'subject' => 'Seller Application Status Update',
                'message' => "Dear {$businessName} Team,\n\n" .
                           "Your seller application status has been updated to: {$newStatus}\n\n" .
                           "Admin Message: {$adminMessage}\n\n" .
                           "If you have any questions, please contact our support team.\n\n" .
                           "Best regards,\nNepalCart Admin Team",
                'type' => 'notification',
                'priority' => 'normal'
            ];
    }
}
?>

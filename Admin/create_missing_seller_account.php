<?php
// Create missing seller account for approved applications
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $applicationId = $input['application_id'] ?? null;
    $userId = $input['user_id'] ?? null;

    if (!$applicationId && !$userId) {
        throw new Exception('Application ID or User ID is required');
    }

    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get the seller application
    if ($applicationId) {
        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE id = ?");
        $stmt->execute([$applicationId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM seller_applications WHERE user_id = ? AND application_status = 'approved' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$userId]);
    }
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$application) {
        throw new Exception('Seller application not found');
    }
    
    if ($application['application_status'] !== 'approved') {
        throw new Exception('Application is not approved');
    }
    
    // Check if seller account already exists
    $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = ?");
    $stmt->execute([$applicationId]);
    $existingSeller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingSeller) {
        echo json_encode([
            'success' => true,
            'message' => 'Seller account already exists',
            'seller_id' => $existingSeller['id']
        ]);
        exit;
    }
    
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
    
    // Create seller account
    $stmt = $pdo->prepare("
        INSERT INTO sellers (
            application_id, business_name, business_email, password_hash,
            business_phone, business_type, business_category, business_description,
            owner_name, registration_number, pan_number, vat_number,
            street_address, municipality, district, province, ward_number, complete_address,
            status, created_at, updated_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW()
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
        $application['municipality'] ?? '',
        $application['district'] ?? '',
        $application['province'] ?? '',
        $application['ward_number'] ?? '',
        $application['complete_address'] ?? ''
    ]);
    
    $sellerId = $pdo->lastInsertId();
    
    // Send welcome message
    require_once 'MessageManager.php';
    $messageManager = new MessageManager($pdo, 1); // Admin ID 1
    
    $subject = '🎉 Welcome to NepalCart - Your Seller Account is Ready!';
    $message = "Congratulations! Your seller application for '{$application['business_name']}' has been approved and your account has been created.\n\n";
    $message .= "Your Login Credentials:\n";
    $message .= "Email: {$application['business_email']}\n";
    $message .= "Password: {$password}\n\n";
    $message .= "You can now access your seller dashboard at:\n";
    $message .= "http://localhost/NepalCart/Components/Seller/seller_login.php\n\n";
    $message .= "Next steps:\n";
    $message .= "1. Login to your seller dashboard\n";
    $message .= "2. Complete your business profile\n";
    $message .= "3. Add your products\n";
    $message .= "4. Start selling on NepalCart!\n\n";
    $message .= "Welcome to the NepalCart family!";
    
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
    
    echo json_encode([
        'success' => true,
        'message' => 'Seller account created successfully',
        'seller_id' => $sellerId,
        'credentials' => [
            'email' => $application['business_email'],
            'password' => $password
        ],
        'message_sent' => $messageResult['success'] ?? false
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

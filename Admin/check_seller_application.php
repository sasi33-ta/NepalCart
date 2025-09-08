<?php
// Check if user has an approved seller application
header('Content-Type: application/json');

try {
    $userId = $_GET['user_id'] ?? null;
    
    if (!$userId) {
        throw new Exception('User ID is required');
    }
    
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if user has an approved seller application
    $stmt = $pdo->prepare("
        SELECT id, business_name, application_status, created_at 
        FROM seller_applications 
        WHERE user_id = ? AND application_status = 'approved'
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $hasApprovedApplication = !empty($application);
    $sellerAccountExists = false;
    $sellerAccountId = null;
    
    if ($hasApprovedApplication) {
        // Check if seller account exists for this application
        $stmt = $pdo->prepare("SELECT id FROM sellers WHERE application_id = ?");
        $stmt->execute([$application['id']]);
        $sellerAccount = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($sellerAccount) {
            $sellerAccountExists = true;
            $sellerAccountId = $sellerAccount['id'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'has_approved_application' => $hasApprovedApplication,
        'seller_account_exists' => $sellerAccountExists,
        'application_data' => $application,
        'seller_account_id' => $sellerAccountId
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'has_approved_application' => false,
        'seller_account_exists' => false
    ]);
}
?>

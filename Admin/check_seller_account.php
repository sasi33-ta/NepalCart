<?php
// Check if seller account exists for an application
header('Content-Type: application/json');

try {
    $applicationId = $_GET['application_id'] ?? null;
    
    if (!$applicationId) {
        throw new Exception('Application ID is required');
    }
    
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if seller account exists
    $stmt = $pdo->prepare("SELECT id, business_email FROM sellers WHERE application_id = ?");
    $stmt->execute([$applicationId]);
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($seller) {
        echo json_encode([
            'success' => true,
            'seller_exists' => true,
            'seller_id' => $seller['id'],
            'business_email' => $seller['business_email']
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'seller_exists' => false,
            'seller_id' => null
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

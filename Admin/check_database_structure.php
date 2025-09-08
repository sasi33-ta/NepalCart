<?php
/**
 * Check actual database structure to identify missing columns
 */

header('Content-Type: application/json');

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $results = [];
    
    // Check seller_applications table structure
    $stmt = $pdo->prepare("DESCRIBE seller_applications");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $results['seller_applications_columns'] = $columns;
    $results['column_names'] = array_column($columns, 'Field');
    
    // Check if specific columns exist
    $expectedColumns = [
        'id', 'user_id', 'business_name', 'business_type', 'owner_name', 
        'business_email', 'business_phone', 'province', 'district', 
        'municipality', 'ward_number', 'street_address', 'latitude', 
        'longitude', 'status', 'created_at', 'updated_at', 'pan_number', 
        'registration_number', 'vat_number', 'website_url'
    ];
    
    $existingColumns = array_column($columns, 'Field');
    $missingColumns = array_diff($expectedColumns, $existingColumns);
    $extraColumns = array_diff($existingColumns, $expectedColumns);
    
    $results['missing_columns'] = $missingColumns;
    $results['extra_columns'] = $extraColumns;
    
    // Check users table structure
    $stmt = $pdo->prepare("DESCRIBE users");
    $stmt->execute();
    $userColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $results['users_columns'] = $userColumns;
    $results['user_column_names'] = array_column($userColumns, 'Field');
    
    // Check if there are any seller applications
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM seller_applications");
    $stmt->execute();
    $appCount = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['seller_applications_count'] = $appCount['count'];
    
    // Get sample data if exists
    if ($appCount['count'] > 0) {
        $stmt = $pdo->prepare("SELECT * FROM seller_applications LIMIT 1");
        $stmt->execute();
        $sampleData = $stmt->fetch(PDO::FETCH_ASSOC);
        $results['sample_seller_application'] = $sampleData;
    }
    
    // Check users count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $userCount = $stmt->fetch(PDO::FETCH_ASSOC);
    $results['users_count'] = $userCount['count'];
    
    // Get sample user data if exists
    if ($userCount['count'] > 0) {
        $stmt = $pdo->prepare("SELECT id, user_name, user_email FROM users LIMIT 1");
        $stmt->execute();
        $sampleUser = $stmt->fetch(PDO::FETCH_ASSOC);
        $results['sample_user'] = $sampleUser;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Database structure analyzed',
        'data' => $results
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database analysis failed: ' . $e->getMessage(),
        'error' => $e->getMessage()
    ]);
}
?>

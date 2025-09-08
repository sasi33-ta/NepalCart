<?php
// Ultra-simple test - should always work
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Test 1: Basic JSON response
if (!isset($_GET['test'])) {
    echo json_encode([
        'success' => true,
        'message' => 'Simple test API is working',
        'timestamp' => date('Y-m-d H:i:s'),
        'php_version' => phpversion(),
        'tests_available' => [
            'database' => '?test=database',
            'applications' => '?test=applications'
        ]
    ]);
    exit;
}

$test = $_GET['test'];

// Test 2: Database connection
if ($test === 'database') {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        echo json_encode([
            'success' => true,
            'message' => 'Database connection successful',
            'database' => 'nepalcart'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed',
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

// Test 3: Get applications
if ($test === 'applications') {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Check if table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'seller_applications'");
        if ($stmt->rowCount() == 0) {
            echo json_encode([
                'success' => false,
                'message' => 'seller_applications table does not exist',
                'suggestion' => 'Run debug.php to create the table'
            ]);
            exit;
        }
        
        // Get applications
        $stmt = $pdo->query("SELECT * FROM seller_applications ORDER BY created_at DESC");
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format for admin panel using your actual table structure
        $formattedApps = [];
        foreach ($applications as $app) {
            $formattedApps[] = [
                'id' => $app['id'],
                'business_name' => $app['business_name'] ?? 'Unknown Business',
                'business_type' => $app['business_type'] ?? 'General',
                'owner_name' => $app['owner_name'] ?? $app['contact_person'] ?? $app['applicant_name'] ?? 'Business Owner',
                'business_email' => $app['business_email'] ?? 'No email provided',
                'business_phone' => $app['business_phone'] ?? 'No phone provided',
                'location' => [
                    'municipality' => $app['municipality'] ?? 'Unknown Municipality',
                    'district' => $app['district'] ?? 'Unknown District'
                ],
                'status' => $app['status'] ?? 'pending',
                'formatted_date' => date('M j, Y', strtotime($app['created_at'] ?? 'now')),
                'created_at' => $app['created_at'] ?? date('Y-m-d H:i:s')
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $formattedApps,
            'pagination' => [
                'current_page' => 1,
                'total_pages' => 1,
                'total_count' => count($formattedApps),
                'limit' => 100,
                'has_next' => false,
                'has_prev' => false
            ],
            'message' => 'Applications loaded from database'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error loading applications',
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

// Unknown test
echo json_encode([
    'success' => false,
    'message' => 'Unknown test parameter',
    'available_tests' => ['database', 'applications']
]);
?>

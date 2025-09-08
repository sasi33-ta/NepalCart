<?php
// Clean start - prevent any unwanted output
ob_clean();
ob_start();

// Error handling - suppress all errors for clean JSON
error_reporting(0);
ini_set('display_errors', 0);

// Set headers first
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

try {

    // Database configuration
    $host = 'localhost';
    $dbname = 'nepalcart';
    $username = 'root';
    $password = 'Shad@#041';

    // Test if we can connect to MySQL first
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
        $pdo->exec("USE $dbname");

        // Check if table exists, create if not
        $stmt = $pdo->query("SHOW TABLES LIKE 'seller_applications'");
        if ($stmt->rowCount() == 0) {
            // Create table and insert sample data
            $createSQL = file_get_contents('create_admin_tables.sql');
            if ($createSQL) {
                $pdo->exec($createSQL);
            } else {
                // Fallback: create basic table
                $pdo->exec("
                    CREATE TABLE seller_applications (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        business_name VARCHAR(255) NOT NULL DEFAULT 'Sample Business',
                        business_type VARCHAR(100) NOT NULL DEFAULT 'General',
                        business_email VARCHAR(255) NOT NULL DEFAULT 'test@example.com',
                        business_phone VARCHAR(20) NOT NULL DEFAULT '9800000000',
                        owner_name VARCHAR(255) NOT NULL DEFAULT 'Owner Name',
                        registration_number VARCHAR(50) NOT NULL DEFAULT 'REG-001',
                        pan_number VARCHAR(20) NOT NULL DEFAULT '123456789',
                        province VARCHAR(100) NOT NULL DEFAULT 'bagmati',
                        district VARCHAR(100) NOT NULL DEFAULT 'kathmandu',
                        municipality VARCHAR(100) NOT NULL DEFAULT 'Kathmandu Metropolitan City',
                        ward_number INT NOT NULL DEFAULT 1,
                        street_address TEXT NOT NULL DEFAULT 'Sample Address',
                        latitude DECIMAL(10, 8) DEFAULT 27.7172,
                        longitude DECIMAL(11, 8) DEFAULT 85.3240,
                        status ENUM('pending', 'approved', 'rejected', 'suspended', 'under_review') DEFAULT 'pending',
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                    )
                ");

                // Insert sample data
                $pdo->exec("
                    INSERT INTO seller_applications (business_name, business_type, business_email, owner_name, status) VALUES
                    ('Tech Store Nepal', 'Electronics', 'tech@example.com', 'Ram Sharma', 'pending'),
                    ('Fashion Hub', 'Clothing', 'fashion@example.com', 'Sita Poudel', 'approved'),
                    ('Local Crafts', 'Handicrafts', 'crafts@example.com', 'Hari Thapa', 'rejected')
                ");
            }
        }

    } catch (PDOException $e) {
        throw new Exception("Database setup failed: " . $e->getMessage());
    }

    // Get request parameters
    $status = $_GET['status'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $whereConditions = [];
    $params = [];

    if ($status !== 'all') {
        $whereConditions[] = "status = :status";
        $params[':status'] = $status;
    }

    if (!empty($search)) {
        $whereConditions[] = "(business_name LIKE :search OR owner_name LIKE :search OR business_email LIKE :search OR business_phone LIKE :search)";
        $params[':search'] = "%$search%";
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // Get total count
    $countSql = "SELECT COUNT(*) FROM seller_applications $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetchColumn();

    // Get seller applications - using only existing columns
    $sql = "SELECT
                id,
                business_name,
                business_type,
                owner_name,
                business_email,
                business_phone,
                province,
                district,
                municipality,
                status,
                created_at
            FROM seller_applications
            $whereClause
            ORDER BY created_at DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the data
    $formattedApplications = [];
    foreach ($applications as $app) {
        $formattedApplications[] = [
            'id' => $app['id'],
            'business_name' => $app['business_name'],
            'business_type' => $app['business_type'],
            'owner_name' => $app['owner_name'],
            'business_email' => $app['business_email'],
            'business_phone' => $app['business_phone'],
            'location' => [
                'province' => $app['province'],
                'district' => $app['district'],
                'municipality' => $app['municipality'],
                'ward_number' => $app['ward_number'],
                'street_address' => $app['street_address'],
                'latitude' => $app['latitude'],
                'longitude' => $app['longitude']
            ],
            'business_details' => [
                'pan_number' => $app['pan_number'],
                'registration_number' => $app['registration_number'],
                'vat_number' => $app['vat_number'],
                'website_url' => $app['website_url']
            ],
            'status' => $app['status'],
            'created_at' => $app['created_at'],
            'updated_at' => $app['updated_at'],
            'formatted_date' => date('M d, Y', strtotime($app['created_at'])),
            'time_ago' => timeAgo($app['created_at'])
        ];
    }

    // Calculate pagination info
    $totalPages = ceil($totalCount / $limit);
    $hasNext = $page < $totalPages;
    $hasPrev = $page > 1;

    // Clear any unwanted output
    ob_clean();

    echo json_encode([
        'success' => true,
        'data' => $formattedApplications,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_count' => $totalCount,
            'limit' => $limit,
            'has_next' => $hasNext,
            'has_prev' => $hasPrev
        ],
        'filters' => [
            'status' => $status,
            'search' => $search
        ]
    ]);

} catch (Exception $e) {
    // Clear any output buffer
    ob_clean();

    // Log the error (but don't output it)
    error_log("Seller applications fetch error: " . $e->getMessage());

    // Return JSON error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch seller applications',
        'error' => $e->getMessage(),
        'debug_info' => [
            'php_version' => phpversion(),
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}

// Helper function to calculate time ago
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}

// End output buffering and send clean response
ob_end_flush();
exit;
?>

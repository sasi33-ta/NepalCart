<?php
// Database checker and setup script
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

ob_clean();

try {
    // Database configuration
    $host = 'localhost';
    $dbname = 'nepalcart';
    $username = 'root';
    $password = 'Shad@#041';

    // Connect to MySQL
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");

    // Check if seller_applications table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'seller_applications'");
    $tableExists = $stmt->rowCount() > 0;

    if (!$tableExists) {
        // Create the table
        $createSQL = "
        CREATE TABLE seller_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            business_name VARCHAR(255) NOT NULL,
            business_type VARCHAR(100) NOT NULL,
            business_description TEXT,
            business_email VARCHAR(255) NOT NULL UNIQUE,
            business_phone VARCHAR(20) NOT NULL,
            website_url VARCHAR(255),
            established_year YEAR,
            owner_name VARCHAR(255) NOT NULL,
            owner_phone VARCHAR(20),
            owner_email VARCHAR(255),
            owner_address TEXT,
            registration_number VARCHAR(50) NOT NULL,
            pan_number VARCHAR(20) NOT NULL,
            vat_number VARCHAR(20),
            registration_date DATE,
            province VARCHAR(100) NOT NULL,
            district VARCHAR(100) NOT NULL,
            municipality VARCHAR(100) NOT NULL,
            ward_number INT NOT NULL,
            street_address TEXT NOT NULL,
            latitude DECIMAL(10, 8),
            longitude DECIMAL(11, 8),
            business_certificate_path VARCHAR(500),
            citizenship_certificate_path VARCHAR(500),
            pan_certificate_path VARCHAR(500),
            vat_certificate_path VARCHAR(500),
            business_logo_path VARCHAR(500),
            email_verified BOOLEAN DEFAULT FALSE,
            phone_verified BOOLEAN DEFAULT FALSE,
            documents_verified BOOLEAN DEFAULT FALSE,
            verification_notes TEXT,
            status ENUM('pending', 'approved', 'rejected', 'suspended', 'under_review') DEFAULT 'pending',
            status_reason TEXT,
            reviewed_by VARCHAR(255),
            reviewed_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_email (business_email),
            INDEX idx_created (created_at)
        )";
        
        $pdo->exec($createSQL);
    }

    // Check current data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM seller_applications");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalApplications = $count['count'];

    // Get sample of current data
    $stmt = $pdo->query("SELECT id, business_name, business_email, status, created_at FROM seller_applications ORDER BY created_at DESC LIMIT 5");
    $sampleData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Check if we need to add sample data
    if ($totalApplications == 0) {
        // Add some sample applications if none exist
        $insertSQL = "
        INSERT INTO seller_applications (
            business_name, business_type, business_description, business_email, business_phone,
            owner_name, registration_number, pan_number,
            province, district, municipality, ward_number, street_address,
            latitude, longitude, status, email_verified, phone_verified
        ) VALUES 
        (
            'Tech Store Nepal', 'Electronics & Gadgets', 
            'Leading electronics retailer in Nepal offering latest gadgets and accessories.',
            'contact@techstorenepal.com', '9851234567',
            'Ram Sharma', 'REG-2024-001', '123456789',
            'bagmati', 'kathmandu', 'Kathmandu Metropolitan City', 5,
            'New Road, Kathmandu',
            27.7172, 85.3240, 'pending', TRUE, TRUE
        ),
        (
            'Fashion Hub', 'Clothing & Accessories',
            'Trendy fashion store with latest clothing and accessories.',
            'info@fashionhub.com.np', '9812345678',
            'Sita Poudel', 'REG-2024-002', '987654321',
            'gandaki', 'kaski', 'Pokhara Metropolitan City', 8,
            'Lakeside, Pokhara',
            28.2096, 83.9856, 'approved', TRUE, TRUE
        ),
        (
            'Local Crafts', 'Handicrafts & Art',
            'Authentic Nepali handicrafts and traditional art pieces.',
            'hello@localcrafts.np', '9834567890',
            'Hari Thapa', 'REG-2024-003', '456789123',
            'province-1', 'morang', 'Biratnagar Metropolitan City', 3,
            'Traffic Chowk, Biratnagar',
            26.4833, 87.2833, 'rejected', TRUE, FALSE
        )";
        
        $pdo->exec($insertSQL);
        
        // Update count and sample data
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM seller_applications");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalApplications = $count['count'];
        
        $stmt = $pdo->query("SELECT id, business_name, business_email, status, created_at FROM seller_applications ORDER BY created_at DESC LIMIT 5");
        $sampleData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get status breakdown
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM seller_applications 
        GROUP BY status
    ");
    $statusBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Database setup complete',
        'database_info' => [
            'database_name' => $dbname,
            'table_existed' => $tableExists,
            'total_applications' => $totalApplications,
            'sample_data' => $sampleData,
            'status_breakdown' => $statusBreakdown
        ],
        'setup_actions' => [
            'database_created' => true,
            'table_created' => !$tableExists,
            'sample_data_added' => $totalApplications > 0
        ]
    ]);

} catch (PDOException $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => $e->getMessage(),
        'suggestions' => [
            'Make sure MySQL/MariaDB is running',
            'Check database credentials (default: root with no password)',
            'Ensure PHP PDO MySQL extension is enabled'
        ]
    ]);
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'error' => 'General error',
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
exit;
?>

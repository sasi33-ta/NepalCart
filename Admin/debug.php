<?php
// Simple debug script to check what's wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>NepalCart Admin Debug Information</h2>";

// Check PHP version
echo "<h3>PHP Information</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "<br>";

// Check if PDO is available
echo "<h3>Database Extensions</h3>";
if (extension_loaded('pdo')) {
    echo "✅ PDO extension is loaded<br>";
    
    if (extension_loaded('pdo_mysql')) {
        echo "✅ PDO MySQL extension is loaded<br>";
    } else {
        echo "❌ PDO MySQL extension is NOT loaded<br>";
    }
} else {
    echo "❌ PDO extension is NOT loaded<br>";
}

// Test database connection
echo "<h3>Database Connection Test</h3>";
try {
    $host = 'localhost';
    $dbname = 'nepalcart';
    $username = 'root';
    $password = 'Shad@#041';
    
    echo "Attempting to connect to: $host<br>";
    echo "Database: $dbname<br>";
    echo "Username: $username<br>";
    
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ MySQL connection successful<br>";
    
    // Try to create/use database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    echo "✅ Database '$dbname' created/exists<br>";
    
    $pdo->exec("USE $dbname");
    echo "✅ Using database '$dbname'<br>";
    
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'seller_applications'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table 'seller_applications' exists<br>";
        
        // Count records
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM seller_applications");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "📊 Records in table: " . $count['count'] . "<br>";
        
        // Show sample records
        if ($count['count'] > 0) {
            echo "<h4>Sample Records:</h4>";
            $stmt = $pdo->query("SELECT id, business_name, business_email, status, created_at FROM seller_applications LIMIT 3");
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>ID</th><th>Business Name</th><th>Email</th><th>Status</th><th>Created</th></tr>";
            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($record['id']) . "</td>";
                echo "<td>" . htmlspecialchars($record['business_name']) . "</td>";
                echo "<td>" . htmlspecialchars($record['business_email']) . "</td>";
                echo "<td>" . htmlspecialchars($record['status']) . "</td>";
                echo "<td>" . htmlspecialchars($record['created_at']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "❌ Table 'seller_applications' does not exist<br>";
        echo "Creating table...<br>";
        
        $createSQL = "
        CREATE TABLE seller_applications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            business_name VARCHAR(255) NOT NULL DEFAULT 'Test Business',
            business_type VARCHAR(100) NOT NULL DEFAULT 'General',
            business_email VARCHAR(255) NOT NULL DEFAULT 'test@example.com',
            business_phone VARCHAR(20) NOT NULL DEFAULT '9800000000',
            owner_name VARCHAR(255) NOT NULL DEFAULT 'Test Owner',
            registration_number VARCHAR(50) NOT NULL DEFAULT 'REG-001',
            pan_number VARCHAR(20) NOT NULL DEFAULT '123456789',
            province VARCHAR(100) NOT NULL DEFAULT 'bagmati',
            district VARCHAR(100) NOT NULL DEFAULT 'kathmandu',
            municipality VARCHAR(100) NOT NULL DEFAULT 'Kathmandu Metropolitan City',
            ward_number INT NOT NULL DEFAULT 1,
            street_address TEXT NOT NULL DEFAULT 'Test Address',
            latitude DECIMAL(10, 8) DEFAULT 27.7172,
            longitude DECIMAL(11, 8) DEFAULT 85.3240,
            status ENUM('pending', 'approved', 'rejected', 'suspended', 'under_review') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($createSQL);
        echo "✅ Table created successfully<br>";
        
        // Insert test data
        $insertSQL = "
        INSERT INTO seller_applications (business_name, business_type, business_email, owner_name, status) VALUES
        ('Tech Store Nepal', 'Electronics', 'tech@example.com', 'Ram Sharma', 'pending'),
        ('Fashion Hub', 'Clothing', 'fashion@example.com', 'Sita Poudel', 'approved'),
        ('Local Crafts', 'Handicrafts', 'crafts@example.com', 'Hari Thapa', 'rejected')
        ";
        
        $pdo->exec($insertSQL);
        echo "✅ Test data inserted<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
} catch (Exception $e) {
    echo "❌ General error: " . $e->getMessage() . "<br>";
}

// Check file permissions
echo "<h3>File Permissions</h3>";
$files = ['get_seller_applications.php', 'get_seller_details.php', 'check_database.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
        if (is_readable($file)) {
            echo "✅ $file is readable<br>";
        } else {
            echo "❌ $file is not readable<br>";
        }
    } else {
        echo "❌ $file does not exist<br>";
    }
}

// Test JSON output
echo "<h3>JSON Test</h3>";
$testData = ['success' => true, 'message' => 'Test JSON output', 'timestamp' => date('Y-m-d H:i:s')];
echo "Test JSON: " . json_encode($testData) . "<br>";

echo "<h3>Environment</h3>";
echo "Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "<br>";
echo "Script Path: " . (__FILE__) . "<br>";
echo "Current Directory: " . getcwd() . "<br>";

echo "<hr>";
echo "<h3>Next Steps</h3>";
echo "1. If database connection failed, start MySQL/MariaDB service<br>";
echo "2. If PDO extensions missing, install php-mysql package<br>";
echo "3. If files don't exist, make sure you're in the right directory<br>";
echo "4. Try the simple API test: <a href='simple_test.php'>simple_test.php</a><br>";
?>

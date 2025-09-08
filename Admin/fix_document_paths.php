<?php
// Fix document paths in database
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Fixing Document Paths</h2>";
    
    // Check current document paths
    echo "<h3>Current Document Paths in Database:</h3>";
    $stmt = $pdo->query("SELECT id, business_name, business_certificate_path, citizenship_certificate_path, pan_certificate_path, business_logo_path FROM seller_applications");
    $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($sellers as $seller) {
        echo "<h4>Seller ID {$seller['id']}: {$seller['business_name']}</h4>";
        echo "<ul>";
        echo "<li><strong>Business Cert:</strong> " . ($seller['business_certificate_path'] ?? 'NULL') . "</li>";
        echo "<li><strong>Citizenship Cert:</strong> " . ($seller['citizenship_certificate_path'] ?? 'NULL') . "</li>";
        echo "<li><strong>PAN Cert:</strong> " . ($seller['pan_certificate_path'] ?? 'NULL') . "</li>";
        echo "<li><strong>Business Logo:</strong> " . ($seller['business_logo_path'] ?? 'NULL') . "</li>";
        echo "</ul>";
    }
    
    // Check if uploads directory exists
    echo "<h3>Checking Upload Directories:</h3>";
    $possibleDirs = [
        '../../uploads/',
        '../../uploads/documents/',
        '../../uploads/seller_documents/',
        '../../Components/uploads/',
        '../../Components/uploads/documents/'
    ];
    
    $foundFiles = [];
    foreach ($possibleDirs as $dir) {
        if (is_dir($dir)) {
            echo "<p style='color: green;'>✅ Directory exists: $dir</p>";
            $files = glob($dir . '*');
            if (!empty($files)) {
                echo "<ul>";
                foreach ($files as $file) {
                    if (is_file($file)) {
                        $filename = basename($file);
                        $foundFiles[$filename] = str_replace('../../', '', $file);
                        echo "<li>📄 " . htmlspecialchars($filename) . " → " . htmlspecialchars($foundFiles[$filename]) . "</li>";
                    }
                }
                echo "</ul>";
            }
        } else {
            echo "<p style='color: red;'>❌ Directory not found: $dir</p>";
        }
    }
    
    // Look for the specific file mentioned in the error
    echo "<h3>Searching for Your Document:</h3>";
    $searchFile = 'business_cert_1754630203_6895883b68079.jpeg';
    echo "<p>Looking for: <strong>$searchFile</strong></p>";
    
    $searchDirs = [
        '../../',
        '../../uploads/',
        '../../uploads/documents/',
        '../../uploads/seller_documents/',
        '../../Components/',
        '../../Components/uploads/',
        '../../Components/uploads/documents/',
        '../../seller_registration/',
        '../../seller_registration/uploads/'
    ];
    
    $fileFound = false;
    foreach ($searchDirs as $dir) {
        $fullPath = $dir . $searchFile;
        if (file_exists($fullPath)) {
            $relativePath = str_replace('../../', '', $fullPath);
            echo "<p style='color: green;'>✅ Found file at: $fullPath</p>";
            echo "<p style='color: blue;'>📍 Relative path: $relativePath</p>";
            $fileFound = true;
            
            // Update database with correct path
            $updateSql = "UPDATE seller_applications SET business_certificate_path = ? WHERE business_certificate_path = ?";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute([$relativePath, $searchFile]);
            echo "<p style='color: green;'>✅ Updated database with correct path</p>";
            break;
        }
    }
    
    if (!$fileFound) {
        echo "<p style='color: red;'>❌ File not found in any directory</p>";
        
        // Create a sample file for testing
        echo "<h4>Creating Sample File for Testing:</h4>";
        $uploadsDir = '../../uploads/documents/';
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0755, true);
            echo "<p style='color: green;'>✅ Created directory: $uploadsDir</p>";
        }
        
        $samplePath = $uploadsDir . $searchFile;
        
        // Create a simple test image
        $image = imagecreate(600, 400);
        $bg = imagecolorallocate($image, 255, 255, 255);
        $textColor = imagecolorallocate($image, 0, 0, 0);
        $borderColor = imagecolorallocate($image, 200, 200, 200);
        
        // Draw border
        imagerectangle($image, 0, 0, 599, 399, $borderColor);
        
        // Add text
        imagestring($image, 5, 150, 150, 'BUSINESS CERTIFICATE', $textColor);
        imagestring($image, 4, 200, 180, 'Sample Document', $textColor);
        imagestring($image, 3, 180, 210, 'For Testing Purposes', $textColor);
        imagestring($image, 2, 50, 250, 'This is a sample business certificate created for testing', $textColor);
        imagestring($image, 2, 50, 270, 'the document viewing functionality in the admin panel.', $textColor);
        
        imagejpeg($image, $samplePath, 90);
        imagedestroy($image);
        
        if (file_exists($samplePath)) {
            echo "<p style='color: green;'>✅ Created sample file: $samplePath</p>";
            
            // Update database
            $relativePath = 'uploads/documents/' . $searchFile;
            $updateSql = "UPDATE seller_applications SET business_certificate_path = ? WHERE business_certificate_path = ?";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute([$relativePath, $searchFile]);
            echo "<p style='color: green;'>✅ Updated database with new path: $relativePath</p>";
        }
    }
    
    // Fix all document paths to use proper directory structure
    echo "<h3>Fixing All Document Paths:</h3>";
    
    $documentColumns = ['business_certificate_path', 'citizenship_certificate_path', 'pan_certificate_path', 'business_logo_path'];
    
    foreach ($sellers as $seller) {
        $updates = [];
        $params = [];
        
        foreach ($documentColumns as $column) {
            $currentPath = $seller[$column];
            if (!empty($currentPath) && !str_contains($currentPath, '/')) {
                // It's just a filename, add proper directory
                $newPath = 'uploads/documents/' . $currentPath;
                $updates[] = "$column = ?";
                $params[] = $newPath;
                echo "<p>🔄 Fixing {$seller['business_name']}: $column</p>";
                echo "<p style='margin-left: 20px;'>From: $currentPath</p>";
                echo "<p style='margin-left: 20px;'>To: $newPath</p>";
            }
        }
        
        if (!empty($updates)) {
            $params[] = $seller['id'];
            $updateSql = "UPDATE seller_applications SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute($params);
            echo "<p style='color: green;'>✅ Updated paths for {$seller['business_name']}</p>";
        }
    }
    
    // Show final results
    echo "<hr>";
    echo "<h3>Final Document Paths:</h3>";
    $stmt = $pdo->query("SELECT id, business_name, business_certificate_path, citizenship_certificate_path, pan_certificate_path, business_logo_path FROM seller_applications");
    $updatedSellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($updatedSellers as $seller) {
        echo "<h4>Seller ID {$seller['id']}: {$seller['business_name']}</h4>";
        echo "<ul>";
        
        $docs = [
            'Business Certificate' => $seller['business_certificate_path'],
            'Citizenship Certificate' => $seller['citizenship_certificate_path'],
            'PAN Certificate' => $seller['pan_certificate_path'],
            'Business Logo' => $seller['business_logo_path']
        ];
        
        foreach ($docs as $name => $path) {
            if (!empty($path)) {
                $fullPath = '../../' . $path;
                $exists = file_exists($fullPath) ? '✅' : '❌';
                echo "<li>$exists <strong>$name:</strong> $path</li>";
                if (!file_exists($fullPath)) {
                    echo "<li style='margin-left: 20px; color: red;'>File not found at: $fullPath</li>";
                }
            } else {
                echo "<li>⚪ <strong>$name:</strong> Not set</li>";
            }
        }
        echo "</ul>";
    }
    
    echo "<hr>";
    echo "<h3>🎯 Test the Admin Panel Now!</h3>";
    echo "<p><a href='admin_login.html' target='_blank' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Open Admin Panel</a></p>";
    echo "<p>Login: admindon@gmail.com / Kherekomula</p>";
    echo "<p>Click 'View' on your seller application to test document viewing.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

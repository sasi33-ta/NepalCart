<?php
// Check document columns and email verification in database
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Database Document & Verification Analysis</h2>";
    
    // Check table structure
    echo "<h3>Current Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    
    $documentColumns = [];
    $verificationColumns = [];
    
    foreach ($columns as $col) {
        $columnName = $col['Field'];
        echo "<tr>";
        echo "<td>" . htmlspecialchars($columnName) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
        
        // Identify document and verification columns
        if (strpos($columnName, 'certificate') !== false || 
            strpos($columnName, 'document') !== false || 
            strpos($columnName, 'logo') !== false ||
            strpos($columnName, '_path') !== false) {
            $documentColumns[] = $columnName;
        }
        
        if (strpos($columnName, 'verified') !== false || 
            strpos($columnName, 'verification') !== false ||
            strpos($columnName, 'email_') !== false) {
            $verificationColumns[] = $columnName;
        }
    }
    echo "</table>";
    
    echo "<h3>Document-Related Columns Found:</h3>";
    if (empty($documentColumns)) {
        echo "<p style='color: orange;'>⚠️ No document columns found. Need to add them.</p>";
    } else {
        echo "<ul>";
        foreach ($documentColumns as $col) {
            echo "<li><strong>$col</strong></li>";
        }
        echo "</ul>";
    }
    
    echo "<h3>Verification-Related Columns Found:</h3>";
    if (empty($verificationColumns)) {
        echo "<p style='color: orange;'>⚠️ No verification columns found. Need to add them.</p>";
    } else {
        echo "<ul>";
        foreach ($verificationColumns as $col) {
            echo "<li><strong>$col</strong></li>";
        }
        echo "</ul>";
    }
    
    // Check current data
    echo "<h3>Current Seller Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM seller_applications ORDER BY id DESC LIMIT 3");
    $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($sellers)) {
        echo "<p>No sellers found.</p>";
    } else {
        foreach ($sellers as $seller) {
            echo "<h4>Seller ID: {$seller['id']} - {$seller['business_name']}</h4>";
            echo "<ul>";
            echo "<li><strong>Email:</strong> " . htmlspecialchars($seller['business_email']) . "</li>";
            
            // Show document columns
            foreach ($documentColumns as $col) {
                $value = $seller[$col] ?? 'NULL';
                $status = empty($value) || $value === 'NULL' ? '❌ Missing' : '✅ Has Value';
                echo "<li><strong>$col:</strong> $status (" . htmlspecialchars($value) . ")</li>";
            }
            
            // Show verification columns
            foreach ($verificationColumns as $col) {
                $value = $seller[$col] ?? 'NULL';
                echo "<li><strong>$col:</strong> " . htmlspecialchars($value) . "</li>";
            }
            echo "</ul>";
        }
    }
    
    // Add missing columns if needed
    echo "<hr>";
    echo "<h3>Adding Missing Columns:</h3>";
    
    $columnsToAdd = [];
    
    // Document columns
    $requiredDocCols = [
        'business_certificate_path' => 'VARCHAR(500) NULL',
        'citizenship_certificate_path' => 'VARCHAR(500) NULL', 
        'pan_certificate_path' => 'VARCHAR(500) NULL',
        'vat_certificate_path' => 'VARCHAR(500) NULL',
        'business_logo_path' => 'VARCHAR(500) NULL'
    ];
    
    // Verification columns
    $requiredVerificationCols = [
        'email_verified' => 'BOOLEAN DEFAULT FALSE',
        'email_verification_token' => 'VARCHAR(255) NULL',
        'documents_verified' => 'BOOLEAN DEFAULT FALSE'
    ];
    
    $allRequired = array_merge($requiredDocCols, $requiredVerificationCols);
    $existingColumns = array_column($columns, 'Field');
    
    foreach ($allRequired as $colName => $colDef) {
        if (!in_array($colName, $existingColumns)) {
            $columnsToAdd[$colName] = $colDef;
        }
    }
    
    if (empty($columnsToAdd)) {
        echo "<p style='color: green;'>✅ All required columns already exist!</p>";
    } else {
        echo "<p>Adding missing columns:</p>";
        echo "<ul>";
        foreach ($columnsToAdd as $colName => $colDef) {
            try {
                $pdo->exec("ALTER TABLE seller_applications ADD COLUMN $colName $colDef");
                echo "<li style='color: green;'>✅ Added: <strong>$colName</strong> ($colDef)</li>";
            } catch (Exception $e) {
                echo "<li style='color: red;'>❌ Failed to add <strong>$colName</strong>: " . $e->getMessage() . "</li>";
            }
        }
        echo "</ul>";
    }
    
    // Create sample documents directory and add sample document paths
    echo "<hr>";
    echo "<h3>Setting Up Sample Documents for Testing:</h3>";

    // Create uploads directory if it doesn't exist
    $uploadsDir = '../../uploads/documents';
    if (!file_exists($uploadsDir)) {
        if (mkdir($uploadsDir, 0755, true)) {
            echo "<p style='color: green;'>✅ Created uploads/documents directory</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create uploads directory</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ Uploads directory already exists</p>";
    }

    // Create sample image files for testing
    $sampleFiles = [
        'sample_business_cert.jpg' => 'Business Certificate Sample',
        'sample_citizenship.jpg' => 'Citizenship Certificate Sample',
        'sample_pan.jpg' => 'PAN Certificate Sample',
        'sample_logo.png' => 'Business Logo Sample'
    ];

    foreach ($sampleFiles as $filename => $title) {
        $filePath = $uploadsDir . '/' . $filename;
        if (!file_exists($filePath)) {
            // Create a simple placeholder image
            $image = imagecreate(400, 300);
            $bg = imagecolorallocate($image, 240, 240, 240);
            $textColor = imagecolorallocate($image, 60, 60, 60);

            imagestring($image, 5, 50, 130, $title, $textColor);
            imagestring($image, 3, 50, 160, 'Sample Document', $textColor);
            imagestring($image, 2, 50, 180, 'For Testing Purposes', $textColor);

            if (strpos($filename, '.png') !== false) {
                imagepng($image, $filePath);
            } else {
                imagejpeg($image, $filePath);
            }
            imagedestroy($image);

            echo "<p style='color: green;'>✅ Created sample file: $filename</p>";
        } else {
            echo "<p style='color: blue;'>ℹ️ Sample file already exists: $filename</p>";
        }
    }

    // Update database with sample document paths
    $sampleDocs = [
        'business_certificate_path' => 'uploads/documents/sample_business_cert.jpg',
        'citizenship_certificate_path' => 'uploads/documents/sample_citizenship.jpg',
        'pan_certificate_path' => 'uploads/documents/sample_pan.jpg',
        'business_logo_path' => 'uploads/documents/sample_logo.png'
    ];

    $updateParts = [];
    foreach ($sampleDocs as $col => $path) {
        $updateParts[] = "$col = '$path'";
    }

    if (!empty($updateParts)) {
        $updateSql = "UPDATE seller_applications SET " . implode(', ', $updateParts) . ", email_verified = TRUE WHERE id = 1";
        try {
            $pdo->exec($updateSql);
            echo "<p style='color: green;'>✅ Updated database with sample document paths and verified email for seller ID 1</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Failed to update database: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>🎉 Ready to Test!</h3>";
    echo "<p>Now test the admin panel:</p>";
    echo "<ul>";
    echo "<li><a href='test_seller_details.php?id=1' target='_blank'>Test Seller Details API</a></li>";
    echo "<li><a href='admin_login.html' target='_blank'>Admin Panel Login</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

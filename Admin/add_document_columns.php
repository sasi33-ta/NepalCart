<?php
// Add document columns to seller_applications table
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Adding Document Columns to Database</h2>";
    
    // Check current table structure
    echo "<h3>Current Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $existingColumns = array_column($columns, 'Field');
    
    echo "<p><strong>Existing columns:</strong> " . implode(', ', $existingColumns) . "</p>";
    
    // Define required document columns
    $requiredColumns = [
        'business_certificate_path' => 'VARCHAR(500) NULL COMMENT "Path to business certificate document"',
        'citizenship_certificate_path' => 'VARCHAR(500) NULL COMMENT "Path to citizenship certificate document"',
        'pan_certificate_path' => 'VARCHAR(500) NULL COMMENT "Path to PAN certificate document"',
        'vat_certificate_path' => 'VARCHAR(500) NULL COMMENT "Path to VAT certificate document"',
        'business_logo_path' => 'VARCHAR(500) NULL COMMENT "Path to business logo image"',
        'email_verified' => 'BOOLEAN DEFAULT FALSE COMMENT "Whether email is verified"',
        'email_verification_token' => 'VARCHAR(255) NULL COMMENT "Email verification token"',
        'documents_verified' => 'BOOLEAN DEFAULT FALSE COMMENT "Whether documents are verified"',
        'verification_notes' => 'TEXT NULL COMMENT "Admin verification notes"'
    ];
    
    echo "<h3>Adding Missing Columns:</h3>";
    
    $addedColumns = [];
    foreach ($requiredColumns as $columnName => $columnDefinition) {
        if (!in_array($columnName, $existingColumns)) {
            try {
                $sql = "ALTER TABLE seller_applications ADD COLUMN $columnName $columnDefinition";
                $pdo->exec($sql);
                echo "<p style='color: green;'>✅ Added column: <strong>$columnName</strong></p>";
                $addedColumns[] = $columnName;
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Failed to add column <strong>$columnName</strong>: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ️ Column already exists: <strong>$columnName</strong></p>";
        }
    }
    
    if (!empty($addedColumns)) {
        echo "<h3>✅ Successfully Added " . count($addedColumns) . " Columns</h3>";
    }
    
    // Now check what document-related data exists in other columns
    echo "<h3>Checking for Existing Document Data:</h3>";
    
    // Get all columns to see if there are other document-related fields
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $allColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $documentRelatedColumns = [];
    foreach ($allColumns as $col) {
        $columnName = $col['Field'];
        if (strpos($columnName, 'certificate') !== false || 
            strpos($columnName, 'document') !== false || 
            strpos($columnName, 'logo') !== false ||
            strpos($columnName, 'file') !== false ||
            strpos($columnName, 'upload') !== false) {
            $documentRelatedColumns[] = $columnName;
        }
    }
    
    if (!empty($documentRelatedColumns)) {
        echo "<p><strong>Found document-related columns:</strong> " . implode(', ', $documentRelatedColumns) . "</p>";
        
        // Check if there's data in these columns
        $stmt = $pdo->query("SELECT id, business_name, " . implode(', ', $documentRelatedColumns) . " FROM seller_applications LIMIT 3");
        $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($sellers as $seller) {
            echo "<h4>Seller ID {$seller['id']}: {$seller['business_name']}</h4>";
            echo "<ul>";
            foreach ($documentRelatedColumns as $col) {
                $value = $seller[$col] ?? 'NULL';
                if (!empty($value) && $value !== 'NULL') {
                    echo "<li style='color: green;'><strong>$col:</strong> " . htmlspecialchars($value) . "</li>";
                } else {
                    echo "<li style='color: gray;'><strong>$col:</strong> (empty)</li>";
                }
            }
            echo "</ul>";
        }
        
        // Try to migrate data from old columns to new columns
        echo "<h3>Migrating Document Data:</h3>";
        
        $migrations = [
            'business_certificate' => 'business_certificate_path',
            'citizenship_certificate' => 'citizenship_certificate_path',
            'pan_certificate' => 'pan_certificate_path',
            'vat_certificate' => 'vat_certificate_path',
            'business_logo' => 'business_logo_path',
            'logo' => 'business_logo_path'
        ];
        
        foreach ($migrations as $oldCol => $newCol) {
            if (in_array($oldCol, $documentRelatedColumns) && in_array($newCol, array_keys($requiredColumns))) {
                try {
                    $sql = "UPDATE seller_applications SET $newCol = $oldCol WHERE $oldCol IS NOT NULL AND $oldCol != '' AND ($newCol IS NULL OR $newCol = '')";
                    $result = $pdo->exec($sql);
                    if ($result > 0) {
                        echo "<p style='color: green;'>✅ Migrated $result records from <strong>$oldCol</strong> to <strong>$newCol</strong></p>";
                    }
                } catch (Exception $e) {
                    echo "<p style='color: orange;'>⚠️ Could not migrate from $oldCol: " . $e->getMessage() . "</p>";
                }
            }
        }
    }
    
    // Add some sample document paths for testing
    echo "<h3>Adding Sample Document Paths for Testing:</h3>";
    
    // Create uploads directory
    $uploadsDir = '../../uploads/documents';
    if (!is_dir($uploadsDir)) {
        if (mkdir($uploadsDir, 0755, true)) {
            echo "<p style='color: green;'>✅ Created directory: $uploadsDir</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed to create directory: $uploadsDir</p>";
        }
    }
    
    // Create sample documents
    $sampleDocs = [
        'sample_business_cert.jpg' => 'Business Certificate',
        'sample_citizenship.jpg' => 'Citizenship Certificate',
        'sample_pan.jpg' => 'PAN Certificate',
        'sample_logo.png' => 'Business Logo'
    ];
    
    foreach ($sampleDocs as $filename => $title) {
        $filePath = $uploadsDir . '/' . $filename;
        if (!file_exists($filePath)) {
            // Create sample image
            $image = imagecreate(500, 350);
            $bg = imagecolorallocate($image, 245, 245, 245);
            $textColor = imagecolorallocate($image, 60, 60, 60);
            $borderColor = imagecolorallocate($image, 200, 200, 200);
            
            imagerectangle($image, 10, 10, 490, 340, $borderColor);
            imagestring($image, 5, 150, 150, $title, $textColor);
            imagestring($image, 3, 180, 180, 'Sample Document', $textColor);
            imagestring($image, 2, 160, 210, 'Created for testing purposes', $textColor);
            
            if (strpos($filename, '.png') !== false) {
                imagepng($image, $filePath);
            } else {
                imagejpeg($image, $filePath, 90);
            }
            imagedestroy($image);
            
            echo "<p style='color: green;'>✅ Created sample file: $filename</p>";
        }
    }
    
    // Update first seller with sample paths
    $samplePaths = [
        'business_certificate_path' => 'uploads/documents/sample_business_cert.jpg',
        'citizenship_certificate_path' => 'uploads/documents/sample_citizenship.jpg',
        'pan_certificate_path' => 'uploads/documents/sample_pan.jpg',
        'business_logo_path' => 'uploads/documents/sample_logo.png'
    ];
    
    $updateParts = [];
    foreach ($samplePaths as $col => $path) {
        $updateParts[] = "$col = '$path'";
    }
    
    $updateSql = "UPDATE seller_applications SET " . implode(', ', $updateParts) . ", email_verified = TRUE WHERE id = 1";
    try {
        $pdo->exec($updateSql);
        echo "<p style='color: green;'>✅ Updated seller ID 1 with sample document paths and verified email</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Failed to update seller: " . $e->getMessage() . "</p>";
    }
    
    // Show final table structure
    echo "<hr>";
    echo "<h3>Final Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $finalColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    foreach ($finalColumns as $col) {
        $isNew = in_array($col['Field'], $addedColumns);
        $rowStyle = $isNew ? "background-color: #e8f5e8;" : "";
        echo "<tr style='$rowStyle'>";
        echo "<td>" . htmlspecialchars($col['Field']) . ($isNew ? " <strong>(NEW)</strong>" : "") . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>🎉 Database Setup Complete!</h3>";
    echo "<p>Now test the admin panel:</p>";
    echo "<ul>";
    echo "<li><a href='test_seller_details.php?id=1' target='_blank'>Test Seller Details API</a></li>";
    echo "<li><a href='admin_login.html' target='_blank'>Admin Panel Login</a></li>";
    echo "</ul>";
    echo "<p><strong>Login:</strong> admindon@gmail.com / Kherekomula</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<?php
// Fix document paths based on actual files found
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<h2>✅ FOUND YOUR FILES! Fixing Document Paths</h2>";

    // Get current document paths from database
    $stmt = $pdo->query("SELECT id, business_name, business_certificate_path, citizenship_certificate_path, pan_certificate_path, business_logo_path FROM seller_applications WHERE id = 1");
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$seller) {
        echo "<p style='color: red;'>No seller found with ID 1</p>";
        exit;
    }

    echo "<h3>Current Database Paths for {$seller['business_name']}:</h3>";
    $documentPaths = [
        'Business Certificate' => $seller['business_certificate_path'],
        'Citizenship Certificate' => $seller['citizenship_certificate_path'],
        'PAN Certificate' => $seller['pan_certificate_path'],
        'Business Logo' => $seller['business_logo_path']
    ];

    foreach ($documentPaths as $name => $path) {
        echo "<p><strong>$name:</strong> " . ($path ?: 'Not set') . "</p>";
    }

    echo "<h3>🔧 Fixing Paths to Match Actual Files:</h3>";

    // Map database filenames to actual files found
    $fileMapping = [
        'business_certificate_path' => [
            'current' => $seller['business_certificate_path'],
            'actual' => 'uploads/seller_documents/business_cert_1754630203_6895883b68079.jpeg'
        ],
        'citizenship_certificate_path' => [
            'current' => $seller['citizenship_certificate_path'],
            'actual' => 'uploads/seller_documents/citizenship_1754630203_6895883b6c937.jpeg'
        ],
        'pan_certificate_path' => [
            'current' => $seller['pan_certificate_path'],
            'actual' => 'uploads/seller_documents/pan_cert_1754630203_6895883b6cacb.jpeg'
        ],
        'business_logo_path' => [
            'current' => $seller['business_logo_path'],
            'actual' => 'uploads/seller_documents/logo_1754630203_6895883b6cbf2.jpg'
        ]
    ];

    $nepalCartDir = realpath('../../');

    foreach ($fileMapping as $column => $paths) {
        $actualFilePath = $nepalCartDir . '/' . $paths['actual'];

        if (file_exists($actualFilePath)) {
            // Update database with correct path
            $updateSql = "UPDATE seller_applications SET $column = ? WHERE id = 1";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute([$paths['actual']]);

            $name = str_replace('_', ' ', str_replace('_path', '', $column));
            echo "<p style='color: green;'>✅ <strong>" . ucwords($name) . ":</strong> Updated to {$paths['actual']}</p>";
        } else {
            echo "<p style='color: red;'>❌ File not found: {$paths['actual']}</p>";
        }
    }

    // Verify all files exist and show final results
    echo "<hr>";
    echo "<h3>📋 Final Verification:</h3>";
    $stmt = $pdo->query("SELECT business_certificate_path, citizenship_certificate_path, pan_certificate_path, business_logo_path FROM seller_applications WHERE id = 1");
    $finalPaths = $stmt->fetch(PDO::FETCH_ASSOC);

    $allGood = true;
    foreach ($finalPaths as $column => $path) {
        $fullPath = $nepalCartDir . '/' . $path;
        $exists = file_exists($fullPath);
        $status = $exists ? '✅' : '❌';
        $name = str_replace('_', ' ', str_replace('_path', '', $column));
        echo "<p>$status <strong>" . ucwords($name) . ":</strong> $path</p>";

        if (!$exists) {
            $allGood = false;
        }
    }

    if ($allGood) {
        echo "<hr>";
        echo "<h3 style='color: green;'>🎉 SUCCESS! All Documents Fixed!</h3>";
        echo "<p style='background: #d4edda; padding: 15px; border-radius: 5px; border-left: 4px solid #28a745;'>";
        echo "<strong>All document files have been found and database paths updated!</strong><br>";
        echo "Your document viewer should now work perfectly.";
        echo "</p>";

        echo "<h3>🎯 Test Document Viewing Now!</h3>";
        echo "<p><a href='admin_login.html' target='_blank' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>🚀 Open Admin Panel</a></p>";
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<p><strong>Login Credentials:</strong></p>";
        echo "<p>📧 Email: admindon@gmail.com</p>";
        echo "<p>🔑 Password: Kherekomula</p>";
        echo "</div>";
        echo "<p><strong>Steps to test:</strong></p>";
        echo "<ol>";
        echo "<li>Login to admin panel</li>";
        echo "<li>Go to <strong>Seller Management</strong></li>";
        echo "<li>Click <strong>'View'</strong> on your seller (test)</li>";
        echo "<li>Click <strong>'Documents'</strong> tab</li>";
        echo "<li>Click <strong>'View'</strong> on any document</li>";
        echo "<li>Document should now display properly! 🎉</li>";
        echo "</ol>";
    } else {
        echo "<hr>";
        echo "<h3 style='color: red;'>⚠️ Some Files Still Missing</h3>";
        echo "<p>Some document files are still missing. Please check the file paths above.</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<?php
// Fix the reviewed_by column type
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 Fixing reviewed_by Column Type</h2>";
    
    // Check current column type
    echo "<h3>📋 Current Column Info:</h3>";
    $stmt = $pdo->query("SHOW COLUMNS FROM seller_applications LIKE 'reviewed_by'");
    $column = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($column) {
        echo "<p><strong>Column:</strong> {$column['Field']}</p>";
        echo "<p><strong>Type:</strong> {$column['Type']}</p>";
        echo "<p><strong>Null:</strong> {$column['Null']}</p>";
        echo "<p><strong>Default:</strong> {$column['Default']}</p>";
        
        if (strpos(strtolower($column['Type']), 'int') !== false) {
            echo "<p style='color: red;'>❌ Column is INT type - needs to be VARCHAR for email addresses</p>";
            
            echo "<h3>🔧 Fixing Column Type:</h3>";
            
            // Change column type
            $pdo->exec("ALTER TABLE seller_applications MODIFY COLUMN reviewed_by VARCHAR(255)");
            echo "<p style='color: green;'>✅ Successfully changed reviewed_by column to VARCHAR(255)</p>";
            
            // Verify the change
            $stmt = $pdo->query("SHOW COLUMNS FROM seller_applications LIKE 'reviewed_by'");
            $newColumn = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p><strong>New Type:</strong> {$newColumn['Type']}</p>";
            
        } else {
            echo "<p style='color: green;'>✅ Column type is already correct: {$column['Type']}</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ reviewed_by column doesn't exist - creating it</p>";
        $pdo->exec("ALTER TABLE seller_applications ADD COLUMN reviewed_by VARCHAR(255)");
        echo "<p style='color: green;'>✅ Created reviewed_by column as VARCHAR(255)</p>";
    }
    
    // Test the status update now
    echo "<h3>🧪 Testing Status Update:</h3>";
    
    $testData = [
        'seller_id' => 1,
        'status' => 'under_review',
        'reason' => 'Test after column fix',
        'admin_email' => 'admindon@gmail.com'
    ];
    
    // Make API call
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost/NepalCart/Components/Admin/update_seller_status.php');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen(json_encode($testData))
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    
    $responseData = json_decode($response, true);
    if ($responseData && $responseData['success']) {
        echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Status update now works!</p>";
        echo "<p><strong>Message:</strong> {$responseData['message']}</p>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Still failing:</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
    }
    
    // Show current seller status
    echo "<h3>📊 Current Seller Status:</h3>";
    $stmt = $pdo->query("SELECT id, business_name, status, status_reason, reviewed_by, reviewed_at FROM seller_applications WHERE id = 1");
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($seller) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($seller as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . ($value ?: 'NULL') . "</td></tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<p><a href='admin_login.html'>🔙 Back to Admin Panel</a></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background: #f5f5f5;
}

h2, h3 {
    color: #333;
}

table {
    background: white;
    padding: 10px;
}

th {
    background: #f0f0f0;
    padding: 8px;
}

td {
    padding: 8px;
}

pre {
    background: #f8f8f8;
    padding: 10px;
    border-radius: 5px;
    overflow-x: auto;
    border: 1px solid #ddd;
}

a {
    color: #3b82f6;
    text-decoration: none;
    padding: 10px 15px;
    background: white;
    border-radius: 5px;
    border: 1px solid #ddd;
    display: inline-block;
}

a:hover {
    background: #f0f0f0;
}
</style>

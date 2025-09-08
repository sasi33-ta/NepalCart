<?php
// Quick test for seller status update
header('Content-Type: text/html; charset=utf-8');

echo "<h2>🚀 Quick Seller Status Update Test</h2>";

// Test the API directly
$testData = [
    'seller_id' => 1,
    'status' => 'under_review',
    'reason' => 'Quick test from test script',
    'admin_email' => 'admindon@gmail.com'
];

echo "<h3>📤 Testing API with data:</h3>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";

// Make the API call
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
$error = curl_error($ch);
curl_close($ch);

echo "<h3>📥 API Response:</h3>";
echo "<p><strong>HTTP Code:</strong> $httpCode</p>";

if ($error) {
    echo "<p style='color: red;'><strong>cURL Error:</strong> $error</p>";
} else {
    echo "<p style='color: green;'><strong>Response:</strong></p>";
    echo "<pre style='background: #f8f8f8; padding: 10px; border-radius: 5px;'>" . htmlspecialchars($response) . "</pre>";
    
    $responseData = json_decode($response, true);
    if ($responseData) {
        if ($responseData['success']) {
            echo "<p style='color: green; font-weight: bold;'>✅ SUCCESS! Status update worked!</p>";
        } else {
            echo "<p style='color: red; font-weight: bold;'>❌ FAILED: " . ($responseData['message'] ?? 'Unknown error') . "</p>";
            if (isset($responseData['error'])) {
                echo "<p style='color: red;'><strong>Error Details:</strong> " . $responseData['error'] . "</p>";
            }
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Invalid JSON response</p>";
    }
}

// Also test database connection directly
echo "<h3>🔌 Direct Database Test:</h3>";
try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Check if seller exists
    $stmt = $pdo->prepare("SELECT id, business_name, status FROM seller_applications WHERE id = 1");
    $stmt->execute();
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($seller) {
        echo "<p><strong>Seller found:</strong> {$seller['business_name']} (Status: {$seller['status']})</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No seller with ID 1 found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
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

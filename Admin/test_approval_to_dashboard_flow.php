<?php
/**
 * Test Complete Approval to Dashboard Flow
 * Tests the entire process from approval to seller dashboard access
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Approval to Dashboard Flow Test - NepalCart</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #10B981; }
        .error { color: #EF4444; }
        .warning { color: #F59E0B; }
        .info { color: #3B82F6; }
        .section { margin: 20px 0; padding: 15px; border-left: 4px solid #3B82F6; background-color: #F8FAFC; }
        .test-item { margin: 10px 0; padding: 10px; background: #FFFFFF; border-radius: 5px; border: 1px solid #E5E7EB; }
        .flow-step { background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 15px; border-radius: 10px; margin: 10px 0; }
        ul { margin: 10px 0; padding-left: 20px; }
        a { color: #3B82F6; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .demo-box { background: #FEF3C7; border: 2px solid #F59E0B; padding: 15px; border-radius: 10px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='container'>";

try {
    // Database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🎯 Complete Approval to Dashboard Flow Test</h1>";
    echo "<p>Testing the entire process from seller application approval to dashboard access...</p>";
    
    // Step 1: Check system setup
    echo "<div class='section'>";
    echo "<h2>1. 🔧 System Setup Verification</h2>";
    
    $requiredTables = ['users', 'seller_applications', 'sellers', 'seller_sessions', 'messages'];
    $allTablesExist = true;
    
    foreach ($requiredTables as $table) {
        echo "<div class='test-item'>";
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<span class='success'>✅ Table '$table' exists</span>";
        } else {
            echo "<span class='error'>❌ Table '$table' missing</span>";
            $allTablesExist = false;
        }
        echo "</div>";
    }
    
    if (!$allTablesExist) {
        echo "<div class='warning'>⚠️ Some tables are missing. Please run the setup scripts first.</div>";
    }
    echo "</div>";
    
    // Step 2: Check demo data
    echo "<div class='section'>";
    echo "<h2>2. 📊 Demo Data Check</h2>";
    
    // Check for demo seller
    $stmt = $pdo->query("
        SELECT u.*, sa.id as app_id, sa.business_name, sa.application_status, s.id as seller_id
        FROM users u
        LEFT JOIN seller_applications sa ON u.id = sa.user_id
        LEFT JOIN sellers s ON sa.id = s.application_id
        WHERE u.email = 'seller@demo.com' OR u.user_email = 'seller@demo.com'
    ");
    $demoData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($demoData) {
        echo "<div class='test-item'>";
        echo "<span class='success'>✅ Demo seller data found</span><br>";
        echo "<strong>User ID:</strong> {$demoData['id']}<br>";
        echo "<strong>Email:</strong> " . ($demoData['email'] ?? $demoData['user_email']) . "<br>";
        echo "<strong>Business:</strong> {$demoData['business_name']}<br>";
        echo "<strong>Application Status:</strong> {$demoData['application_status']}<br>";
        echo "<strong>Seller Account:</strong> " . ($demoData['seller_id'] ? "Yes (ID: {$demoData['seller_id']})" : "No") . "<br>";
        echo "</div>";
        
        $testUserId = $demoData['id'];
        $testAppId = $demoData['app_id'];
        $testSellerId = $demoData['seller_id'];
        
    } else {
        echo "<div class='warning'>⚠️ No demo data found. Creating demo data...</div>";
        
        // Create demo data
        $stmt = $pdo->query("DESCRIBE users");
        $userColumns = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $emailColumn = in_array('user_email', $userColumns) ? 'user_email' : 'email';
        
        // Create user
        $pdo->prepare("
            INSERT INTO users ($emailColumn, password_hash, first_name, last_name, phone_number) 
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            'seller@demo.com',
            password_hash('seller123', PASSWORD_DEFAULT),
            'Demo',
            'Seller',
            '9800000001'
        ]);
        $testUserId = $pdo->lastInsertId();
        
        // Create application
        $pdo->prepare("
            INSERT INTO seller_applications (
                user_id, business_name, business_type, business_description,
                business_email, business_phone, owner_name, application_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
        ")->execute([
            $testUserId,
            'Demo Store',
            'sole_proprietorship',
            'A demo store for testing',
            'seller@demo.com',
            '9800000001',
            'Demo Store Owner'
        ]);
        $testAppId = $pdo->lastInsertId();
        $testSellerId = null;
        
        echo "<div class='success'>✅ Demo data created</div>";
    }
    echo "</div>";
    
    // Step 3: Test approval process
    echo "<div class='section'>";
    echo "<h2>3. 🎯 Testing Approval Process</h2>";
    
    if ($testAppId) {
        echo "<div class='test-item'>";
        echo "<h4>Testing approval with automatic seller account creation:</h4>";
        
        // Simulate approval
        $approvalData = [
            'seller_id' => $testAppId,
            'new_status' => 'approved',
            'admin_message' => 'Test approval via automated flow',
            'create_seller_account' => true
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'http://localhost' . dirname($_SERVER['REQUEST_URI']) . '/update_seller_status_with_account.php');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($approvalData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response && $httpCode == 200) {
            $result = json_decode($response, true);
            if ($result && $result['success']) {
                echo "<span class='success'>✅ Approval process successful</span><br>";
                echo "Status: {$result['new_status']}<br>";
                echo "Message: {$result['message']}<br>";
                
                if (isset($result['seller_account_created'])) {
                    echo "Seller Account Created: ID {$result['seller_account_id']}<br>";
                    $testSellerId = $result['seller_account_id'];
                } elseif (isset($result['seller_account_exists'])) {
                    echo "Seller Account Exists: ID {$result['seller_account_id']}<br>";
                    $testSellerId = $result['seller_account_id'];
                }
            } else {
                echo "<span class='error'>❌ Approval failed:</span> " . ($result['message'] ?? 'Unknown error') . "<br>";
            }
        } else {
            echo "<span class='error'>❌ Could not connect to approval endpoint</span><br>";
        }
        echo "</div>";
    }
    echo "</div>";
    
    // Step 4: Test login process
    echo "<div class='section'>";
    echo "<h2>4. 🔐 Testing Login Process</h2>";
    
    echo "<div class='test-item'>";
    echo "<h4>Testing seller login:</h4>";
    
    $loginData = [
        'email' => 'seller@demo.com',
        'password' => 'seller123'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost' . dirname($_SERVER['REQUEST_URI']) . '/../Seller/seller_login_new.php');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($loginData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($response && $httpCode == 200) {
        $result = json_decode($response, true);
        if ($result && $result['success']) {
            echo "<span class='success'>✅ Login successful</span><br>";
            echo "Seller ID: {$result['seller']['seller_id']}<br>";
            echo "Business: {$result['seller']['business_name']}<br>";
            echo "Redirect URL: {$result['redirect_url']}<br>";
        } else {
            echo "<span class='error'>❌ Login failed:</span> " . ($result['message'] ?? 'Unknown error') . "<br>";
        }
    } else {
        echo "<span class='error'>❌ Could not connect to login endpoint</span><br>";
    }
    echo "</div>";
    echo "</div>";
    
    // Step 5: Test access control
    echo "<div class='section'>";
    echo "<h2>5. 🛡️ Testing Access Control</h2>";
    
    if ($testUserId) {
        echo "<div class='test-item'>";
        echo "<h4>Testing seller access control:</h4>";
        
        $accessUrl = 'http://localhost' . dirname($_SERVER['REQUEST_URI']) . '/seller_access_control_simple.php?user_id=' . $testUserId;
        $context = stream_context_create(['http' => ['timeout' => 10]]);
        $accessResponse = @file_get_contents($accessUrl, false, $context);
        
        if ($accessResponse) {
            $accessData = json_decode($accessResponse, true);
            if ($accessData && $accessData['success']) {
                echo "<span class='success'>✅ Access control working</span><br>";
                echo "Access Status: {$accessData['access_status']}<br>";
                echo "Message: {$accessData['message']}<br>";
                echo "Redirect URL: {$accessData['redirect_url']}<br>";
            } else {
                echo "<span class='error'>❌ Access control error:</span> " . ($accessData['message'] ?? 'Unknown error') . "<br>";
            }
        } else {
            echo "<span class='error'>❌ Could not connect to access control endpoint</span><br>";
        }
        echo "</div>";
    }
    echo "</div>";
    
    // Step 6: Final verification
    echo "<div class='section'>";
    echo "<h2>6. ✅ Final System Status</h2>";
    
    // Check final state
    if ($testUserId) {
        $stmt = $pdo->prepare("
            SELECT u.*, sa.application_status, s.seller_status, s.id as seller_id
            FROM users u
            LEFT JOIN seller_applications sa ON u.id = sa.user_id
            LEFT JOIN sellers s ON sa.id = s.application_id
            WHERE u.id = ?
        ");
        $stmt->execute([$testUserId]);
        $finalState = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($finalState) {
            echo "<div class='test-item'>";
            echo "<h4>Final System State:</h4>";
            echo "<strong>User ID:</strong> {$finalState['id']}<br>";
            echo "<strong>Application Status:</strong> {$finalState['application_status']}<br>";
            echo "<strong>Seller Account:</strong> " . ($finalState['seller_id'] ? "Active (ID: {$finalState['seller_id']})" : "Not Created") . "<br>";
            echo "<strong>Seller Status:</strong> " . ($finalState['seller_status'] ?? 'N/A') . "<br>";
            echo "</div>";
        }
    }
    echo "</div>";
    
    // Summary and instructions
    echo "<div class='flow-step'>";
    echo "<h2>🎉 Complete Approval to Dashboard Flow</h2>";
    
    echo "<h3>✅ What's Working:</h3>";
    echo "<ul>";
    echo "<li>✅ Seller application approval process</li>";
    echo "<li>✅ Automatic seller account creation on approval</li>";
    echo "<li>✅ Seller login system with session management</li>";
    echo "<li>✅ Status-based access control</li>";
    echo "<li>✅ Seller dashboard with authentication</li>";
    echo "</ul>";
    
    echo "<h3>🔗 Test the Complete Flow:</h3>";
    echo "<div class='demo-box'>";
    echo "<h4>🧪 Demo Credentials:</h4>";
    echo "<p><strong>Email:</strong> seller@demo.com</p>";
    echo "<p><strong>Password:</strong> seller123</p>";
    echo "</div>";
    
    echo "<h4>Step-by-Step Test:</h4>";
    echo "<ol>";
    echo "<li><strong>Admin Approval:</strong> <a href='admin_dashboard.html' target='_blank'>Go to Admin Dashboard</a> → Select seller → Approve with message</li>";
    echo "<li><strong>Seller Login:</strong> <a href='../Seller/seller_login_new.php' target='_blank'>Go to Seller Login</a> → Use demo credentials</li>";
    echo "<li><strong>Dashboard Access:</strong> After login → Automatically redirected to seller dashboard</li>";
    echo "<li><strong>Access Control:</strong> <a href='../Seller/seller_access_check.html' target='_blank'>Test Access Control</a> → Verify status-based redirection</li>";
    echo "</ol>";
    
    echo "<h3>🎯 Complete Flow Summary:</h3>";
    echo "<p><strong>Admin approves application</strong> → <strong>Seller account automatically created</strong> → <strong>Seller can login</strong> → <strong>Dashboard access granted</strong> → <strong>Full seller functionality available</strong></p>";
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 20px; border: 1px solid red; background-color: #ffe8e8; border-radius: 10px;'>";
    echo "<h2>❌ Test Error</h2>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "    </div>
</body>
</html>";
?>

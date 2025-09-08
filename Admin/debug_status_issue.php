<?php
// Debug the status update issue
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔍 Debug Status Update Issue</h2>";
    
    // Check current seller status
    echo "<h3>📊 Current Seller Data:</h3>";
    $stmt = $pdo->query("SELECT id, business_name, status, status_reason, reviewed_by, reviewed_at FROM seller_applications ORDER BY id");
    $sellers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($sellers) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr><th>ID</th><th>Business Name</th><th>Status</th><th>Reason</th><th>Reviewed By</th><th>Reviewed At</th></tr>";
        foreach ($sellers as $seller) {
            echo "<tr>";
            echo "<td>{$seller['id']}</td>";
            echo "<td>{$seller['business_name']}</td>";
            echo "<td><strong>{$seller['status']}</strong></td>";
            echo "<td>" . ($seller['status_reason'] ?: 'N/A') . "</td>";
            echo "<td>" . ($seller['reviewed_by'] ?: 'N/A') . "</td>";
            echo "<td>" . ($seller['reviewed_at'] ?: 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No sellers found.</p>";
    }
    
    // Test manual status update
    echo "<h3>🧪 Manual Status Update Test:</h3>";
    if (isset($_POST['test_update'])) {
        $sellerId = $_POST['seller_id'];
        $newStatus = $_POST['new_status'];
        $reason = $_POST['reason'];
        
        echo "<p><strong>Attempting to update seller $sellerId to '$newStatus'...</strong></p>";
        
        $updateSql = "UPDATE seller_applications 
                      SET status = :status, 
                          status_reason = :reason,
                          reviewed_by = :admin_email,
                          reviewed_at = NOW()
                      WHERE id = :id";
        
        $updateStmt = $pdo->prepare($updateSql);
        $updateStmt->bindValue(':status', $newStatus);
        $updateStmt->bindValue(':reason', $reason);
        $updateStmt->bindValue(':admin_email', 'debug@test.com');
        $updateStmt->bindValue(':id', $sellerId, PDO::PARAM_INT);
        
        if ($updateStmt->execute()) {
            $rowsAffected = $updateStmt->rowCount();
            echo "<p style='color: green;'>✅ Update successful! Rows affected: $rowsAffected</p>";
            
            // Check the result
            $checkStmt = $pdo->prepare("SELECT status, status_reason FROM seller_applications WHERE id = ?");
            $checkStmt->execute([$sellerId]);
            $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            echo "<p><strong>New status in database:</strong> {$result['status']}</p>";
            echo "<p><strong>Reason:</strong> {$result['status_reason']}</p>";
        } else {
            echo "<p style='color: red;'>❌ Update failed!</p>";
        }
        
        echo "<hr>";
    }
    
    // Form for manual testing
    echo "<form method='post'>";
    echo "<h4>Test Status Update:</h4>";
    echo "<p>";
    echo "<label>Seller ID: </label>";
    echo "<select name='seller_id'>";
    foreach ($sellers as $seller) {
        echo "<option value='{$seller['id']}'>{$seller['id']} - {$seller['business_name']}</option>";
    }
    echo "</select>";
    echo "</p>";
    echo "<p>";
    echo "<label>New Status: </label>";
    echo "<select name='new_status'>";
    echo "<option value='pending'>Pending</option>";
    echo "<option value='approved'>Approved</option>";
    echo "<option value='rejected'>Rejected</option>";
    echo "<option value='suspended'>Suspended</option>";
    echo "<option value='under_review'>Under Review</option>";
    echo "</select>";
    echo "</p>";
    echo "<p>";
    echo "<label>Reason: </label>";
    echo "<input type='text' name='reason' value='Manual test update' style='width: 300px;'>";
    echo "</p>";
    echo "<p>";
    echo "<button type='submit' name='test_update' style='background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Test Update</button>";
    echo "</p>";
    echo "</form>";
    
    // Check table structure
    echo "<h3>📋 Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        $highlight = in_array($column['Field'], ['status', 'status_reason', 'reviewed_by', 'reviewed_at']) ? 'background: #ffffcc;' : '';
        echo "<tr style='$highlight'>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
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

h2, h3, h4 {
    color: #333;
}

table {
    background: white;
    padding: 10px;
}

th {
    background: #f0f0f0;
    padding: 8px;
    text-align: left;
}

td {
    padding: 8px;
    border-bottom: 1px solid #eee;
}

form {
    background: white;
    padding: 20px;
    border-radius: 5px;
    margin: 20px 0;
}

label {
    display: inline-block;
    width: 100px;
    font-weight: bold;
}

select, input {
    padding: 5px;
    margin: 5px;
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

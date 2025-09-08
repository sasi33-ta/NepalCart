<?php
/**
 * Quick Column Name Check
 * Determines the correct column names to use
 */

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Database Column Analysis</h2>";
    
    // Check users table
    echo "<h3>Users Table Columns:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $userColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($userColumns as $column) {
        echo "<p>- {$column['Field']} ({$column['Type']})</p>";
    }
    
    // Determine email column
    $userColumnNames = array_column($userColumns, 'Field');
    $emailColumn = 'email';
    if (in_array('user_email', $userColumnNames)) {
        $emailColumn = 'user_email';
    } elseif (in_array('email', $userColumnNames)) {
        $emailColumn = 'email';
    }
    
    echo "<p><strong>Email column to use: $emailColumn</strong></p>";
    
    // Check seller_applications table
    echo "<h3>Seller Applications Table Columns:</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $saColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($saColumns as $column) {
        echo "<p>- {$column['Field']} ({$column['Type']})</p>";
    }
    
    // Test the corrected query
    echo "<h3>Testing Corrected Query:</h3>";
    
    $testQuery = "
        SELECT sa.id, sa.business_name, sa.business_email, sa.user_id, 
               COALESCE(sa.application_status, sa.status, 'pending') as application_status,
               u.$emailColumn as user_email, u.first_name, u.last_name
        FROM seller_applications sa
        LEFT JOIN users u ON sa.user_id = u.id
        ORDER BY sa.id
        LIMIT 3
    ";
    
    echo "<p><strong>Query:</strong></p>";
    echo "<pre>" . htmlspecialchars($testQuery) . "</pre>";
    
    $stmt = $pdo->query($testQuery);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Results:</strong></p>";
    if (empty($results)) {
        echo "<p>No data found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr>";
        foreach (array_keys($results[0]) as $header) {
            echo "<th style='padding: 8px;'>$header</th>";
        }
        echo "</tr>";
        
        foreach ($results as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td style='padding: 8px;'>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>✅ Query works! Column names are correct.</h3>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

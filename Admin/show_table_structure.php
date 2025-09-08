<?php
// Show actual table structure and data
header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>NepalCart Database Analysis</h2>";
    
    // Show table structure
    echo "<h3>Table Structure: seller_applications</h3>";
    $stmt = $pdo->query("DESCRIBE seller_applications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show actual data
    echo "<h3>Current Data</h3>";
    $stmt = $pdo->query("SELECT * FROM seller_applications ORDER BY created_at DESC LIMIT 5");
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($data)) {
        echo "<p>No data found in table.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; font-size: 12px;'>";
        
        // Header
        echo "<tr>";
        foreach (array_keys($data[0]) as $column) {
            echo "<th>" . htmlspecialchars($column) . "</th>";
        }
        echo "</tr>";
        
        // Data rows
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Show column mapping suggestions
    echo "<h3>Column Mapping for Admin Panel</h3>";
    $columnNames = array_column($columns, 'Field');
    
    echo "<p><strong>Available columns:</strong> " . implode(', ', $columnNames) . "</p>";
    
    $mappings = [
        'business_name' => in_array('business_name', $columnNames) ? 'business_name' : 'company_name',
        'owner_name' => in_array('owner_name', $columnNames) ? 'owner_name' : (in_array('contact_person', $columnNames) ? 'contact_person' : 'full_name'),
        'business_email' => in_array('business_email', $columnNames) ? 'business_email' : 'email',
        'business_phone' => in_array('business_phone', $columnNames) ? 'business_phone' : (in_array('phone', $columnNames) ? 'phone' : 'contact_number'),
        'status' => in_array('status', $columnNames) ? 'status' : 'application_status'
    ];
    
    echo "<h4>Suggested Mappings:</h4>";
    foreach ($mappings as $expected => $actual) {
        $exists = in_array($actual, $columnNames) ? '✅' : '❌';
        echo "<p>$exists <strong>$expected</strong> → $actual</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Sellers Table - NepalCart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">
                <i class="fas fa-database mr-3 text-blue-600"></i>
                Fix Sellers Table Structure
            </h1>
            
            <?php
            try {
                // Database connection
                $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_table'])) {
                    echo '<div class="mb-6">';
                    echo '<h2 class="text-xl font-semibold text-green-600 mb-4">Fixing sellers table structure...</h2>';
                    
                    // Check current table structure
                    $stmt = $pdo->prepare("DESCRIBE sellers");
                    $stmt->execute();
                    $currentColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">';
                    echo '<h3 class="font-semibold text-blue-800 mb-2">Current Table Structure:</h3>';
                    echo '<div class="text-sm text-blue-700">';
                    foreach ($currentColumns as $col) {
                        echo '<p>• ' . $col['Field'] . ' (' . $col['Type'] . ')</p>';
                    }
                    echo '</div>';
                    echo '</div>';
                    
                    // Add missing columns
                    $columnsToAdd = [
                        'password_hash' => 'VARCHAR(255) NOT NULL',
                        'business_category' => 'VARCHAR(100) DEFAULT "General"',
                        'business_description' => 'TEXT',
                        'complete_address' => 'TEXT',
                        'ward_number' => 'VARCHAR(10)',
                        'owner_name' => 'VARCHAR(255) DEFAULT "Business Owner"',
                        'registration_number' => 'VARCHAR(100)',
                        'pan_number' => 'VARCHAR(50)',
                        'vat_number' => 'VARCHAR(50)',
                        'street_address' => 'TEXT',
                        'municipality' => 'VARCHAR(100)',
                        'district' => 'VARCHAR(100)',
                        'province' => 'VARCHAR(100)',
                        'status' => "ENUM('active', 'inactive', 'suspended') DEFAULT 'active'"
                    ];
                    
                    $existingColumns = array_column($currentColumns, 'Field');
                    
                    foreach ($columnsToAdd as $columnName => $columnDef) {
                        if (!in_array($columnName, $existingColumns)) {
                            try {
                                $sql = "ALTER TABLE sellers ADD COLUMN $columnName $columnDef";
                                $pdo->exec($sql);
                                echo '<div class="flex items-center text-green-600 mb-1">';
                                echo '<i class="fas fa-plus-circle mr-2"></i>';
                                echo "Added column: $columnName";
                                echo '</div>';
                            } catch (Exception $e) {
                                echo '<div class="flex items-center text-red-600 mb-1">';
                                echo '<i class="fas fa-exclamation-circle mr-2"></i>';
                                echo "Failed to add $columnName: " . $e->getMessage();
                                echo '</div>';
                            }
                        } else {
                            echo '<div class="flex items-center text-gray-600 mb-1">';
                            echo '<i class="fas fa-check mr-2"></i>';
                            echo "Column exists: $columnName";
                            echo '</div>';
                        }
                    }
                    
                    // Check if user_id column allows NULL
                    $userIdColumn = array_filter($currentColumns, function($col) {
                        return $col['Field'] === 'user_id';
                    });
                    
                    if (!empty($userIdColumn)) {
                        $userIdColumn = array_values($userIdColumn)[0];
                        if ($userIdColumn['Null'] === 'NO') {
                            try {
                                $pdo->exec("ALTER TABLE sellers MODIFY COLUMN user_id INT NULL");
                                echo '<div class="flex items-center text-green-600 mb-1">';
                                echo '<i class="fas fa-edit mr-2"></i>';
                                echo "Modified user_id to allow NULL";
                                echo '</div>';
                            } catch (Exception $e) {
                                echo '<div class="flex items-center text-yellow-600 mb-1">';
                                echo '<i class="fas fa-exclamation-triangle mr-2"></i>';
                                echo "Could not modify user_id: " . $e->getMessage();
                                echo '</div>';
                            }
                        }
                    }
                    
                    echo '</div>';
                    
                    // Show updated structure
                    $stmt = $pdo->prepare("DESCRIBE sellers");
                    $stmt->execute();
                    $updatedColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo '<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">';
                    echo '<h3 class="font-semibold text-green-800 mb-3">✅ Updated Table Structure:</h3>';
                    echo '<div class="text-sm text-green-700 space-y-1">';
                    foreach ($updatedColumns as $col) {
                        $nullText = $col['Null'] === 'YES' ? 'NULL' : 'NOT NULL';
                        $defaultText = $col['Default'] ? ' DEFAULT ' . $col['Default'] : '';
                        echo '<p>• <strong>' . $col['Field'] . '</strong>: ' . $col['Type'] . ' ' . $nullText . $defaultText . '</p>';
                    }
                    echo '</div>';
                    echo '</div>';
                    
                    echo '<div class="text-center space-x-4">';
                    echo '<a href="debug_seller_approval.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">';
                    echo '<i class="fas fa-bug mr-2"></i>Back to Debug Page';
                    echo '</a>';
                    echo '<a href="create_missing_seller_account.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">';
                    echo '<i class="fas fa-user-plus mr-2"></i>Try Creating Seller Account';
                    echo '</a>';
                    echo '</div>';
                    
                } else {
                    // Show current table info and fix option
                    echo '<div class="space-y-6">';
                    
                    // Check if sellers table exists
                    $stmt = $pdo->prepare("SHOW TABLES LIKE 'sellers'");
                    $stmt->execute();
                    $tableExists = $stmt->fetch();
                    
                    if ($tableExists) {
                        echo '<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">';
                        echo '<h2 class="text-lg font-semibold text-blue-800 mb-3">Current Sellers Table Structure</h2>';
                        
                        $stmt = $pdo->prepare("DESCRIBE sellers");
                        $stmt->execute();
                        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        echo '<div class="bg-white p-4 rounded border">';
                        echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">';
                        foreach ($columns as $col) {
                            $nullText = $col['Null'] === 'YES' ? 'NULL' : 'NOT NULL';
                            echo '<div class="flex justify-between">';
                            echo '<span class="font-medium">' . $col['Field'] . ':</span>';
                            echo '<span class="text-gray-600">' . $col['Type'] . ' ' . $nullText . '</span>';
                            echo '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                        
                        // Check for missing columns
                        $requiredColumns = ['password_hash', 'business_description', 'complete_address', 'ward_number', 'status'];
                        $existingColumns = array_column($columns, 'Field');
                        $missingColumns = array_diff($requiredColumns, $existingColumns);
                        
                        if (!empty($missingColumns)) {
                            echo '<div class="mt-4 bg-yellow-50 border border-yellow-200 rounded-lg p-4">';
                            echo '<h3 class="font-semibold text-yellow-800 mb-2">⚠️ Missing Required Columns:</h3>';
                            echo '<ul class="text-yellow-700 space-y-1">';
                            foreach ($missingColumns as $col) {
                                echo '<li>• ' . $col . '</li>';
                            }
                            echo '</ul>';
                            echo '</div>';
                        } else {
                            echo '<div class="mt-4 bg-green-50 border border-green-200 rounded-lg p-4">';
                            echo '<p class="text-green-700">✅ All required columns are present!</p>';
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    } else {
                        echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                        echo '<h2 class="text-lg font-semibold text-red-800 mb-3">❌ Sellers Table Not Found</h2>';
                        echo '<p class="text-red-700">The sellers table does not exist. It will be created when you run the fix.</p>';
                        echo '</div>';
                    }
                    
                    echo '<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">';
                    echo '<h2 class="text-lg font-semibold text-yellow-800 mb-3">🔧 What This Fix Will Do</h2>';
                    echo '<ul class="text-yellow-700 space-y-2">';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Add missing password_hash column for seller authentication</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Add business_description column for seller profiles</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Add complete_address and ward_number columns</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Add status column for account management</li>';
                    echo '<li class="flex items-center"><i class="fas fa-check mr-2"></i>Modify user_id to allow NULL values</li>';
                    echo '</ul>';
                    echo '</div>';
                    
                    echo '<form method="POST" class="text-center">';
                    echo '<button type="submit" name="fix_table" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-8 rounded-lg transition duration-200">';
                    echo '<i class="fas fa-wrench mr-2"></i>Fix Sellers Table Structure';
                    echo '</button>';
                    echo '</form>';
                    
                    echo '</div>';
                }
                
            } catch (Exception $e) {
                echo '<div class="bg-red-50 border border-red-200 rounded-lg p-4">';
                echo '<div class="flex items-center text-red-800">';
                echo '<i class="fas fa-exclamation-circle mr-3"></i>';
                echo '<div>';
                echo '<h3 class="font-semibold">Database Error</h3>';
                echo '<p class="text-sm mt-1">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</body>
</html>

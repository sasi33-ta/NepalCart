<?php
// Debug document paths
header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get seller data
    $stmt = $pdo->query("SELECT * FROM seller_applications WHERE id = 1");
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$seller) {
        echo json_encode(['error' => 'No seller found']);
        exit;
    }
    
    $documents = [
        'business_certificate' => $seller['business_certificate_path'],
        'citizenship_certificate' => $seller['citizenship_certificate_path'],
        'pan_certificate' => $seller['pan_certificate_path'],
        'business_logo' => $seller['business_logo_path']
    ];
    
    $result = [
        'seller_id' => $seller['id'],
        'business_name' => $seller['business_name'],
        'documents' => [],
        'path_tests' => []
    ];
    
    foreach ($documents as $type => $path) {
        if ($path) {
            $testPaths = [
                $path,
                "../../$path",
                "/NepalCart/$path",
                "http://localhost/NepalCart/$path"
            ];
            
            $pathResults = [];
            foreach ($testPaths as $testPath) {
                if (strpos($testPath, 'http') === 0) {
                    $pathResults[] = [
                        'path' => $testPath,
                        'type' => 'http',
                        'exists' => 'unknown'
                    ];
                } else {
                    $pathResults[] = [
                        'path' => $testPath,
                        'type' => 'file',
                        'exists' => file_exists($testPath),
                        'realpath' => realpath($testPath) ?: 'not found'
                    ];
                }
            }
            
            $result['documents'][$type] = [
                'original_path' => $path,
                'test_results' => $pathResults
            ];
        }
    }
    
    // Also check current directory structure
    $result['current_directory'] = getcwd();
    $result['directory_contents'] = [];
    
    // Check uploads directory
    $uploadDirs = ['../../uploads', '../../seller_documents', '../uploads', '../seller_documents'];
    foreach ($uploadDirs as $dir) {
        if (is_dir($dir)) {
            $result['directory_contents'][$dir] = scandir($dir);
        }
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>

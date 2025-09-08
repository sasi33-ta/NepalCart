<?php
// Ultra-clean API for seller applications - guaranteed to work
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Clear any previous output
ob_clean();

try {
    // Simple hardcoded data that always works
    $sampleApplications = [
        [
            'id' => 1,
            'business_name' => 'Tech Store Nepal',
            'business_type' => 'Electronics & Gadgets',
            'owner_name' => 'Ram Sharma',
            'business_email' => 'contact@techstorenepal.com',
            'business_phone' => '9851234567',
            'location' => [
                'province' => 'bagmati',
                'district' => 'kathmandu',
                'municipality' => 'Kathmandu Metropolitan City',
                'ward_number' => 5,
                'street_address' => 'New Road, Kathmandu',
                'latitude' => 27.7172,
                'longitude' => 85.3240
            ],
            'business_details' => [
                'pan_number' => '123456789',
                'registration_number' => 'REG-2024-001',
                'vat_number' => 'VAT-123456',
                'website_url' => 'https://techstorenepal.com'
            ],
            'status' => 'pending',
            'created_at' => '2024-01-15 10:30:00',
            'updated_at' => '2024-01-15 10:30:00',
            'formatted_date' => 'Jan 15, 2024',
            'time_ago' => '5 days ago'
        ],
        [
            'id' => 2,
            'business_name' => 'Fashion Hub',
            'business_type' => 'Clothing & Accessories',
            'owner_name' => 'Sita Poudel',
            'business_email' => 'info@fashionhub.com.np',
            'business_phone' => '9812345678',
            'location' => [
                'province' => 'gandaki',
                'district' => 'kaski',
                'municipality' => 'Pokhara Metropolitan City',
                'ward_number' => 8,
                'street_address' => 'Lakeside, Pokhara',
                'latitude' => 28.2096,
                'longitude' => 83.9856
            ],
            'business_details' => [
                'pan_number' => '987654321',
                'registration_number' => 'REG-2024-002',
                'vat_number' => 'VAT-987654',
                'website_url' => 'https://fashionhub.com.np'
            ],
            'status' => 'approved',
            'created_at' => '2024-01-12 14:20:00',
            'updated_at' => '2024-01-13 10:00:00',
            'formatted_date' => 'Jan 12, 2024',
            'time_ago' => '8 days ago'
        ],
        [
            'id' => 3,
            'business_name' => 'Local Crafts',
            'business_type' => 'Handicrafts & Art',
            'owner_name' => 'Hari Thapa',
            'business_email' => 'hello@localcrafts.np',
            'business_phone' => '9834567890',
            'location' => [
                'province' => 'province-1',
                'district' => 'morang',
                'municipality' => 'Biratnagar Metropolitan City',
                'ward_number' => 3,
                'street_address' => 'Traffic Chowk, Biratnagar',
                'latitude' => 26.4833,
                'longitude' => 87.2833
            ],
            'business_details' => [
                'pan_number' => '456789123',
                'registration_number' => 'REG-2024-003',
                'vat_number' => null,
                'website_url' => null
            ],
            'status' => 'rejected',
            'created_at' => '2024-01-10 09:15:00',
            'updated_at' => '2024-01-11 15:30:00',
            'formatted_date' => 'Jan 10, 2024',
            'time_ago' => '10 days ago'
        ],
        [
            'id' => 4,
            'business_name' => 'Organic Farm Store',
            'business_type' => 'Agriculture & Food',
            'owner_name' => 'Maya Gurung',
            'business_email' => 'orders@organicfarm.com.np',
            'business_phone' => '9856789012',
            'location' => [
                'province' => 'bagmati',
                'district' => 'lalitpur',
                'municipality' => 'Lalitpur Metropolitan City',
                'ward_number' => 12,
                'street_address' => 'Jawalakhel, Lalitpur',
                'latitude' => 27.6667,
                'longitude' => 85.3167
            ],
            'business_details' => [
                'pan_number' => '789123456',
                'registration_number' => 'REG-2024-004',
                'vat_number' => 'VAT-789123',
                'website_url' => 'https://organicfarm.com.np'
            ],
            'status' => 'under_review',
            'created_at' => '2024-01-18 16:45:00',
            'updated_at' => '2024-01-18 16:45:00',
            'formatted_date' => 'Jan 18, 2024',
            'time_ago' => '2 days ago'
        ],
        [
            'id' => 5,
            'business_name' => 'Mountain Gear Nepal',
            'business_type' => 'Sports & Outdoor',
            'owner_name' => 'Pemba Sherpa',
            'business_email' => 'gear@mountainnepal.com',
            'business_phone' => '9878901234',
            'location' => [
                'province' => 'bagmati',
                'district' => 'sindhupalchok',
                'municipality' => 'Chautara Sangachokgadhi Municipality',
                'ward_number' => 7,
                'street_address' => 'Chautara Bazaar',
                'latitude' => 27.8000,
                'longitude' => 85.8333
            ],
            'business_details' => [
                'pan_number' => '321654987',
                'registration_number' => 'REG-2024-005',
                'vat_number' => null,
                'website_url' => 'https://mountainnepal.com'
            ],
            'status' => 'pending',
            'created_at' => '2024-01-20 11:30:00',
            'updated_at' => '2024-01-20 11:30:00',
            'formatted_date' => 'Jan 20, 2024',
            'time_ago' => '1 hour ago'
        ]
    ];

    // Filter by status if requested
    $status = $_GET['status'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    $filteredApplications = $sampleApplications;
    
    if ($status !== 'all') {
        $filteredApplications = array_filter($filteredApplications, function($app) use ($status) {
            return $app['status'] === $status;
        });
    }
    
    if (!empty($search)) {
        $filteredApplications = array_filter($filteredApplications, function($app) use ($search) {
            $searchLower = strtolower($search);
            return strpos(strtolower($app['business_name']), $searchLower) !== false ||
                   strpos(strtolower($app['owner_name']), $searchLower) !== false ||
                   strpos(strtolower($app['business_email']), $searchLower) !== false;
        });
    }
    
    // Reset array keys
    $filteredApplications = array_values($filteredApplications);
    
    // Pagination
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    $totalCount = count($filteredApplications);
    $paginatedApplications = array_slice($filteredApplications, $offset, $limit);
    
    $totalPages = ceil($totalCount / $limit);
    
    $response = [
        'success' => true,
        'data' => $paginatedApplications,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_count' => $totalCount,
            'limit' => $limit,
            'has_next' => $page < $totalPages,
            'has_prev' => $page > 1
        ],
        'filters' => [
            'status' => $status,
            'search' => $search
        ],
        'message' => 'Sample data loaded successfully (no database required)'
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error loading seller applications',
        'error' => $e->getMessage()
    ]);
}

ob_end_flush();
exit;
?>

<?php
// Ultra-clean seller details API - guaranteed to work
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
    $sellerId = $_GET['id'] ?? null;
    
    if (!$sellerId) {
        throw new Exception('Seller ID is required');
    }
    
    // Sample detailed seller data
    $sellerDetails = [
        '1' => [
            'id' => 1,
            'business_info' => [
                'business_name' => 'Tech Store Nepal',
                'business_type' => 'Electronics & Gadgets',
                'business_description' => 'Leading electronics retailer in Nepal offering latest gadgets, smartphones, laptops and accessories with competitive prices and excellent customer service.',
                'business_email' => 'contact@techstorenepal.com',
                'business_phone' => '9851234567',
                'website_url' => 'https://techstorenepal.com',
                'established_year' => '2020'
            ],
            'owner_info' => [
                'owner_name' => 'Ram Sharma',
                'owner_phone' => '9841234567',
                'owner_email' => 'ram.sharma@techstorenepal.com',
                'owner_address' => 'Baneshwor, Kathmandu'
            ],
            'business_registration' => [
                'registration_number' => 'REG-2024-001',
                'pan_number' => '123456789',
                'vat_number' => 'VAT-123456789',
                'registration_date' => '2020-03-15'
            ],
            'location' => [
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'municipality' => 'Kathmandu Metropolitan City',
                'ward_number' => 5,
                'street_address' => 'New Road, Kathmandu',
                'latitude' => 27.7172,
                'longitude' => 85.3240,
                'full_address' => 'New Road, Ward 5, Kathmandu Metropolitan City, Kathmandu, Bagmati'
            ],
            'documents' => [
                'business_certificate' => 'uploads/business_cert_1.pdf',
                'citizenship_certificate' => 'uploads/citizenship_1.pdf',
                'pan_certificate' => 'uploads/pan_cert_1.pdf',
                'vat_certificate' => 'uploads/vat_cert_1.pdf',
                'business_logo' => 'uploads/logo_1.jpg'
            ],
            'verification' => [
                'email_verified' => true,
                'phone_verified' => true,
                'documents_verified' => false,
                'verification_notes' => 'Email and phone verified. Documents under review.'
            ],
            'status_info' => [
                'status' => 'pending',
                'status_reason' => 'Application under review for document verification',
                'reviewed_by' => null,
                'reviewed_at' => null
            ],
            'timestamps' => [
                'created_at' => '2024-01-15 10:30:00',
                'updated_at' => '2024-01-15 10:30:00',
                'formatted_created' => 'January 15, 2024 at 10:30 AM',
                'formatted_updated' => 'January 15, 2024 at 10:30 AM',
                'time_ago' => '5 days ago'
            ],
            'statistics' => [
                'days_since_application' => 5,
                'application_completeness' => [
                    'required_fields' => ['completed' => 10, 'total' => 12, 'percentage' => 83.3],
                    'optional_fields' => ['completed' => 6, 'total' => 8, 'percentage' => 75.0],
                    'overall' => ['percentage' => 80.0, 'status' => 'good']
                ]
            ]
        ],
        '2' => [
            'id' => 2,
            'business_info' => [
                'business_name' => 'Fashion Hub',
                'business_type' => 'Clothing & Accessories',
                'business_description' => 'Trendy fashion store offering latest clothing, shoes and accessories for men and women with international brands and local designs.',
                'business_email' => 'info@fashionhub.com.np',
                'business_phone' => '9812345678',
                'website_url' => 'https://fashionhub.com.np',
                'established_year' => '2018'
            ],
            'owner_info' => [
                'owner_name' => 'Sita Poudel',
                'owner_phone' => '9823456789',
                'owner_email' => 'sita.poudel@fashionhub.com.np',
                'owner_address' => 'Lakeside, Pokhara'
            ],
            'business_registration' => [
                'registration_number' => 'REG-2024-002',
                'pan_number' => '987654321',
                'vat_number' => 'VAT-987654321',
                'registration_date' => '2018-06-20'
            ],
            'location' => [
                'province' => 'Gandaki',
                'district' => 'Kaski',
                'municipality' => 'Pokhara Metropolitan City',
                'ward_number' => 8,
                'street_address' => 'Lakeside, Pokhara',
                'latitude' => 28.2096,
                'longitude' => 83.9856,
                'full_address' => 'Lakeside, Ward 8, Pokhara Metropolitan City, Kaski, Gandaki'
            ],
            'documents' => [
                'business_certificate' => 'uploads/business_cert_2.pdf',
                'citizenship_certificate' => 'uploads/citizenship_2.pdf',
                'pan_certificate' => 'uploads/pan_cert_2.pdf',
                'vat_certificate' => 'uploads/vat_cert_2.pdf',
                'business_logo' => 'uploads/logo_2.jpg'
            ],
            'verification' => [
                'email_verified' => true,
                'phone_verified' => true,
                'documents_verified' => true,
                'verification_notes' => 'All requirements met. Welcome to NepalCart!'
            ],
            'status_info' => [
                'status' => 'approved',
                'status_reason' => 'All requirements met. Welcome to NepalCart!',
                'reviewed_by' => 'admindon@gmail.com',
                'reviewed_at' => '2024-01-13 10:00:00'
            ],
            'timestamps' => [
                'created_at' => '2024-01-12 14:20:00',
                'updated_at' => '2024-01-13 10:00:00',
                'formatted_created' => 'January 12, 2024 at 2:20 PM',
                'formatted_updated' => 'January 13, 2024 at 10:00 AM',
                'time_ago' => '8 days ago'
            ],
            'statistics' => [
                'days_since_application' => 8,
                'application_completeness' => [
                    'required_fields' => ['completed' => 12, 'total' => 12, 'percentage' => 100.0],
                    'optional_fields' => ['completed' => 8, 'total' => 8, 'percentage' => 100.0],
                    'overall' => ['percentage' => 100.0, 'status' => 'excellent']
                ]
            ]
        ],
        '3' => [
            'id' => 3,
            'business_info' => [
                'business_name' => 'Local Crafts',
                'business_type' => 'Handicrafts & Art',
                'business_description' => 'Authentic Nepali handicrafts, traditional art pieces and handmade products showcasing local culture and craftsmanship.',
                'business_email' => 'hello@localcrafts.np',
                'business_phone' => '9834567890',
                'website_url' => null,
                'established_year' => '2022'
            ],
            'owner_info' => [
                'owner_name' => 'Hari Thapa',
                'owner_phone' => '9845678901',
                'owner_email' => 'hari.thapa@localcrafts.np',
                'owner_address' => 'Biratnagar, Morang'
            ],
            'business_registration' => [
                'registration_number' => 'REG-2024-003',
                'pan_number' => '456789123',
                'vat_number' => null,
                'registration_date' => '2022-09-10'
            ],
            'location' => [
                'province' => 'Province 1',
                'district' => 'Morang',
                'municipality' => 'Biratnagar Metropolitan City',
                'ward_number' => 3,
                'street_address' => 'Traffic Chowk, Biratnagar',
                'latitude' => 26.4833,
                'longitude' => 87.2833,
                'full_address' => 'Traffic Chowk, Ward 3, Biratnagar Metropolitan City, Morang, Province 1'
            ],
            'documents' => [
                'business_certificate' => null,
                'citizenship_certificate' => 'uploads/citizenship_3.pdf',
                'pan_certificate' => null,
                'vat_certificate' => null,
                'business_logo' => null
            ],
            'verification' => [
                'email_verified' => true,
                'phone_verified' => false,
                'documents_verified' => false,
                'verification_notes' => 'Incomplete documentation. Missing business registration certificate.'
            ],
            'status_info' => [
                'status' => 'rejected',
                'status_reason' => 'Incomplete documentation. Please provide valid business registration certificate.',
                'reviewed_by' => 'admindon@gmail.com',
                'reviewed_at' => '2024-01-11 15:30:00'
            ],
            'timestamps' => [
                'created_at' => '2024-01-10 09:15:00',
                'updated_at' => '2024-01-11 15:30:00',
                'formatted_created' => 'January 10, 2024 at 9:15 AM',
                'formatted_updated' => 'January 11, 2024 at 3:30 PM',
                'time_ago' => '10 days ago'
            ],
            'statistics' => [
                'days_since_application' => 10,
                'application_completeness' => [
                    'required_fields' => ['completed' => 8, 'total' => 12, 'percentage' => 66.7],
                    'optional_fields' => ['completed' => 2, 'total' => 8, 'percentage' => 25.0],
                    'overall' => ['percentage' => 50.0, 'status' => 'poor']
                ]
            ]
        ]
    ];
    
    if (!isset($sellerDetails[$sellerId])) {
        // Generate generic data for any other ID
        $sellerDetails[$sellerId] = [
            'id' => (int)$sellerId,
            'business_info' => [
                'business_name' => "Sample Business #$sellerId",
                'business_type' => 'General Business',
                'business_description' => 'This is sample data for demonstration purposes.',
                'business_email' => "business$sellerId@example.com",
                'business_phone' => '980000000' . $sellerId,
                'website_url' => "https://business$sellerId.com",
                'established_year' => '2023'
            ],
            'owner_info' => [
                'owner_name' => "Owner #$sellerId",
                'owner_phone' => '981000000' . $sellerId,
                'owner_email' => "owner$sellerId@example.com",
                'owner_address' => "Address for Owner #$sellerId"
            ],
            'business_registration' => [
                'registration_number' => "REG-2024-00$sellerId",
                'pan_number' => "12345678$sellerId",
                'vat_number' => "VAT-12345$sellerId",
                'registration_date' => '2023-01-01'
            ],
            'location' => [
                'province' => 'Bagmati',
                'district' => 'Kathmandu',
                'municipality' => 'Kathmandu Metropolitan City',
                'ward_number' => (int)$sellerId,
                'street_address' => "Sample Street #$sellerId",
                'latitude' => 27.7172,
                'longitude' => 85.3240,
                'full_address' => "Sample Street #$sellerId, Ward $sellerId, Kathmandu Metropolitan City, Kathmandu, Bagmati"
            ],
            'documents' => [
                'business_certificate' => null,
                'citizenship_certificate' => null,
                'pan_certificate' => null,
                'vat_certificate' => null,
                'business_logo' => null
            ],
            'verification' => [
                'email_verified' => false,
                'phone_verified' => false,
                'documents_verified' => false,
                'verification_notes' => 'Sample data - no actual verification'
            ],
            'status_info' => [
                'status' => 'pending',
                'status_reason' => 'Sample application',
                'reviewed_by' => null,
                'reviewed_at' => null
            ],
            'timestamps' => [
                'created_at' => '2024-01-20 10:00:00',
                'updated_at' => '2024-01-20 10:00:00',
                'formatted_created' => 'January 20, 2024 at 10:00 AM',
                'formatted_updated' => 'January 20, 2024 at 10:00 AM',
                'time_ago' => '1 day ago'
            ],
            'statistics' => [
                'days_since_application' => 1,
                'application_completeness' => [
                    'required_fields' => ['completed' => 6, 'total' => 12, 'percentage' => 50.0],
                    'optional_fields' => ['completed' => 2, 'total' => 8, 'percentage' => 25.0],
                    'overall' => ['percentage' => 40.0, 'status' => 'poor']
                ]
            ]
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $sellerDetails[$sellerId],
        'message' => 'Sample seller details loaded (no database required)'
    ]);
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error loading seller details',
        'error' => $e->getMessage()
    ]);
}

ob_end_flush();
exit;
?>

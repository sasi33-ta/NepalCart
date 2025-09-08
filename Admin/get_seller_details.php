<?php
// Get real seller details from database
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

ob_clean();

try {
    // Database configuration
    $host = 'localhost';
    $dbname = 'nepalcart';
    $username = 'root';
    $password = 'Shad@#041';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get seller ID
    $sellerId = $_GET['id'] ?? null;
    
    if (!$sellerId || !is_numeric($sellerId) || $sellerId <= 0) {
        throw new Exception("Seller ID is required and must be a positive number");
    }

    // Get seller details including user_id
    $sql = "SELECT * FROM seller_applications WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $sellerId, PDO::PARAM_INT);
    $stmt->execute();

    $seller = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$seller) {
        throw new Exception("Seller not found");
    }

    // Ensure user_id is available - if not, try to find or create a mapping
    if (!isset($seller['user_id']) || $seller['user_id'] === null) {
        // Try to find a user with matching email
        $userStmt = $pdo->prepare("SELECT id FROM users WHERE user_email = ? LIMIT 1");
        $userStmt->execute([$seller['business_email']]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Update the seller application with the found user_id
            $updateStmt = $pdo->prepare("UPDATE seller_applications SET user_id = ? WHERE id = ?");
            $updateStmt->execute([$user['id'], $sellerId]);
            $seller['user_id'] = $user['id'];
        } else {
            // If no user found, we'll use a default approach
            // For messaging purposes, we can use the seller application ID as fallback
            $seller['user_id'] = null;
        }
    }

    // Format the detailed seller data with fallbacks for missing fields
    $sellerDetails = [
        'id' => $seller['id'],
        'business_info' => [
            'business_name' => $seller['business_name'] ?? 'Unknown Business',
            'business_type' => $seller['business_type'] ?? 'General',
            'business_description' => $seller['business_description'] ?? 'No description provided',
            'business_email' => $seller['business_email'] ?? 'No email provided',
            'business_phone' => $seller['business_phone'] ?? 'No phone provided',
            'website_url' => $seller['website_url'] ?? null,
            'established_year' => $seller['established_year'] ?? null
        ],
        'owner_info' => [
            'owner_name' => $seller['owner_name'] ?? 'Business Owner',
            'owner_phone' => $seller['owner_phone'] ?? $seller['business_phone'] ?? 'No phone provided',
            'owner_email' => $seller['owner_email'] ?? $seller['business_email'] ?? 'No email provided',
            'owner_address' => $seller['owner_address'] ?? 'No address provided'
        ],
        'business_registration' => [
            'registration_number' => $seller['registration_number'] ?? 'Not provided',
            'pan_number' => $seller['pan_number'] ?? 'Not provided',
            'vat_number' => $seller['vat_number'] ?? null,
            'registration_date' => $seller['registration_date'] ?? null
        ],
        'location' => [
            'province' => $seller['province'] ?? 'Unknown',
            'district' => $seller['district'] ?? 'Unknown',
            'municipality' => $seller['municipality'] ?? 'Unknown',
            'ward_number' => $seller['ward_number'] ?? 0,
            'street_address' => $seller['street_address'] ?? 'No address provided',
            'latitude' => (float)($seller['latitude'] ?? 27.7172),
            'longitude' => (float)($seller['longitude'] ?? 85.3240),
            'full_address' => formatFullAddress($seller)
        ],
        'documents' => [
            'business_certificate' => $seller['business_certificate_path'] ?? $seller['business_certificate'] ?? $seller['business_registration_document'] ?? null,
            'citizenship_certificate' => $seller['citizenship_certificate_path'] ?? $seller['citizenship_certificate'] ?? $seller['citizenship_document'] ?? null,
            'pan_certificate' => $seller['pan_certificate_path'] ?? $seller['pan_certificate'] ?? $seller['pan_document'] ?? null,
            'vat_certificate' => $seller['vat_certificate_path'] ?? $seller['vat_certificate'] ?? $seller['vat_document'] ?? null,
            'business_logo' => $seller['business_logo_path'] ?? $seller['business_logo'] ?? $seller['logo'] ?? null,
            'additional_documents' => $seller['additional_documents'] ?? null
        ],
        'verification' => [
            'email_verified' => checkEmailVerification($seller),
            'phone_verified' => false, // Not using phone verification
            'documents_verified' => checkDocumentsVerification($seller),
            'verification_notes' => $seller['verification_notes'] ?? 'No verification notes available'
        ],
        'status_info' => [
            'status' => $seller['status'],
            'status_reason' => $seller['status_reason'],
            'reviewed_by' => $seller['reviewed_by'],
            'reviewed_at' => $seller['reviewed_at']
        ],
        'timestamps' => [
            'created_at' => $seller['created_at'],
            'updated_at' => $seller['updated_at'],
            'formatted_created' => date('F d, Y \a\t g:i A', strtotime($seller['created_at'])),
            'formatted_updated' => $seller['updated_at'] ? date('F d, Y \a\t g:i A', strtotime($seller['updated_at'])) : null,
            'time_ago' => timeAgo($seller['created_at'])
        ],
        'statistics' => [
            'days_since_application' => daysSince($seller['created_at']),
            'application_completeness' => calculateCompleteness($seller)
        ]
    ];

    echo json_encode([
        'success' => true,
        'data' => $sellerDetails
    ]);

} catch (Exception $e) {
    // Clear any output buffer
    ob_clean();
    
    // Log the error
    error_log("Seller details fetch error: " . $e->getMessage());
    
    // Return JSON error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch seller details',
        'error' => $e->getMessage()
    ]);
}

// Helper functions
function formatFullAddress($seller) {
    $parts = array_filter([
        $seller['street_address'],
        "Ward " . $seller['ward_number'],
        $seller['municipality'],
        $seller['district'],
        $seller['province']
    ]);
    return implode(', ', $parts);
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    return floor($time/31536000) . ' years ago';
}

function daysSince($datetime) {
    $diff = time() - strtotime($datetime);
    return floor($diff / 86400);
}

function calculateCompleteness($seller) {
    $requiredFields = [
        'business_name', 'business_type', 'owner_name', 'business_email', 
        'business_phone', 'registration_number', 'pan_number', 'province', 
        'district', 'municipality', 'ward_number', 'street_address'
    ];
    
    $optionalFields = [
        'business_description', 'website_url', 'vat_number', 'owner_phone',
        'business_certificate_path', 'citizenship_certificate_path', 
        'pan_certificate_path', 'business_logo_path'
    ];
    
    $requiredComplete = 0;
    $optionalComplete = 0;
    
    foreach ($requiredFields as $field) {
        if (!empty($seller[$field])) {
            $requiredComplete++;
        }
    }
    
    foreach ($optionalFields as $field) {
        if (!empty($seller[$field])) {
            $optionalComplete++;
        }
    }
    
    $requiredPercentage = ($requiredComplete / count($requiredFields)) * 100;
    $optionalPercentage = ($optionalComplete / count($optionalFields)) * 100;
    $overallPercentage = (($requiredComplete * 2) + $optionalComplete) / ((count($requiredFields) * 2) + count($optionalFields)) * 100;
    
    return [
        'required_fields' => [
            'completed' => $requiredComplete,
            'total' => count($requiredFields),
            'percentage' => round($requiredPercentage, 1)
        ],
        'optional_fields' => [
            'completed' => $optionalComplete,
            'total' => count($optionalFields),
            'percentage' => round($optionalPercentage, 1)
        ],
        'overall' => [
            'percentage' => round($overallPercentage, 1),
            'status' => $overallPercentage >= 90 ? 'excellent' : 
                       ($overallPercentage >= 75 ? 'good' : 
                       ($overallPercentage >= 50 ? 'fair' : 'poor'))
        ]
    ];
}

// Helper function to check email verification
function checkEmailVerification($seller) {
    // Check multiple possible column names for email verification
    if (isset($seller['email_verified'])) {
        return (bool)$seller['email_verified'];
    }

    if (isset($seller['is_email_verified'])) {
        return (bool)$seller['is_email_verified'];
    }

    if (isset($seller['email_verification_status'])) {
        return $seller['email_verification_status'] === 'verified' || $seller['email_verification_status'] === '1';
    }

    // Check if there's an email verification token (if null/empty, likely verified)
    if (isset($seller['email_verification_token'])) {
        return empty($seller['email_verification_token']);
    }

    // Default to false if no verification info found
    return false;
}

// Helper function to check document verification
function checkDocumentsVerification($seller) {
    // Check if documents_verified column exists
    if (isset($seller['documents_verified'])) {
        return (bool)$seller['documents_verified'];
    }

    // Check if any documents are uploaded
    $documentFields = [
        'business_certificate_path', 'business_certificate', 'business_registration_document',
        'citizenship_certificate_path', 'citizenship_certificate', 'citizenship_document',
        'pan_certificate_path', 'pan_certificate', 'pan_document',
        'vat_certificate_path', 'vat_certificate', 'vat_document',
        'business_logo_path', 'business_logo', 'logo'
    ];

    $hasDocuments = false;
    foreach ($documentFields as $field) {
        if (!empty($seller[$field])) {
            $hasDocuments = true;
            break;
        }
    }

    return $hasDocuments;
}

// End output buffering and send
ob_end_flush();
?>

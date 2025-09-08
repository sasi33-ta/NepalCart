<?php
/**
 * Message API Endpoints
 * Handles all message-related API requests
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../Login_Signup/config/database.php';
require_once 'MessageManager.php';

// Initialize database connection via Database class for consistency
try {
    $database = new Database();
    $db = $database->getConnection();
    if (!$db) {
        throw new Exception('Database connection failed');
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Get admin_id from session
session_start();
$admin_id = $_SESSION['admin_id'] ?? null;

if (!$admin_id) {
    // For testing purposes, you can set a default admin_id
    // In production, this should redirect to admin login
    $admin_id = 1; // Default admin ID - adjust as needed
}

// Initialize MessageManager with admin_id
$messageManager = new MessageManager($db, $admin_id);

// Route the request
switch ($method) {
    case 'GET':
        handleGetRequest($action, $messageManager);
        break;
    case 'POST':
        handlePostRequest($action, $messageManager);
        break;
    case 'PUT':
        handlePutRequest($action, $messageManager);
        break;
    case 'DELETE':
        handleDeleteRequest($action, $messageManager);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        break;
}

/**
 * Handle GET requests
 */
function handleGetRequest($action, $messageManager) {
    switch ($action) {
        case 'templates':
            $message_type = $_GET['type'] ?? null;
            $result = $messageManager->getMessageTemplates($message_type);
            echo json_encode($result);
            break;
            
        case 'recipient_messages':
            $recipient_id = $_GET['recipient_id'] ?? null;
            $recipient_type = $_GET['recipient_type'] ?? null;
            $limit = (int)($_GET['limit'] ?? 50);
            $offset = (int)($_GET['offset'] ?? 0);
            
            if (!$recipient_id || !$recipient_type) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Recipient ID and type are required']);
                return;
            }
            
            $result = $messageManager->getRecipientMessages($recipient_id, $recipient_type, $limit, $offset);
            echo json_encode($result);
            break;
            
        case 'unread_count':
            $recipient_id = $_GET['recipient_id'] ?? null;
            $recipient_type = $_GET['recipient_type'] ?? null;
            
            if (!$recipient_id || !$recipient_type) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Recipient ID and type are required']);
                return;
            }
            
            $result = $messageManager->getUnreadCount($recipient_id, $recipient_type);
            echo json_encode($result);
            break;
            
        case 'stats':
            $result = $messageManager->getMessageStats();
            echo json_encode($result);
            break;
            
        case 'recent':
            $limit = (int)($_GET['limit'] ?? 10);
            $result = $messageManager->getRecentMessages($limit);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($action, $messageManager) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    switch ($action) {
        case 'send':
            $required_fields = ['recipient_id', 'recipient_type', 'subject', 'message'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field]) || $input[$field] === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    return;
                }
            }
            
            $result = $messageManager->sendMessage(
                (int)$input['recipient_id'],
                $input['recipient_type'],
                trim($input['subject']),
                trim($input['message']),
                $input['message_type'] ?? 'general',
                isset($input['related_entity_id']) ? (int)$input['related_entity_id'] : null,
                $input['related_entity_type'] ?? null,
                $input['priority'] ?? 'normal'
            );
            
            echo json_encode($result);
            break;
            
        case 'send_template':
            $required_fields = ['recipient_id', 'recipient_type', 'template_id'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field]) || $input[$field] === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    return;
                }
            }
            
            $result = $messageManager->sendTemplateMessage(
                (int)$input['recipient_id'],
                $input['recipient_type'],
                (int)$input['template_id'],
                $input['variables'] ?? [],
                isset($input['related_entity_id']) ? (int)$input['related_entity_id'] : null,
                $input['related_entity_type'] ?? null
            );
            
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($action, $messageManager) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    switch ($action) {
        case 'mark_read':
            $required_fields = ['message_id', 'recipient_id', 'recipient_type'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field]) || $input[$field] === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    return;
                }
            }
            
            $result = $messageManager->markAsRead(
                (int)$input['message_id'],
                (int)$input['recipient_id'],
                $input['recipient_type']
            );
            
            echo json_encode($result);
            break;
            
        case 'archive':
            $required_fields = ['message_id', 'recipient_id', 'recipient_type'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field]) || $input[$field] === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    return;
                }
            }
            
            $result = $messageManager->archiveMessage(
                (int)$input['message_id'],
                (int)$input['recipient_id'],
                $input['recipient_type']
            );
            
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($action, $messageManager) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    switch ($action) {
        case 'delete':
            $required_fields = ['message_id', 'recipient_id', 'recipient_type'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field]) || $input[$field] === '') {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
                    return;
                }
            }
            
            $result = $messageManager->deleteMessage(
                (int)$input['message_id'],
                (int)$input['recipient_id'],
                $input['recipient_type']
            );
            
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}
?>

<?php
/**
 * Simple Message API Endpoints
 * Handles message-related API requests with direct database connection
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

try {
    // Direct database connection
    $pdo = new PDO("mysql:host=localhost;dbname=nepalcart;charset=utf8", 'root', 'Shad@#041');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Route the request
switch ($method) {
    case 'GET':
        handleGetRequest($action, $pdo);
        break;
    case 'POST':
        handlePostRequest($action, $pdo);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        break;
}

function handleGetRequest($action, $pdo) {
    switch ($action) {
        case 'templates':
            getMessageTemplates($pdo);
            break;
        case 'recipient_messages':
            getRecipientMessages($pdo);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

function handlePostRequest($action, $pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'send':
            sendMessage($pdo, $input);
            break;
        case 'send_template':
            sendTemplateMessage($pdo, $input);
            break;
        case 'mark_read':
            markMessageAsRead($pdo, $input);
            break;
        case 'mark_all_read':
            markAllMessagesAsRead($pdo, $input);
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
}

function getMessageTemplates($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM message_templates WHERE is_active = 1 ORDER BY name");
        $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'templates' => $templates,
            'count' => count($templates)
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching templates: ' . $e->getMessage()]);
    }
}

function getRecipientMessages($pdo) {
    $recipient_id = $_GET['recipient_id'] ?? null;
    $recipient_type = $_GET['recipient_type'] ?? 'user';
    $limit = (int)($_GET['limit'] ?? 50);
    $offset = (int)($_GET['offset'] ?? 0);
    
    if (!$recipient_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'recipient_id is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM messages 
            WHERE recipient_id = ? AND recipient_type = ? 
            ORDER BY created_at DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$recipient_id, $recipient_type, $limit, $offset]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count
        $countStmt = $pdo->prepare("
            SELECT COUNT(*) FROM messages 
            WHERE recipient_id = ? AND recipient_type = ?
        ");
        $countStmt->execute([$recipient_id, $recipient_type]);
        $totalCount = $countStmt->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'messages' => $messages,
            'pagination' => [
                'total_count' => $totalCount,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $totalCount
            ]
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching messages: ' . $e->getMessage()]);
    }
}

function sendMessage($pdo, $input) {
    $required_fields = ['recipient_id', 'recipient_type', 'subject', 'message'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, message_type, priority, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            1, // Default admin sender_id
            'admin',
            $input['recipient_id'],
            $input['recipient_type'],
            $input['subject'],
            $input['message'],
            $input['message_type'] ?? 'general',
            $input['priority'] ?? 'normal'
        ]);
        
        if ($result) {
            $messageId = $pdo->lastInsertId();
            echo json_encode([
                'success' => true,
                'message_id' => $messageId,
                'message' => 'Message sent successfully'
            ]);
        } else {
            throw new Exception('Failed to insert message');
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error sending message: ' . $e->getMessage()]);
    }
}

function sendTemplateMessage($pdo, $input) {
    $required_fields = ['recipient_id', 'recipient_type', 'template_id'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        // Get template
        $stmt = $pdo->prepare("SELECT * FROM message_templates WHERE id = ? AND is_active = 1");
        $stmt->execute([$input['template_id']]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$template) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Template not found or inactive']);
            return;
        }
        
        // Replace variables in template
        $subject = $template['subject'];
        $message = $template['message'];
        $variables = $input['variables'] ?? [];
        
        foreach ($variables as $key => $value) {
            $subject = str_replace('{{' . $key . '}}', $value, $subject);
            $message = str_replace('{{' . $key . '}}', $value, $message);
        }
        
        // Send message
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, sender_type, recipient_id, recipient_type, subject, message, message_type, priority, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([
            1, // Default admin sender_id
            'admin',
            $input['recipient_id'],
            $input['recipient_type'],
            $subject,
            $message,
            $template['message_type'],
            $input['priority'] ?? 'normal'
        ]);
        
        if ($result) {
            $messageId = $pdo->lastInsertId();
            echo json_encode([
                'success' => true,
                'message_id' => $messageId,
                'message' => 'Template message sent successfully'
            ]);
        } else {
            throw new Exception('Failed to insert message');
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error sending template message: ' . $e->getMessage()]);
    }
}

function markMessageAsRead($pdo, $input) {
    if (!isset($input['message_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'message_id is required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$input['message_id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Message marked as read'
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error marking message as read: ' . $e->getMessage()]);
    }
}

function markAllMessagesAsRead($pdo, $input) {
    $required_fields = ['recipient_id', 'recipient_type'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            return;
        }
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE messages 
            SET is_read = 1, updated_at = NOW() 
            WHERE recipient_id = ? AND recipient_type = ? AND is_read = 0
        ");
        $result = $stmt->execute([$input['recipient_id'], $input['recipient_type']]);
        $affectedRows = $stmt->rowCount();
        
        echo json_encode([
            'success' => true,
            'message' => "Marked $affectedRows messages as read",
            'affected_count' => $affectedRows
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error marking messages as read: ' . $e->getMessage()]);
    }
}
?>
